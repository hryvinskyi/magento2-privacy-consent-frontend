<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Plugin\Contact;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentSubjectFactoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\Binding\ContactBinding;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\CurrentAction;
use Hryvinskyi\PrivacyConsentFrontend\Model\Journal\SubmissionRecorder;
use Magento\Contact\Model\MailInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;

/**
 * Journals the consents ticked in the contact form once its message was sent
 *
 * Acts only when the mail is sent by the contact form's own action. The row names the e-mail the visitor typed, and
 * the signed-in customer when there is one. A message whose e-mail cannot name a subject is journaled as an
 * anonymous row: the mail has already gone out, so nothing here may fail the visitor's request.
 */
class RecordContactConsent
{
    private const ACTION = 'contact_index_post';

    /**
     * @param CurrentAction $action
     * @param RequestInterface $request
     * @param Session $customerSession
     * @param SubmissionRecorder $recorder
     * @param ConsentSubjectFactoryInterface $subjects
     */
    public function __construct(
        private readonly CurrentAction $action,
        private readonly RequestInterface $request,
        private readonly Session $customerSession,
        private readonly SubmissionRecorder $recorder,
        private readonly ConsentSubjectFactoryInterface $subjects
    ) {
    }

    /**
     * Journal the ticked boxes after the contact message was sent
     *
     * @param MailInterface $subject
     * @param mixed $result
     * @return mixed
     */
    public function afterSend(MailInterface $subject, mixed $result): mixed
    {
        if ($this->action->isFullName(self::ACTION)) {
            $this->recorder->record(ContactBinding::FORM_CODE, $this->subjectOfRequest(), null);
        }

        return $result;
    }

    /**
     * Get the subject of the request: the signed-in customer or the guest, by the e-mail the form posted
     *
     * @return ConsentSubjectInterface
     */
    private function subjectOfRequest(): ConsentSubjectInterface
    {
        $email = $this->request->getParam('email');
        $email = is_string($email) ? $email : '';
        $customerId = (int)$this->customerSession->getCustomerId();

        try {
            return $customerId > 0
                ? $this->subjects->forCustomer($customerId, $email)
                : $this->subjects->forGuest($email);
        } catch (\InvalidArgumentException) {
            return $this->subjects->anonymous();
        }
    }
}
