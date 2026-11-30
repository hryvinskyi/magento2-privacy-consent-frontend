<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Controller;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\RefusedTicksInterface;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Subscribers;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Message\MessageInterface;
use Magento\Newsletter\Model\Subscriber;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * The footer newsletter form through the real controller: a required consent that is not ticked stops the
 * subscription; ticked consents are journaled once the subscription is saved, for the customer when the address
 * belongs to one; a subscription the form itself refuses journals nothing.
 */
#[AppIsolation(true), DbIsolation(true)]
class NewsletterFooterConsentTest extends FormControllerCase
{
    private const EMAIL = 'consent.footer@example.com';
    private const SUBSCRIBED_EMAIL = 'consent.already.subscribed@example.com';

    /**
     * @return void
     */
    public function testASubscriptionWithoutTheRequiredBoxIsNotSavedAndJournalsNothing(): void
    {
        Consents::save('news_privacy', 'I agree.', null, true, ['newsletter'], 0, null, 'Privacy Policy');

        $this->submit('newsletter/subscriber/new', ['email' => self::EMAIL]);

        $this->assertRedirect($this->anything());
        $this->assertSessionMessages(
            $this->containsEqual('Please accept: Privacy Policy.'),
            MessageInterface::TYPE_ERROR
        );
        self::assertNull(Subscribers::statusOfAddress(self::EMAIL));
        self::assertSame([], $this->journal());
    }

    /**
     * The footer form sits on pages the store caches, so the refusal returns the visitor to a page that never
     * prints the boxes: ticks parked in the session would wait for a later page of someone else's view
     *
     * @return void
     */
    public function testARefusedSubscriptionLeavesNoTicksInTheSession(): void
    {
        Consents::save('news_privacy', 'I agree.', null, true, ['newsletter'], 1, null, 'Privacy Policy');
        $marketing = Consents::save('news_marketing', 'Send news.', null, false, ['newsletter'], 2);

        $this->submit('newsletter/subscriber/new', ['email' => self::EMAIL] + self::ticked($marketing));

        $this->assertSessionMessages(
            $this->containsEqual('Please accept: Privacy Policy.'),
            MessageInterface::TYPE_ERROR
        );
        self::assertSame([], Container::get(RefusedTicksInterface::class)->takeFor('newsletter'));
    }

    /**
     * The request carries only the address and the box, as a browser sends a box joined to the form by its
     * `form` attribute
     *
     * @return void
     */
    public function testAGuestSubscriptionWithTheRequiredBoxIsSavedAndJournaledByItsEmail(): void
    {
        $privacy = Consents::save('news_privacy', 'I agree.', null, true, ['newsletter']);

        $this->submit('newsletter/subscriber/new', ['email' => self::EMAIL] + self::ticked($privacy));

        self::assertSame(Subscriber::STATUS_SUBSCRIBED, Subscribers::statusOfAddress(self::EMAIL));
        $rows = $this->journal();
        self::assertCount(1, $rows);
        self::assertSame(ConsentAction::Given, $rows[0]->getAction());
        self::assertSame('news_privacy', $rows[0]->getConsentCode());
        self::assertSame(Consents::currentVersionId($privacy), $rows[0]->getVersionId());
        self::assertSame('newsletter', $rows[0]->getFormCode());
        self::assertSame(Consents::defaultStoreId(), $rows[0]->getStoreId());
        self::assertNull($rows[0]->getCustomerId());
        self::assertSame(self::EMAIL, $rows[0]->getEmail());
        self::assertSame(self::STORED_ADDRESS, $rows[0]->getIp());
    }

    /**
     * @return void
     */
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAnAddressThatBelongsToACustomerIsJournaledWithTheCustomersId(): void
    {
        $privacy = Consents::save('news_privacy', 'I agree.', null, true, ['newsletter']);
        $customerId = Consents::fixtureId('customer');
        $email = Container::get(CustomerRepositoryInterface::class)->getById($customerId)->getEmail();

        $this->submit('newsletter/subscriber/new', ['email' => $email] + self::ticked($privacy));

        self::assertSame(Subscriber::STATUS_SUBSCRIBED, Subscribers::statusOfCustomer($customerId));
        $rows = $this->journal();
        self::assertCount(1, $rows);
        self::assertSame($customerId, $rows[0]->getCustomerId());
        self::assertSame($email, $rows[0]->getEmail());
    }

    /**
     * @return void
     */
    public function testAnAddressThatIsAlreadySubscribedJournalsNothingWhileTheNextOneDoes(): void
    {
        $privacy = Consents::save('news_privacy', 'I agree.', null, true, ['newsletter']);
        Subscribers::subscribeAddress(self::SUBSCRIBED_EMAIL);

        $this->submit('newsletter/subscriber/new', ['email' => self::SUBSCRIBED_EMAIL] + self::ticked($privacy));

        $this->assertSessionMessages($this->logicalNot($this->isEmpty()), MessageInterface::TYPE_ERROR);
        self::assertSame([], $this->journal());

        $this->nextRequest();
        $this->submit('newsletter/subscriber/new', ['email' => self::EMAIL] + self::ticked($privacy));

        $rows = $this->journal();
        self::assertCount(1, $rows);
        self::assertSame(self::EMAIL, $rows[0]->getEmail());
    }
}
