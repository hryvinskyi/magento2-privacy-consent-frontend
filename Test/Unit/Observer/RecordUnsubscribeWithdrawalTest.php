<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Observer;

use Hryvinskyi\PrivacyConsentFrontend\Observer\RecordUnsubscribeWithdrawal;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ClientAddressFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ConsentSubjectFactoryFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\WithdrawalFake;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Newsletter\Model\Subscriber;
use PHPUnit\Framework\TestCase;

/**
 * A subscriber saved as unsubscribed after it was subscribed is journaled as a withdrawal of the consents that
 * list the newsletter action, for its address alone and, when it belongs to a customer account, for that account
 * too; no other save is, and a failing journal never fails the unsubscribe.
 */
class RecordUnsubscribeWithdrawalTest extends TestCase
{
    /**
     * A subscription made as a guest and linked to an account later was given by the address, so the address is
     * journaled as well as the account; each subject writes only what its own latest records say was given
     *
     * @return void
     */
    public function testACustomersUnsubscribeIsJournaledForTheirAccountAndForTheirAddress(): void
    {
        $withdrawal = new WithdrawalFake();

        $this->observer($withdrawal)->execute(
            $this->event(Subscriber::STATUS_SUBSCRIBED, Subscriber::STATUS_UNSUBSCRIBED, 7)
        );

        self::assertSame(
            [
                [7, 'reader@example.com', 'newsletter_unsubscribe', 3, 'unsubscribe', '203.0.113.77'],
                [null, 'reader@example.com', 'newsletter_unsubscribe', 3, 'unsubscribe', '203.0.113.77'],
            ],
            array_map(
                static fn (array $call): array => [
                    $call['subject']->getCustomerId(),
                    $call['subject']->getEmail(),
                    $call['action'],
                    $call['store'],
                    $call['form'],
                    $call['address'],
                ],
                $withdrawal->journaled
            )
        );
    }

    /**
     * @return void
     */
    public function testAGuestsUnsubscribeIsJournaledByTheirAddressAlone(): void
    {
        $withdrawal = new WithdrawalFake();

        $this->observer($withdrawal)->execute(
            $this->event(Subscriber::STATUS_SUBSCRIBED, Subscriber::STATUS_UNSUBSCRIBED, 0)
        );

        self::assertCount(1, $withdrawal->journaled);
        self::assertNull($withdrawal->journaled[0]['subject']->getCustomerId());
        self::assertSame('reader@example.com', $withdrawal->journaled[0]['subject']->getEmail());
    }

    /**
     * A change that is no unsubscribe of a subscribed person journals nothing, beside the one that does
     *
     * @return void
     */
    public function testOnlyTheChangeFromSubscribedToUnsubscribedIsJournaled(): void
    {
        $withdrawal = new WithdrawalFake();
        $observer = $this->observer($withdrawal);

        // Saved again while still subscribed
        $observer->execute($this->event(Subscriber::STATUS_SUBSCRIBED, Subscriber::STATUS_SUBSCRIBED, 0));
        // Never subscribed: a confirmation was still pending
        $observer->execute($this->event(Subscriber::STATUS_NOT_ACTIVE, Subscriber::STATUS_UNSUBSCRIBED, 0));
        self::assertSame([], $withdrawal->journaled);

        $observer->execute($this->event(Subscriber::STATUS_SUBSCRIBED, Subscriber::STATUS_UNSUBSCRIBED, 0));
        self::assertCount(1, $withdrawal->journaled);
    }

    /**
     * A failure journaling the account does not keep the address from being journaled, and neither fails the save
     *
     * @return void
     */
    public function testAFailingJournalIsLoggedByClassAndCodeOnlyForEachSubjectAndNeverFailsTheUnsubscribe(): void
    {
        $withdrawal = new WithdrawalFake(new \RuntimeException('reader@example.com cannot be journaled', 42));
        $logger = new LoggerFake();

        $this->observer($withdrawal, $logger)->execute(
            $this->event(Subscriber::STATUS_SUBSCRIBED, Subscriber::STATUS_UNSUBSCRIBED, 7)
        );

        self::assertCount(2, $logger->entries);
        foreach ($logger->entries as $entry) {
            self::assertSame('error', $entry['level']);
            self::assertSame(['exception' => \RuntimeException::class, 'code' => 42], $entry['context']);
            self::assertStringNotContainsString('reader@example.com', $entry['message']);
        }
    }

    /**
     * @param WithdrawalFake $withdrawal
     * @param LoggerFake|null $logger
     * @return RecordUnsubscribeWithdrawal
     */
    private function observer(WithdrawalFake $withdrawal, ?LoggerFake $logger = null): RecordUnsubscribeWithdrawal
    {
        return new RecordUnsubscribeWithdrawal(
            new ConsentSubjectFactoryFake(),
            $withdrawal,
            new ClientAddressFake('203.0.113.77'),
            $logger ?? new LoggerFake(),
            'newsletter_unsubscribe'
        );
    }

    /**
     * @param int $before
     * @param int $after
     * @param int $customerId
     * @return Observer
     */
    private function event(int $before, int $after, int $customerId): Observer
    {
        $subscriber = $this->createMock(Subscriber::class);
        $subscriber->method('getOrigData')->willReturn((string)$before);
        $subscriber->method('getData')->willReturnCallback(
            static fn (string $key = ''): mixed => match ($key) {
                'subscriber_status' => (string)$after,
                'customer_id' => (string)$customerId,
                'subscriber_email' => 'Reader@Example.com',
                'store_id' => '3',
                default => null,
            }
        );
        $observer = new Observer();
        $observer->setData('event', new Event(['subscriber' => $subscriber]));

        return $observer;
    }
}
