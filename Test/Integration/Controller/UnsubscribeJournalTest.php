<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Controller;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentRecordInterface;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Givens;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Subscribers;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Newsletter\Model\Subscriber;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * An unsubscribe wherever it happens is journaled as the withdrawal of the consents that list the newsletter
 * action: a customer ending their subscription on the account page, and a guest through the link of an e-mail, which
 * keeps the visitor's address. A consent that lists no such action is left as it is. A subscription made as a guest
 * and later linked to an account is withdrawn for the address that gave the consent, never for the account.
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class UnsubscribeJournalTest extends FormControllerCase
{
    private const GUEST_EMAIL = 'consent.unsubscribe.guest@example.com';

    private const LINKED_EMAIL = 'consent.unsubscribe.linked@example.com';

    /**
     * @return void
     */
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testACustomerEndingTheSubscriptionOnTheAccountPageWithdrawsTheConsentsOfTheAction(): void
    {
        $marketing = Consents::save(
            'marketing',
            'Send me offers.',
            null,
            false,
            ['newsletter_account'],
            0,
            null,
            'Marketing',
            ['newsletter_unsubscribe']
        );
        $profiling = Consents::save('profiling', 'Profile me.', null, false, ['newsletter_account']);
        $customerId = Consents::fixtureId('customer');
        $email = Container::get(CustomerRepositoryInterface::class)->getById($customerId)->getEmail();
        Givens::byCustomer($marketing, $customerId, $email, 'newsletter_account');
        Givens::byCustomer($profiling, $customerId, $email, 'newsletter_account');
        Subscribers::subscribeCustomer($customerId);
        Container::get(Session::class)->loginById($customerId);

        $this->submit('newsletter/manage/save', []);

        self::assertSame(Subscriber::STATUS_UNSUBSCRIBED, Subscribers::statusOfCustomer($customerId));
        $withdrawn = $this->withdrawnRows();
        self::assertCount(1, $withdrawn);
        self::assertSame('marketing', $withdrawn[0]->getConsentCode());
        self::assertSame('unsubscribe', $withdrawn[0]->getFormCode());
        self::assertSame($customerId, $withdrawn[0]->getCustomerId());
        self::assertSame($email, $withdrawn[0]->getEmail());
    }

    /**
     * The address subscribed as a guest with the consent; the account with that address never gave it
     *
     * @return void
     */
    #[DataFixture(CustomerFixture::class, ['email' => self::LINKED_EMAIL], 'customer')]
    public function testEndingAGuestSubscriptionLinkedToAnAccountWithdrawsTheConsentForTheAddressOnly(): void
    {
        $marketing = Consents::save(
            'marketing',
            'Send me offers.',
            null,
            false,
            ['newsletter'],
            0,
            null,
            'Marketing',
            ['newsletter_unsubscribe']
        );
        Givens::byAddress($marketing, self::LINKED_EMAIL, 'newsletter');
        Subscribers::subscribeAddress(self::LINKED_EMAIL);
        $customerId = Consents::fixtureId('customer');
        Container::get(Session::class)->loginById($customerId);

        $this->submit('newsletter/manage/save', []);

        self::assertSame(Subscriber::STATUS_UNSUBSCRIBED, Subscribers::statusOfCustomer($customerId));
        self::assertSame(
            [[null, self::LINKED_EMAIL]],
            array_map(
                static fn (ConsentRecordInterface $row): array => [$row->getCustomerId(), $row->getEmail()],
                $this->withdrawnRows()
            )
        );
    }

    /**
     * @return void
     */
    public function testAGuestEndingTheSubscriptionWithTheEmailLinkWithdrawsTheConsentsOfTheAction(): void
    {
        // Before any fixture asks for the address: the services keep the first answer they computed
        $this->comeFromClientAddress();
        $marketing = Consents::save(
            'marketing',
            'Send me offers.',
            null,
            false,
            ['newsletter'],
            0,
            null,
            'Marketing',
            ['newsletter_unsubscribe']
        );
        Givens::byAddress($marketing, self::GUEST_EMAIL, 'newsletter');
        $subscriber = Subscribers::subscribeAddress(self::GUEST_EMAIL);
        $this->getRequest()->setParams(['id' => (string)$subscriber->getId(), 'code' => $subscriber->getCode()]);

        $this->dispatch('newsletter/subscriber/unsubscribe');

        self::assertSame(Subscriber::STATUS_UNSUBSCRIBED, Subscribers::statusOfAddress(self::GUEST_EMAIL));
        $withdrawn = $this->withdrawnRows();
        self::assertCount(1, $withdrawn);
        self::assertSame('marketing', $withdrawn[0]->getConsentCode());
        self::assertSame('unsubscribe', $withdrawn[0]->getFormCode());
        self::assertNull($withdrawn[0]->getCustomerId());
        self::assertSame(self::GUEST_EMAIL, $withdrawn[0]->getEmail());
        self::assertSame(self::STORED_ADDRESS, $withdrawn[0]->getIp());
    }

    /**
     * @return list<ConsentRecordInterface>
     */
    private function withdrawnRows(): array
    {
        return array_values(array_filter(
            $this->journal(),
            static fn (ConsentRecordInterface $row): bool => $row->getAction() === ConsentAction::Withdrawn
        ));
    }
}
