<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentRepositoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentWithdrawalInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use Magento\Store\Model\StoreManagerInterface;

/**
 * A withdrawal the signed-in customer makes on their consents page
 *
 * It is made in the store view the page lists consents for, which is not always the store view the customer's
 * account was created in, so a consent the page offers is never refused as not shown there.
 */
class AccountWithdrawal
{
    /**
     * @param ConsentWithdrawalInterface $withdrawal
     * @param ConsentRepositoryInterface $consents
     * @param Session $customerSession
     * @param StoreManagerInterface $storeManager
     * @param ClientAddressInterface $clientAddress The store's visitor address of the request
     */
    public function __construct(
        private readonly ConsentWithdrawalInterface $withdrawal,
        private readonly ConsentRepositoryInterface $consents,
        private readonly Session $customerSession,
        private readonly StoreManagerInterface $storeManager,
        private readonly ClientAddressInterface $clientAddress
    ) {
    }

    /**
     * Withdraw a consent for the signed-in customer
     *
     * @param string $consentCode
     * @return Phrase The sentence that tells the customer which consent they withdrew
     * @throws LocalizedException When the withdrawal is refused; its message may be shown to the customer
     */
    public function withdraw(string $consentCode): Phrase
    {
        $address = $this->clientAddress->current();
        $this->withdrawal->withdraw(
            (int)$this->customerSession->getCustomerId(),
            $consentCode,
            (int)$this->storeManager->getStore()->getId(),
            $address !== '' ? $address : null
        );

        return __('You withdrew your consent to "%1".', $this->consents->getByCode($consentCode)->getTitle());
    }
}
