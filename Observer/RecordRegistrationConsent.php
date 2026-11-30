<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Observer;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentSubjectFactoryInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\Binding\RegistrationBinding;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\CurrentAction;
use Hryvinskyi\PrivacyConsentFrontend\Model\Journal\SubmissionRecorder;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Journals the consents ticked in the registration form for the customer the form just created
 *
 * Acts only when the registration event comes from the registration form's own action.
 */
class RecordRegistrationConsent implements ObserverInterface
{
    private const ACTION = 'customer_account_createpost';

    /**
     * @param CurrentAction $action
     * @param SubmissionRecorder $recorder
     * @param ConsentSubjectFactoryInterface $subjects
     */
    public function __construct(
        private readonly CurrentAction $action,
        private readonly SubmissionRecorder $recorder,
        private readonly ConsentSubjectFactoryInterface $subjects
    ) {
    }

    /**
     * Journal the ticked boxes for the new customer
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $customer = $observer->getEvent()->getData('customer');
        if (!$this->action->isFullName(self::ACTION) || !$customer instanceof CustomerInterface) {
            return;
        }

        $this->recorder->record(
            RegistrationBinding::FORM_CODE,
            $this->subjects->forCustomer((int)$customer->getId(), (string)$customer->getEmail()),
            null
        );
    }
}
