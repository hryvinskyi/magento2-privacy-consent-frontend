<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Controller;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Subscribers;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Message\MessageInterface;
use Magento\Newsletter\Model\Subscriber;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * The newsletter page of the customer account through the real controller: subscribing without a required consent
 * is refused and nothing is saved; with it the subscription is saved and journaled for the customer; saving the
 * page where nothing would be subscribed is never refused.
 */
#[AppIsolation(true), DbIsolation(true), DataFixture(CustomerFixture::class, as: 'customer')]
class NewsletterAccountConsentTest extends FormControllerCase
{
    /**
     * @return void
     */
    public function testSubscribingWithoutTheRequiredBoxSavesNothingAndShowsTheError(): void
    {
        Consents::save('acc_privacy', 'I agree.', null, true, ['newsletter_account'], 0, null, 'Privacy Policy');
        $customerId = $this->signIn();

        $this->submit('newsletter/manage/save', ['is_subscribed' => '1']);

        $this->assertRedirect($this->stringContains('newsletter/manage'));
        $this->assertSessionMessages(
            $this->containsEqual('Please accept: Privacy Policy.'),
            MessageInterface::TYPE_ERROR
        );
        self::assertNull(Subscribers::statusOfCustomer($customerId));
        self::assertSame([], $this->journal());
    }

    /**
     * @return void
     */
    public function testSubscribingWithTheRequiredBoxSavesTheSubscriptionAndJournalsTheCustomer(): void
    {
        $privacy = Consents::save('acc_privacy', 'I agree.', null, true, ['newsletter_account']);
        $customerId = $this->signIn();

        $this->submit('newsletter/manage/save', ['is_subscribed' => '1'] + self::ticked($privacy));

        self::assertSame(Subscriber::STATUS_SUBSCRIBED, Subscribers::statusOfCustomer($customerId));
        $rows = $this->journal();
        self::assertCount(1, $rows);
        self::assertSame(ConsentAction::Given, $rows[0]->getAction());
        self::assertSame('acc_privacy', $rows[0]->getConsentCode());
        self::assertSame(Consents::currentVersionId($privacy), $rows[0]->getVersionId());
        self::assertSame('newsletter_account', $rows[0]->getFormCode());
        self::assertSame($customerId, $rows[0]->getCustomerId());
        self::assertSame(
            Container::get(CustomerRepositoryInterface::class)->getById($customerId)->getEmail(),
            $rows[0]->getEmail()
        );
        self::assertSame(self::STORED_ADDRESS, $rows[0]->getIp());
    }

    /**
     * Saving the page with the box still ticked subscribes nobody, so it asks for nothing and journals nothing
     *
     * @return void
     */
    public function testSavingTheAlreadySubscribedCustomersPageIsNotRefusedAndJournalsNothing(): void
    {
        Consents::save('acc_privacy', 'I agree.', null, true, ['newsletter_account']);
        $customerId = $this->signIn();
        Subscribers::subscribeCustomer($customerId);

        $this->submit('newsletter/manage/save', ['is_subscribed' => '1']);

        $this->assertSessionMessages(
            $this->containsEqual('We have updated your subscription.'),
            MessageInterface::TYPE_SUCCESS
        );
        $this->assertSessionMessages($this->isEmpty(), MessageInterface::TYPE_ERROR);
        self::assertSame([], $this->journal());
    }

    /**
     * @return int
     */
    private function signIn(): int
    {
        $customerId = Consents::fixtureId('customer');
        Container::get(Session::class)->loginById($customerId);

        return $customerId;
    }
}
