<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Controller;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal\NewsletterUnsubscribe;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Subscribers;
use Laminas\Stdlib\Parameters;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Message\MessageInterface;
use Magento\Newsletter\Model\Subscriber;
use Magento\Framework\UrlInterface;
use Magento\TestFramework\Request as TestRequest;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * Withdrawing a consent on the consents page through the real controller: an optional consent the customer gave is
 * withdrawn once and its action runs; a forged request for a consent that cannot be withdrawn changes nothing; a
 * visitor who is not signed in writes nothing; the customer returns to the page they came from when it is a page of
 * this store, and to the consents page otherwise.
 */
#[AppIsolation(true), DbIsolation(true), DataFixture(CustomerFixture::class, as: 'customer')]
class WithdrawConsentTest extends ConsentsCase
{
    /**
     * @return void
     */
    public function testAnOptionalConsentIsWithdrawnOnceAndTheCustomerIsUnsubscribed(): void
    {
        $marketing = $this->marketing();
        $customerId = $this->signIn();
        Subscribers::subscribeCustomer($customerId);
        $this->give($marketing, $customerId, 'registration');

        $this->submit('privacyconsent/consents/withdraw', ['consent' => 'marketing']);

        $rows = $this->journal();
        self::assertSame(
            [ConsentAction::Given, ConsentAction::Withdrawn],
            array_map(static fn ($row): ConsentAction => $row->getAction(), $rows),
            'The unsubscribe the action causes adds no second withdrawn row.'
        );
        self::assertSame('marketing', $rows[1]->getConsentCode());
        self::assertSame('account', $rows[1]->getFormCode());
        self::assertSame($customerId, $rows[1]->getCustomerId());
        self::assertSame($rows[0]->getVersionId(), $rows[1]->getVersionId());
        self::assertSame(self::STORED_ADDRESS, $rows[1]->getIp());
        self::assertSame(Subscriber::STATUS_UNSUBSCRIBED, Subscribers::statusOfCustomer($customerId));
        $this->assertSessionMessages(
            $this->containsEqual('You withdrew your consent to &quot;Marketing mails&quot;.'),
            MessageInterface::TYPE_SUCCESS
        );
    }

    /**
     * @return void
     */
    public function testAForgedRequestForARequiredConsentWritesNothingAndKeepsTheSubscription(): void
    {
        $privacy = Consents::save(
            'privacy',
            'I agree.',
            null,
            true,
            ['contact'],
            0,
            null,
            'Privacy policy',
            [NewsletterUnsubscribe::CODE]
        );
        $customerId = $this->signIn();
        Subscribers::subscribeCustomer($customerId);
        $this->give($privacy, $customerId, 'contact');

        $this->submit('privacyconsent/consents/withdraw', ['consent' => 'privacy']);

        self::assertSame([ConsentAction::Given], array_map(
            static fn ($row): ConsentAction => $row->getAction(),
            $this->journal()
        ));
        self::assertSame(Subscriber::STATUS_SUBSCRIBED, Subscribers::statusOfCustomer($customerId));
        $this->assertSessionMessages(
            $this->containsEqual('The consent &quot;Privacy policy&quot; is required and cannot be withdrawn.'),
            MessageInterface::TYPE_ERROR
        );
    }

    /**
     * @return void
     */
    public function testAVisitorWhoIsNotSignedInIsSentToTheSignInPageAndWithdrawsNothing(): void
    {
        $marketing = $this->marketing();
        $customerId = Consents::fixtureId('customer');
        $this->give($marketing, $customerId, 'registration');

        $this->submit('privacyconsent/consents/withdraw', ['consent' => 'marketing']);

        $this->assertRedirect($this->stringContains('customer/account/login'));
        self::assertSame([ConsentAction::Given], array_map(
            static fn ($row): ConsentAction => $row->getAction(),
            $this->journal()
        ));
    }

    /**
     * @return void
     */
    public function testTheCustomerReturnsToThePageOfThisStoreTheyCameFrom(): void
    {
        $referer = $this->storeUrl('customer/account/');

        $this->withdrawFrom($referer);

        $this->assertRedirect($this->equalTo($referer));
    }

    /**
     * @return void
     */
    public function testTheCustomerComesBackToTheConsentsPageFromAPageOfAnotherSite(): void
    {
        $this->withdrawFrom('https://other.example/customer/account/');

        $this->assertRedirect($this->stringContains('privacyconsent/consents'));
    }

    /**
     * Withdraw the consent a signed-in customer gave, coming from the page
     *
     * @param string $referer
     * @return void
     */
    private function withdrawFrom(string $referer): void
    {
        $marketing = $this->marketing();
        $this->give($marketing, $this->signIn(), 'registration');
        $request = $this->getRequest();
        if (!$request instanceof TestRequest) {
            throw new \LogicException('The test application has no test request.');
        }
        $request->setServer(new Parameters(['HTTP_REFERER' => $referer]));

        $this->submit('privacyconsent/consents/withdraw', ['consent' => 'marketing']);
    }

    /**
     * An optional consent whose withdrawal unsubscribes the customer from the newsletter
     *
     * @return ConsentInterface
     */
    private function marketing(): ConsentInterface
    {
        return Consents::save(
            'marketing',
            'Send me offers.',
            null,
            false,
            ['registration'],
            0,
            null,
            'Marketing mails',
            [NewsletterUnsubscribe::CODE]
        );
    }

    /**
     * An address in the current store view
     *
     * @param string $path
     * @return string
     */
    private function storeUrl(string $path): string
    {
        return Container::get(UrlInterface::class)->getBaseUrl() . $path;
    }
}
