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
use Magento\Checkout\Api\GuestPaymentInformationManagementInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\Data\PaymentInterface;
use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;

/**
 * The checkout consents of a guest's order: refused before the order is placed while a required consent is not
 * ticked for its payment, journaled for the guest's e-mail once it is placed
 *
 * This is the service the storefront's place-order call reaches for a guest; it does not go through the signed-in
 * customer's service, so each order passes one of the two. The rule stops at them: an order placed through any other
 * service than these two is neither checked nor journaled.
 */
class GuestCheckoutConsents
{
    /**
     * @param MaskedQuoteIdToQuoteIdInterface $maskedQuoteIds
     * @param CheckoutConsentCheck $check
     * @param CheckoutConsentJournal $journal
     */
    public function __construct(
        private readonly MaskedQuoteIdToQuoteIdInterface $maskedQuoteIds,
        private readonly CheckoutConsentCheck $check,
        private readonly CheckoutConsentJournal $journal
    ) {
    }

    /**
     * Refuse the order while a required checkout consent is not ticked for its payment
     *
     * @param GuestPaymentInformationManagementInterface $subject
     * @param string $cartId The cart's masked id
     * @param string $email
     * @param PaymentInterface $paymentMethod
     * @return void
     * @throws MissingConsentException
     * @throws NoSuchEntityException
     */
    public function beforeSavePaymentInformationAndPlaceOrder(
        GuestPaymentInformationManagementInterface $subject,
        $cartId,
        $email,
        PaymentInterface $paymentMethod
    ): void {
        $this->check->assertAccepted($this->maskedQuoteIds->execute((string)$cartId), $paymentMethod);
    }

    /**
     * Journal the consents ticked for the placed order's payment, for the guest's e-mail
     *
     * @param GuestPaymentInformationManagementInterface $subject
     * @param int|string $orderId
     * @param string $cartId
     * @param string $email
     * @param PaymentInterface $paymentMethod
     * @return int|string The placed order's id, unchanged
     */
    public function afterSavePaymentInformationAndPlaceOrder(
        GuestPaymentInformationManagementInterface $subject,
        $orderId,
        $cartId,
        $email,
        PaymentInterface $paymentMethod
    ) {
        $this->journal->record((int)$orderId, $paymentMethod, (string)$email);

        return $orderId;
    }
}
