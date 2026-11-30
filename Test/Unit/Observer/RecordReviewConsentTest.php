<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Observer;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\CurrentAction;
use Hryvinskyi\PrivacyConsentFrontend\Model\Journal\SubmissionRecorder;
use Hryvinskyi\PrivacyConsentFrontend\Observer\RecordReviewConsent;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ConsentSubjectFactoryFake;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Review\Model\Review;
use PHPUnit\Framework\TestCase;

/**
 * The consents ticked in the product review form are journaled once the review is saved, for the customer who wrote
 * it, or as an anonymous row for a guest, with the review id as the reference. A review saved again, or saved by
 * anything other than the review form, journals nothing.
 */
class RecordReviewConsentTest extends TestCase
{
    /**
     * @return void
     */
    public function testAGuestReviewIsJournaledAsAnAnonymousRowNamingTheReview(): void
    {
        $recorder = $this->createMock(SubmissionRecorder::class);
        $recorder->expects(self::once())->method('record')->with(
            'review',
            self::callback(static fn (ConsentSubjectInterface $subject): bool => $subject->isAnonymous()),
            '15'
        );

        $this->observer('review_product_post', $recorder)->execute($this->event(15, null, true));
    }

    /**
     * @return void
     */
    public function testACustomersReviewIsJournaledByTheCustomersIdAndEmail(): void
    {
        $recorder = $this->createMock(SubmissionRecorder::class);
        $recorder->expects(self::once())->method('record')->with(
            'review',
            self::callback(
                static fn (ConsentSubjectInterface $subject): bool => $subject->getCustomerId() === 7
                    && $subject->getEmail() === 'jane@example.com'
            ),
            '15'
        );
        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getEmail')->willReturn('jane@example.com');
        $customers = $this->createMock(CustomerRepositoryInterface::class);
        $customers->method('getById')->with(7)->willReturn($customer);

        $this->observer('review_product_post', $recorder, $customers)->execute($this->event(15, 7, true));
    }

    /**
     * @return void
     */
    public function testAReviewWhoseCustomerCanNoLongerBeReadIsStillJournaledAsAnonymous(): void
    {
        $recorder = $this->createMock(SubmissionRecorder::class);
        $recorder->expects(self::once())->method('record')->with(
            'review',
            self::callback(static fn (ConsentSubjectInterface $subject): bool => $subject->isAnonymous()),
            '15'
        );
        $customers = $this->createMock(CustomerRepositoryInterface::class);
        $customers->method('getById')->willThrowException(new NoSuchEntityException());

        $this->observer('review_product_post', $recorder, $customers)->execute($this->event(15, 7, true));
    }

    /**
     * @return void
     */
    public function testAReviewSavedAgainJournalsNothing(): void
    {
        $recorder = $this->createMock(SubmissionRecorder::class);
        $recorder->expects(self::never())->method('record');

        $this->observer('review_product_post', $recorder)->execute($this->event(15, null, false));
    }

    /**
     * @return void
     */
    public function testAReviewSavedByAnotherActionJournalsNothing(): void
    {
        $recorder = $this->createMock(SubmissionRecorder::class);
        $recorder->expects(self::never())->method('record');

        $this->observer('review_product_save', $recorder)->execute($this->event(15, null, true));
    }

    /**
     * @param string $fullActionName
     * @param SubmissionRecorder $recorder
     * @param CustomerRepositoryInterface|null $customers
     * @return RecordReviewConsent
     */
    private function observer(
        string $fullActionName,
        SubmissionRecorder $recorder,
        ?CustomerRepositoryInterface $customers = null
    ): RecordReviewConsent {
        $request = $this->createMock(HttpRequest::class);
        $request->method('getFullActionName')->willReturn($fullActionName);

        return new RecordReviewConsent(
            new CurrentAction($request),
            $recorder,
            new ConsentSubjectFactoryFake(),
            $customers ?? $this->createMock(CustomerRepositoryInterface::class)
        );
    }

    /**
     * @param int $reviewId
     * @param int|null $customerId
     * @param bool $isNew
     * @return Observer
     */
    private function event(int $reviewId, ?int $customerId, bool $isNew): Observer
    {
        $review = $this->createMock(Review::class);
        $review->method('getId')->willReturn($reviewId);
        $review->method('isObjectNew')->willReturn($isNew);
        $review->method('getData')->willReturnCallback(
            static fn (mixed $key = ''): mixed => $key === 'customer_id' ? $customerId : null
        );
        $observer = new Observer();
        $observer->setData('event', new Event(['data_object' => $review]));

        return $observer;
    }
}
