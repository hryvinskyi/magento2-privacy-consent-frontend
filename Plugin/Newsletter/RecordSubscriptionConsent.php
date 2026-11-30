<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Plugin\Newsletter;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentSubjectFactoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\CurrentAction;
use Hryvinskyi\PrivacyConsentFrontend\Model\Journal\SubmissionRecorder;
use Magento\Newsletter\Model\Subscriber;
use Magento\Newsletter\Model\SubscriptionManagerInterface;

/**
 * Journals the consents ticked in a newsletter form once its subscription is saved
 *
 * The form code comes from the action that asked for the subscription, by the map the module is configured with
 * (full action name in lower case to form code); a subscription saved by any other action, such as the one a
 * registration form asks for, journals nothing. The row names the subscriber's e-mail address and its customer
 * account when it has one.
 */
class RecordSubscriptionConsent
{
    /**
     * @param CurrentAction $action
     * @param SubmissionRecorder $recorder
     * @param ConsentSubjectFactoryInterface $subjects
     * @param array<string,string> $formCodes Form code by lower-case full action name
     */
    public function __construct(
        private readonly CurrentAction $action,
        private readonly SubmissionRecorder $recorder,
        private readonly ConsentSubjectFactoryInterface $subjects,
        private readonly array $formCodes
    ) {
    }

    /**
     * Journal the ticked boxes after an e-mail address was subscribed
     *
     * @param SubscriptionManagerInterface $subject
     * @param Subscriber $result
     * @return Subscriber
     */
    public function afterSubscribe(SubscriptionManagerInterface $subject, Subscriber $result): Subscriber
    {
        return $this->record($result);
    }

    /**
     * Journal the ticked boxes after a customer was subscribed
     *
     * @param SubscriptionManagerInterface $subject
     * @param Subscriber $result
     * @return Subscriber
     */
    public function afterSubscribeCustomer(SubscriptionManagerInterface $subject, Subscriber $result): Subscriber
    {
        return $this->record($result);
    }

    /**
     * Journal the ticked boxes when the current action is one a form code is configured for
     *
     * @param Subscriber $subscriber
     * @return Subscriber
     */
    private function record(Subscriber $subscriber): Subscriber
    {
        foreach ($this->formCodes as $fullActionName => $formCode) {
            if ($this->action->isFullName($fullActionName)) {
                $this->recorder->record($formCode, $this->subjectOf($subscriber), null);
                break;
            }
        }

        return $subscriber;
    }

    /**
     * Get the subject of the subscriber: its customer account, or its e-mail address alone
     *
     * @param Subscriber $subscriber
     * @return ConsentSubjectInterface
     */
    private function subjectOf(Subscriber $subscriber): ConsentSubjectInterface
    {
        $customerId = $subscriber->getData('customer_id');
        $email = $subscriber->getData('subscriber_email');
        $email = is_string($email) ? $email : '';

        return is_numeric($customerId) && (int)$customerId > 0
            ? $this->subjects->forCustomer((int)$customerId, $email)
            : $this->subjects->forGuest($email);
    }
}
