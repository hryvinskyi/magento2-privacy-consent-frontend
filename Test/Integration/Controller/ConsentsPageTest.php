<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Controller;

use Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal\NewsletterUnsubscribe;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Journal;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * The consents page of the customer account through the real controller: it lists the signed-in customer's own
 * consents with their version, form, date and state and offers withdrawal only where it is allowed, and it sends a
 * visitor who is not signed in to the sign-in page.
 */
#[AppIsolation(true), DbIsolation(true)]
#[DataFixture(CustomerFixture::class, as: 'customer'), DataFixture(CustomerFixture::class, as: 'other')]
class ConsentsPageTest extends ConsentsCase
{
    /**
     * @return void
     */
    public function testTheCustomerSeesTheirOwnConsentsAndNothingOfAnotherCustomer(): void
    {
        $marketing = Consents::save(
            'marketing',
            'Send me offers.',
            null,
            false,
            ['registration'],
            10,
            null,
            'Marketing mails',
            [NewsletterUnsubscribe::CODE]
        );
        $marketing = Consents::reword($marketing, 'Send me offers and news.');
        $privacy = Consents::save('privacy', 'I agree.', null, true, ['contact'], 20, null, 'Privacy policy');
        $partners = Consents::save(
            'partners',
            'Share with partners.',
            null,
            false,
            ['contact'],
            30,
            null,
            'Partners'
        );
        $customerId = $this->signIn();
        $this->give($marketing, $customerId, 'registration');
        $this->give($privacy, $customerId, 'contact');
        $this->give($partners, Consents::fixtureId('other'), 'contact');

        $this->dispatch('privacyconsent/consents');

        $rows = $this->rows();
        self::assertSame(['Marketing mails', 'Privacy policy', 'Partners'], array_keys($rows));
        self::assertSame(
            [
                'Marketing mails' => ['Given', '2', 'Customer registration'],
                'Privacy policy' => ['Given', '1', 'Contact us'],
                'Partners' => ['Not given', '—', '—'],
            ],
            array_map(
                static fn (array $row): array => [$row['state'], $row['version'], $row['form']],
                $rows
            )
        );
        self::assertMatchesRegularExpression('/\d/', $rows['Marketing mails']['date']);
        self::assertSame('—', $rows['Partners']['date']);
        $withdraw = $rows['Marketing mails']['withdraw'];
        self::assertIsArray($withdraw);
        self::assertStringEndsWith('privacyconsent/consents/withdraw/', $withdraw['action']);
        self::assertSame('marketing', $withdraw['consent']);
        self::assertNotSame('', $withdraw['form_key']);
        self::assertNull($rows['Privacy policy']['withdraw'], 'A required consent offers no withdrawal.');
        self::assertNull($rows['Partners']['withdraw'], 'A consent that is not given offers no withdrawal.');
    }

    /**
     * The stored moment is UTC; the page shows it in the store's timezone, here a day ahead of the stored date
     *
     * @return void
     */
    #[Config('general/locale/timezone', 'Pacific/Auckland', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheDateIsShownInTheStoresTimezone(): void
    {
        $marketing = Consents::save(
            'marketing',
            'Send me offers.',
            null,
            false,
            ['registration'],
            0,
            null,
            'Marketing'
        );
        $customerId = $this->signIn();
        $this->give($marketing, $customerId, 'registration');
        Journal::setCreatedAt('marketing', '2026-01-15 23:30:00');

        $this->dispatch('privacyconsent/consents');

        $rows = $this->rows();
        self::assertArrayHasKey('Marketing', $rows);
        self::assertStringContainsString('1/16/26', $rows['Marketing']['date']);
    }

    /**
     * @return void
     */
    public function testAVisitorWhoIsNotSignedInIsSentToTheSignInPage(): void
    {
        $this->dispatch('privacyconsent/consents');

        $this->assertRedirect($this->stringContains('customer/account/login'));
    }
}
