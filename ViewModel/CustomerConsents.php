<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\ViewModel;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentWithdrawalInterface;
use Hryvinskyi\PrivacyConsentApi\Api\CustomerConsentsInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentApi\Api\Data\CustomerConsentStateInterface;
use Hryvinskyi\PrivacyConsentApi\Api\FormListInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Phrase;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * What the consents page shows the signed-in customer, and says it in words
 *
 * Nothing here is private to a visitor until the block that prints it runs for a signed-in customer, so the block
 * must be placed on a page that is not served from the full-page cache.
 */
class CustomerConsents implements ArgumentInterface
{
    public const WITHDRAW_PATH = 'privacyconsent/consents/withdraw';

    /**
     * @param CustomerConsentsInterface $consents
     * @param StoreManagerInterface $storeManager
     * @param Session $customerSession
     * @param FormListInterface $forms
     * @param TimezoneInterface $timezone
     * @param UrlInterface $url
     * @param FormKey $formKey
     */
    public function __construct(
        private readonly CustomerConsentsInterface $consents,
        private readonly StoreManagerInterface $storeManager,
        private readonly Session $customerSession,
        private readonly FormListInterface $forms,
        private readonly TimezoneInterface $timezone,
        private readonly UrlInterface $url,
        private readonly FormKey $formKey
    ) {
    }

    /**
     * Get the signed-in customer's state of each consent the current store view shows; none for a visitor
     *
     * @return list<CustomerConsentStateInterface>
     */
    public function forCurrentCustomer(): array
    {
        $customerId = (int)$this->customerSession->getCustomerId();
        if ($customerId < 1) {
            return [];
        }

        return $this->consents->forCustomer($customerId, (int)$this->storeManager->getStore()->getId());
    }

    /**
     * Say what the state is: what the customer's latest record of the consent states, or that there is none
     *
     * @param CustomerConsentStateInterface $state
     * @return Phrase
     */
    public function stateLabel(CustomerConsentStateInterface $state): Phrase
    {
        return match ($state->getLatestRecord()?->getAction()) {
            ConsentAction::Given => __('Given'),
            ConsentAction::Withdrawn => __('Withdrawn'),
            null => __('Not given'),
        };
    }

    /**
     * Get the name of a form
     *
     * A withdrawal on this page reads "My account", a form of the store its label, and a code no form has is
     * printed as it is.
     *
     * @param string $formCode
     * @return string
     */
    public function formLabel(string $formCode): string
    {
        if ($formCode === ConsentWithdrawalInterface::FORM_CODE_ACCOUNT) {
            return (string)__('My account');
        }
        $form = $this->forms->getAll()[$formCode] ?? null;

        return $form === null ? $formCode : (string)$form->getLabel();
    }

    /**
     * Format a stored moment (UTC) in the store's timezone
     *
     * @param \DateTimeInterface $moment
     * @return string
     */
    public function formatDate(\DateTimeInterface $moment): string
    {
        return $this->timezone->formatDateTime($moment, \IntlDateFormatter::SHORT, \IntlDateFormatter::SHORT);
    }

    /**
     * Get the address a withdrawal is posted to
     *
     * @return string
     */
    public function withdrawUrl(): string
    {
        return $this->url->getUrl(self::WITHDRAW_PATH);
    }

    /**
     * Get the form key a withdrawal is posted with
     *
     * @return string
     */
    public function formKey(): string
    {
        return $this->formKey->getFormKey();
    }
}
