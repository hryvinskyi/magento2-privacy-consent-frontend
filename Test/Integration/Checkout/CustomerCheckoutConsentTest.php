<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Checkout;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentRecordInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Exception\MissingConsentException;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Checkout;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\CustomerUserContext;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Journal;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Api\PaymentInformationManagementInterface;
use Magento\Checkout\Test\Fixture\SetBillingAddress;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod;
use Magento\Checkout\Test\Fixture\SetShippingAddress;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\Data\PaymentInterface;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\CustomerCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * A signed-in customer's order, placed through the service the storefront's REST call reaches, in the REST area: it
 * is refused while a required checkout consent is not ticked, and once placed, the ticked consents are journaled for
 * the customer and the order. An order that cannot be placed journals nothing.
 */
#[AppArea('webapi_rest')]
#[AppIsolation(true)]
#[DbIsolation(true)]
class CustomerCheckoutConsentTest extends TestCase
{
    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCart::class, ['customer_id' => '$customer.id$'], 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 1]),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethod::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAnOrderWithoutTheRequiredConsentIsNotPlacedAndTheErrorNamesTheConsent(): void
    {
        self::requiredCheckoutConsent();
        $quoteId = self::quoteId();

        try {
            $this->place($quoteId, Checkout::payment(null));
            self::fail('The order was placed without the required consent.');
        } catch (MissingConsentException $refusal) {
            self::assertSame('Please accept: Privacy Policy.', $refusal->getMessage());
        }

        self::assertSame([], Checkout::ordersOf($quoteId));
        self::assertTrue(Checkout::isActive($quoteId));
        self::assertSame([], Journal::rows());
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCart::class, ['customer_id' => '$customer.id$'], 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 1]),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethod::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAnOrderWithTheConsentIsPlacedAndJournaledForTheCustomerAndTheOrder(): void
    {
        $consent = self::requiredCheckoutConsent();
        $quoteId = self::quoteId();

        $this->place($quoteId, Checkout::payment(['privacy_policy' => Consents::currentVersionId($consent)]));

        $order = Checkout::onlyOrderOf($quoteId);
        self::assertSame(
            [[
                'action' => ConsentAction::Given,
                'consent' => $consent->getId(),
                'version' => Consents::currentVersionId($consent),
                'form' => 'checkout',
                'store' => Consents::defaultStoreId(),
                'customer' => Consents::fixtureId('customer'),
                'email' => strtolower(Checkout::fixtureValue('customer', 'email')),
                'reference' => $order->getIncrementId(),
            ]],
            self::journaled()
        );
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCart::class, ['customer_id' => '$customer.id$'], 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 1]),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAnOrderThatCannotBePlacedJournalsNothingWhileTheNextAttemptDoes(): void
    {
        $consent = self::requiredCheckoutConsent();
        $quoteId = self::quoteId();
        $ticked = ['privacy_policy' => Consents::currentVersionId($consent)];

        try {
            $this->place($quoteId, Checkout::payment($ticked));
            self::fail('An order without a delivery method was placed.');
        } catch (LocalizedException $failure) {
            self::assertNotInstanceOf(MissingConsentException::class, $failure);
        }
        self::assertSame([], Journal::rows(), 'The failed attempt journaled the consent.');

        Container::get(SetDeliveryMethod::class)->apply(['cart_id' => $quoteId]);
        $this->place($quoteId, Checkout::payment($ticked));

        self::assertSame(
            [Checkout::onlyOrderOf($quoteId)->getIncrementId()],
            array_column(self::journaled(), 'reference')
        );
    }

    /**
     * Place the customer's cart as the storefront's REST call does
     *
     * @param int $quoteId
     * @param PaymentInterface $payment
     * @return void
     */
    private function place(int $quoteId, PaymentInterface $payment): void
    {
        CustomerUserContext::signIn(Consents::fixtureId('customer'));
        Container::get(PaymentInformationManagementInterface::class)
            ->savePaymentInformationAndPlaceOrder($quoteId, $payment);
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
     * @return int
     */
    private static function quoteId(): int
    {
        return Consents::fixtureId('cart');
    }

    /**
     * The journal, one row per entry, by what a checkout row must name
     *
     * @return list<array<string, mixed>>
     */
    private static function journaled(): array
    {
        return array_map(
            static fn (ConsentRecordInterface $row): array => [
                'action' => $row->getAction(),
                'consent' => $row->getConsentId(),
                'version' => $row->getVersionId(),
                'form' => $row->getFormCode(),
                'store' => $row->getStoreId(),
                'customer' => $row->getCustomerId(),
                'email' => $row->getEmail(),
                'reference' => $row->getReference(),
            ],
            Journal::rows()
        );
    }
}
