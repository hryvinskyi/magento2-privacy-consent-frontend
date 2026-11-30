<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Checkout;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentConfigInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Exception\MissingConsentException;
use Hryvinskyi\PrivacyConsentApi\Api\RequiredConsentCheckInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\PaymentInterface;

/**
 * The server-side rule of the checkout form: an order placed through the payment-information services the storefront
 * checkout uses (for a customer and for a guest) is placed only with every required consent the checkout shows in
 * its cart's store view ticked for the payment it is placed with
 *
 * Other ways of placing an order (the cart management services' place-order routes, GraphQL) are not checked here.
 * A store view with consents switched off checks nothing.
 */
class CheckoutConsentCheck
{
    public const FORM_CODE = 'checkout';

    /**
     * @param CartRepositoryInterface $carts
     * @param ConsentConfigInterface $config
     * @param RequiredConsentCheckInterface $check
     * @param PostedCheckoutConsents $posted
     */
    public function __construct(
        private readonly CartRepositoryInterface $carts,
        private readonly ConsentConfigInterface $config,
        private readonly RequiredConsentCheckInterface $check,
        private readonly PostedCheckoutConsents $posted
    ) {
    }

    /**
     * Refuse an order whose payment lacks a required consent of the checkout
     *
     * @param int $quoteId The cart the order is placed from
     * @param PaymentInterface $payment The payment the order is placed with
     * @return void
     * @throws MissingConsentException Naming every required consent that was not ticked
     * @throws NoSuchEntityException When the cart cannot be checked out
     */
    public function assertAccepted(int $quoteId, PaymentInterface $payment): void
    {
        $storeId = (int)$this->carts->getActive($quoteId)->getStoreId();
        if (!$this->config->isEnabled($storeId)) {
            return;
        }

        $this->check->assertAccepted(self::FORM_CODE, $storeId, $this->posted->codes($payment));
    }
}
