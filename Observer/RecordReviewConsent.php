<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Observer;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentSubjectFactoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\Binding\ReviewBinding;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\CurrentAction;
use Hryvinskyi\PrivacyConsentFrontend\Model\Journal\SubmissionRecorder;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Review\Model\Review;

/**
 * Journals the consents ticked in the product review form once the review is saved
 *
 * The row names the customer who wrote the review, or is anonymous for a guest, and carries the review id as its
 * reference. A review saved again, or saved by anything other than the review form's own action, journals nothing.
 */
class RecordReviewConsent implements ObserverInterface
{
    private const ACTION = 'review_product_post';

    /**
     * @param CurrentAction $action
     * @param SubmissionRecorder $recorder
     * @param ConsentSubjectFactoryInterface $subjects
     * @param CustomerRepositoryInterface $customers
     */
    public function __construct(
        private readonly CurrentAction $action,
        private readonly SubmissionRecorder $recorder,
        private readonly ConsentSubjectFactoryInterface $subjects,
        private readonly CustomerRepositoryInterface $customers
    ) {
    }

    /**
     * Journal the ticked boxes for the review that was just saved
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $review = $observer->getEvent()->getData('data_object');
        if (!$this->action->isFullName(self::ACTION) || !$review instanceof Review || !$review->isObjectNew()) {
            return;
        }

        $reviewId = $review->getId();
        $this->recorder->record(
            ReviewBinding::FORM_CODE,
            $this->subjectOf($review),
            is_scalar($reviewId) ? (string)$reviewId : null
        );
    }

    /**
     * Get the subject of a review: its customer, or nobody for a guest or a customer who can no longer be read
     *
     * @param Review $review
     * @return ConsentSubjectInterface
     */
    private function subjectOf(Review $review): ConsentSubjectInterface
    {
        $customerId = $review->getData('customer_id');
        $customerId = is_numeric($customerId) ? (int)$customerId : 0;
        if ($customerId < 1) {
            return $this->subjects->anonymous();
        }

        try {
            $email = $this->customers->getById($customerId)->getEmail();

            return $this->subjects->forCustomer($customerId, (string)$email);
        } catch (NoSuchEntityException) {
            return $this->subjects->anonymous();
        }
    }
}
