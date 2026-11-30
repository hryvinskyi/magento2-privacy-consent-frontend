<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Checkout;

use Hryvinskyi\PrivacyConsentApi\Api\Data\PostedConsentInterface;
use Magento\Quote\Api\Data\PaymentInterface;

/**
 * The consent boxes ticked for the payment an order is placed with
 *
 * They travel in the payment's "privacy_consents" extension attribute, one entry per ticked box: the consent's code
 * and the id of the version the checkout showed. A payment that carries no such list ticked nothing.
 */
class PostedCheckoutConsents
{
    /**
     * Get the ticked boxes, each once per code
     *
     * @param PaymentInterface $payment
     * @return list<PostedConsentInterface>
     */
    public function boxes(PaymentInterface $payment): array
    {
        $boxes = [];
        foreach ($payment->getExtensionAttributes()?->getPrivacyConsents() ?? [] as $box) {
            $code = $box->getCode();
            if ($code !== '' && !isset($boxes[$code])) {
                $boxes[$code] = $box;
            }
        }

        return array_values($boxes);
    }

    /**
     * Get the codes of the ticked boxes
     *
     * @param PaymentInterface $payment
     * @return list<string>
     */
    public function codes(PaymentInterface $payment): array
    {
        return array_map(static fn (PostedConsentInterface $box): string => $box->getCode(), $this->boxes($payment));
    }
}
