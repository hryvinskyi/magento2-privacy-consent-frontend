<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\WithdrawalActionInterface;
use Magento\Framework\Phrase;
use Magento\Newsletter\Model\SubscriptionManagerInterface;

/**
 * Unsubscribes the customer who withdrew a consent from the newsletter of the store view they withdrew it in
 */
class NewsletterUnsubscribe implements WithdrawalActionInterface
{
    public const CODE = 'newsletter_unsubscribe';

    /**
     * @param SubscriptionManagerInterface $subscriptions
     */
    public function __construct(private readonly SubscriptionManagerInterface $subscriptions)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): Phrase
    {
        return __('Unsubscribe from the newsletter');
    }

    /**
     * @inheritDoc
     */
    public function execute(int $customerId, int $storeId, ConsentInterface $consent): void
    {
        $this->subscriptions->unsubscribeCustomer($customerId, $storeId);
    }
}
