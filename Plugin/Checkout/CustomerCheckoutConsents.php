<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Plugin\Checkout;

use Hryvinskyi\PrivacyConsentApi\Api\Exception\MissingConsentException;
use Hryvinskyi\PrivacyConsentFrontend\Model\Checkout\CheckoutConsentCheck;
use Hryvinskyi\PrivacyConsentFrontend\Model\Checkout\CheckoutConsentJournal;
use Magento\Checkout\Api\PaymentInformationManagementInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\Data\PaymentInterface;

/**
 * The checkout consents of a signed-in customer's order: refused before the order is placed while a required
 * consent is not ticked for its payment, journaled for the customer once it is placed
 *
 * This is the service the storefront's place-order call reaches for a signed-in customer. The rule stops at it: an
 * order placed through any other service than this one and its guest counterpart is neither checked nor journaled.
 */
class CustomerCheckoutConsents
{
    /**
     * @param CheckoutConsentCheck $check
     * @param CheckoutConsentJournal $journal
     */
    public function __construct(
        private readonly CheckoutConsentCheck $check,
        private readonly CheckoutConsentJournal $journal
    ) {
    }

    /**
     * Refuse the order while a required checkout consent is not ticked for its payment
     *
     * @param PaymentInformationManagementInterface $subject
     * @param int|string $cartId
     * @param PaymentInterface $paymentMethod
     * @return void
     * @throws MissingConsentException
     * @throws NoSuchEntityException
     */
    public function beforeSavePaymentInformationAndPlaceOrder(
        PaymentInformationManagementInterface $subject,
        $cartId,
        PaymentInterface $paymentMethod
    ): void {
        $this->check->assertAccepted((int)$cartId, $paymentMethod);
    }

    /**
     * Journal the consents ticked for the placed order's payment, for the customer
     *
     * @param PaymentInformationManagementInterface $subject
     * @param int|string $orderId
     * @param int|string $cartId
     * @param PaymentInterface $paymentMethod
     * @return int|string The placed order's id, unchanged
     */
    public function afterSavePaymentInformationAndPlaceOrder(
        PaymentInformationManagementInterface $subject,
        $orderId,
        $cartId,
        PaymentInterface $paymentMethod
    ) {
        $this->journal->record((int)$orderId, $paymentMethod, null);

        return $orderId;
    }
}
