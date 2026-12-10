<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Checkout;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentConfigInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentRecorderInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentSubjectFactoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentSubmissionFactoryInterface;
use Magento\Quote\Api\Data\PaymentInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Journals the consents ticked for a placed order: for the order's customer, or for the guest's e-mail, in the
 * order's store view, naming the order by its increment id
 *
 * It runs after the order exists, so it never fails it: a failure to journal is logged with the exception's class
 * and code only, never an e-mail or an address. A store view with consents switched off journals nothing.
 */
class CheckoutConsentJournal
{
    /**
     * @param OrderRepositoryInterface $orders
     * @param ConsentConfigInterface $config
     * @param PostedCheckoutConsents $posted
     * @param ConsentSubjectFactoryInterface $subjects
     * @param ConsentSubmissionFactoryInterface $submissions
     * @param ConsentRecorderInterface $recorder
     * @param ClientAddressInterface $clientAddress The store's visitor address of the request that placed the order
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly ConsentConfigInterface $config,
        private readonly PostedCheckoutConsents $posted,
        private readonly ConsentSubjectFactoryInterface $subjects,
        private readonly ConsentSubmissionFactoryInterface $submissions,
        private readonly ConsentRecorderInterface $recorder,
        private readonly ClientAddressInterface $clientAddress,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Journal the consents ticked for the payment a placed order was placed with
     *
     * @param int $orderId The placed order
     * @param PaymentInterface $payment The payment the order was placed with
     * @param string|null $guestEmail The guest's e-mail; null for a customer's order
     * @return void
     */
    public function record(int $orderId, PaymentInterface $payment, ?string $guestEmail): void
    {
        try {
            $boxes = $this->posted->boxes($payment);
            if ($boxes === []) {
                return;
            }
            $order = $this->orders->get($orderId);
            $storeId = (int)$order->getStoreId();
            if (!$this->config->isEnabled($storeId)) {
                return;
            }
            $address = $this->clientAddress->current();
            $this->recorder->recordGiven($this->submissions->create(
                CheckoutConsentCheck::FORM_CODE,
                $storeId,
                $guestEmail === null
                    ? $this->subjects->forCustomer((int)$order->getCustomerId(), (string)$order->getCustomerEmail())
                    : $this->subjects->forGuest($guestEmail),
                $boxes,
                $order->getIncrementId(),
                $address !== '' ? $address : null
            ));
        } catch (\Throwable $failure) {
            $this->logger->error(
                'The consents ticked for a placed order could not be journaled.',
                [
                    'form' => CheckoutConsentCheck::FORM_CODE,
                    'exception' => get_class($failure),
                    'code' => $failure->getCode(),
                ]
            );
        }
    }
}
