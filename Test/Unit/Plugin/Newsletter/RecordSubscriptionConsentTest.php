<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Plugin\Newsletter;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\CurrentAction;
use Hryvinskyi\PrivacyConsentFrontend\Model\Journal\SubmissionRecorder;
use Hryvinskyi\PrivacyConsentFrontend\Plugin\Newsletter\RecordSubscriptionConsent;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ConsentSubjectFactoryFake;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Newsletter\Model\Subscriber;
use Magento\Newsletter\Model\SubscriptionManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The consents ticked in a newsletter form are journaled once the subscription is saved, under the form code of the
 * action that asked for it, for the subscriber's customer account or its address alone, and for no other action.
 */
class RecordSubscriptionConsentTest extends TestCase
{
    private const FORM_CODES = [
        'newsletter_subscriber_new' => 'newsletter',
        'newsletter_manage_save' => 'newsletter_account',
    ];

    /**
     * @param string $method The subscription manager call that saved the subscription
     * @param string $action
     * @param int $customerId The subscriber's customer, 0 for a guest
     * @param string $formCode
     * @param int|null $subjectCustomerId
     * @return void
     */
    #[DataProvider('subscriptions')]
    public function testTheSubscriberIsJournaledUnderTheFormOfTheActionThatSubscribedThem(
        string $method,
        string $action,
        int $customerId,
        string $formCode,
        ?int $subjectCustomerId
    ): void {
        $recorder = $this->createMock(SubmissionRecorder::class);
        $recorder->expects(self::once())->method('record')->with(
            $formCode,
            self::callback(
                static fn (ConsentSubjectInterface $subject): bool => $subject->getCustomerId() === $subjectCustomerId
                    && $subject->getEmail() === 'reader@example.com'
            ),
            null
        );
        $subscriber = $this->subscriber($customerId);

        $result = $this->plugin($action, $recorder)
            ->$method($this->createMock(SubscriptionManagerInterface::class), $subscriber);

        self::assertSame($subscriber, $result);
    }

    /**
     * @return array<string, array{string, string, int, string, int|null}>
     */
    public static function subscriptions(): array
    {
        return [
            'footer, an address alone' => ['afterSubscribe', 'newsletter_subscriber_new', 0, 'newsletter', null],
            'footer, an address of a customer' => [
                'afterSubscribeCustomer', 'newsletter_subscriber_new', 7, 'newsletter', 7,
            ],
            'account page' => ['afterSubscribeCustomer', 'newsletter_manage_save', 7, 'newsletter_account', 7],
        ];
    }

    /**
     * @return void
     */
    public function testASubscriptionSavedByAnotherActionJournalsNothing(): void
    {
        $recorder = $this->createMock(SubmissionRecorder::class);
        $recorder->expects(self::never())->method('record');

        $this->plugin('customer_account_createpost', $recorder)->afterSubscribeCustomer(
            $this->createMock(SubscriptionManagerInterface::class),
            $this->subscriber(7)
        );
    }

    /**
     * @param string $action
     * @param SubmissionRecorder $recorder
     * @return RecordSubscriptionConsent
     */
    private function plugin(string $action, SubmissionRecorder $recorder): RecordSubscriptionConsent
    {
        $request = $this->createMock(HttpRequest::class);
        $request->method('getFullActionName')->willReturn($action);

        return new RecordSubscriptionConsent(
            new CurrentAction($request),
            $recorder,
            new ConsentSubjectFactoryFake(),
            self::FORM_CODES
        );
    }

    /**
     * @param int $customerId
     * @return Subscriber
     */
    private function subscriber(int $customerId): Subscriber
    {
        $subscriber = $this->createMock(Subscriber::class);
        $subscriber->method('getData')->willReturnCallback(
            static fn (string $key = ''): mixed => match ($key) {
                'customer_id' => $customerId,
                'subscriber_email' => 'Reader@Example.com',
                default => null,
            }
        );

        return $subscriber;
    }
}
