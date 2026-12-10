<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Checkout;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentDraftFactoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentRepositoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentRecordInterface;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Checkout;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Journal;
use Laminas\Http\Headers;
use Laminas\Stdlib\Parameters;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod;
use Magento\Checkout\Test\Fixture\SetGuestEmail;
use Magento\Checkout\Test\Fixture\SetShippingAddress;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\Webapi\Exception as WebapiException;
use Magento\Framework\Webapi\Rest\Request as RestRequest;
use Magento\Framework\Webapi\Rest\Response as RestResponse;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\Quote\Test\Fixture\QuoteIdMask;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;
use Magento\TestFramework\Request as TestRequest;
use Magento\Webapi\Controller\Rest;
use PHPUnit\Framework\TestCase;

/**
 * A guest's order posted as the storefront posts it: JSON to the guest payment-information route, through Magento's
 * REST controller. The consents travel in the payment's "privacy_consents" extension attribute; a refusal reaches
 * the caller as the API's error, and a placed order journals the ticked consents for the guest's e-mail.
 */
#[AppArea('webapi_rest')]
#[AppIsolation(true)]
#[DbIsolation(true)]
class GuestCheckoutConsentTest extends TestCase
{
    private const EMAIL = 'guest.buyer@example.com';
    private const CLIENT_ADDRESS = '203.0.113.77';
    private const STORED_ADDRESS = '203.0.113.0';

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(GuestCart::class, as: 'cart'),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart.id$'], 'mask'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 1]),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetGuestEmail::class, ['cart_id' => '$cart.id$', 'email' => self::EMAIL]),
        DataFixture(SetDeliveryMethod::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAnOrderPostedWithoutTheRequiredConsentIsRefusedWithAnErrorNamingIt(): void
    {
        self::requiredCheckoutConsent();
        $offers = Consents::save(
            'newsletter_offers',
            'Send me offers.',
            null,
            false,
            ['registration'],
            0,
            null,
            'Offers'
        );

        // A box of a consent the checkout does not show satisfies nothing
        $response = $this->post(['newsletter_offers' => Consents::currentVersionId($offers)]);

        $quoteId = self::quoteId();
        // The API sends the message with its parameters apart; the storefront puts them together as rendered here
        $messages = [];
        foreach ($response->getException() as $error) {
            $messages[] = $error instanceof WebapiException
                ? (string)__($error->getMessage(), $error->getDetails())
                : 'Not an API error';
        }
        self::assertSame(['Please accept: Privacy Policy.'], $messages);
        self::assertSame([], Checkout::ordersOf($quoteId));
        self::assertTrue(Checkout::isActive($quoteId));
        self::assertSame([], Journal::rows());
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(GuestCart::class, as: 'cart'),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart.id$'], 'mask'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 1]),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetGuestEmail::class, ['cart_id' => '$cart.id$', 'email' => self::EMAIL]),
        DataFixture(SetDeliveryMethod::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAnOrderPostedWithTheConsentIsPlacedAndJournaledForTheGuestsEmailAndTheOrder(): void
    {
        $consent = self::requiredCheckoutConsent();
        $shownVersionId = Consents::currentVersionId($consent);
        // The wording changes after the page was built: the journal names the version the page showed
        self::reword($consent, 'I agree to the new terms.');

        $response = $this->post(['privacy_policy' => $shownVersionId]);

        self::assertFalse($response->isException(), 'The order was refused.');
        $order = Checkout::onlyOrderOf(self::quoteId());
        self::assertSame(
            [[
                'action' => ConsentAction::Given,
                'consent' => $consent->getId(),
                'version' => $shownVersionId,
                'form' => 'checkout',
                'store' => Consents::defaultStoreId(),
                'customer' => null,
                'email' => self::EMAIL,
                'reference' => $order->getIncrementId(),
                'ip' => self::STORED_ADDRESS,
            ]],
            array_map(
                static fn (ConsentRecordInterface $row): array => [
                    'action' => $row->getAction(),
                    'consent' => $row->getConsentId(),
                    'version' => $row->getVersionId(),
                    'form' => $row->getFormCode(),
                    'store' => $row->getStoreId(),
                    'customer' => $row->getCustomerId(),
                    'email' => $row->getEmail(),
                    'reference' => $row->getReference(),
                    'ip' => $row->getIp(),
                ],
                Journal::rows()
            )
        );
    }

    /**
     * POST the guest's payment information as JSON, from the test client address, through the REST controller
     *
     * @param array<string, int> $ticked Version id the page showed, by consent code
     * @return RestResponse
     */
    private function post(array $ticked): RestResponse
    {
        $objectManager = Bootstrap::getObjectManager();
        if (!$objectManager instanceof TestObjectManager) {
            throw new \LogicException('The test application has no test object manager.');
        }
        $consents = [];
        foreach ($ticked as $code => $versionId) {
            $consents[] = ['code' => $code, 'version_id' => $versionId];
        }
        $body = json_encode(
            [
                'email' => self::EMAIL,
                'paymentMethod' => [
                    'method' => 'checkmo',
                    'extension_attributes' => ['privacy_consents' => $consents],
                ],
            ],
            JSON_THROW_ON_ERROR
        );

        // The client address is read from the application's request, as on the storefront
        $applicationRequest = Container::get(RequestInterface::class);
        if (!$applicationRequest instanceof TestRequest) {
            throw new \LogicException('The test application has no test request.');
        }
        $applicationRequest->setServer(new Parameters(['REMOTE_ADDR' => self::CLIENT_ADDRESS]));
        $objectManager->removeSharedInstance(RemoteAddress::class);
        $objectManager->removeSharedInstance(ClientAddressInterface::class, true);

        // The REST area's path begins with its front name and the store code
        $path = '/rest/default/V1/guest-carts/' . Checkout::fixtureValue('mask', 'masked_id') . '/payment-information';
        $request = Container::get(RestRequest::class);
        $request->setMethod('POST');
        $request->setPathInfo($path);
        $request->setRequestUri($path);
        $headers = $request->getHeaders();
        if (!$headers instanceof Headers) {
            throw new \LogicException('The REST request has no header list.');
        }
        $headers->addHeaderLine('Content-Type', 'application/json');
        $headers->addHeaderLine('Accept', 'application/json');
        $request->setContent($body);

        $response = Container::get(Rest::class)->dispatch($request);
        if (!$response instanceof RestResponse) {
            throw new \LogicException('The REST controller gave no REST response.');
        }

        return $response;
    }

    /**
     * A consent the checkout form of the default store view requires
     *
     * @return ConsentInterface
     */
    private static function requiredCheckoutConsent(): ConsentInterface
    {
        return Consents::save('privacy_policy', 'I agree.', null, true, ['checkout'], 0, null, 'Privacy Policy');
    }

    /**
     * Save a consent with another checkbox text, which makes its next version current
     *
     * @param ConsentInterface $consent
     * @param string $text
     * @return void
     */
    private static function reword(ConsentInterface $consent, string $text): void
    {
        Container::get(ConsentRepositoryInterface::class)->save(
            Container::get(ConsentDraftFactoryInterface::class)->create(
                $consent->getId(),
                $consent->getCode(),
                $consent->getTitle(),
                $text,
                $consent->getCmsPageId(),
                $consent->isRequired(),
                $consent->isActive(),
                $consent->getSortOrder(),
                $consent->getStoreIds(),
                $consent->getFormCodes(),
                $consent->getWithdrawalActionCodes()
            )
        );
    }

    /**
     * @return int
     */
    private static function quoteId(): int
    {
        return Consents::fixtureId('cart');
    }
}
