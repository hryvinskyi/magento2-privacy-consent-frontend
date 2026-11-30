<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture;

use Magento\Newsletter\Model\Subscriber;
use Magento\Newsletter\Model\SubscriberFactory;
use Magento\Newsletter\Model\SubscriptionManagerInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Newsletter subscriptions of the default store view: made without a request, and read back
 */
class Subscribers
{
    /**
     * Subscribe an e-mail address of no customer
     *
     * @param string $email
     * @return Subscriber
     */
    public static function subscribeAddress(string $email): Subscriber
    {
        return Container::get(SubscriptionManagerInterface::class)->subscribe($email, Consents::defaultStoreId());
    }

    /**
     * Subscribe a customer
     *
     * @param int $customerId
     * @return Subscriber
     */
    public static function subscribeCustomer(int $customerId): Subscriber
    {
        return Container::get(SubscriptionManagerInterface::class)
            ->subscribeCustomer($customerId, Consents::defaultStoreId());
    }

    /**
     * Get the subscription status of an e-mail address, null when it has no subscription
     *
     * @param string $email
     * @return int|null
     */
    public static function statusOfAddress(string $email): ?int
    {
        $subscriber = Container::get(SubscriberFactory::class)->create()
            ->loadBySubscriberEmail($email, self::websiteId());

        return $subscriber->getId() ? (int)$subscriber->getStatus() : null;
    }

    /**
     * Get the subscription status of a customer, null when they have no subscription
     *
     * @param int $customerId
     * @return int|null
     */
    public static function statusOfCustomer(int $customerId): ?int
    {
        $subscriber = Container::get(SubscriberFactory::class)->create()
            ->loadByCustomer($customerId, self::websiteId());

        return $subscriber->getId() ? (int)$subscriber->getStatus() : null;
    }

    /**
     * @return int
     */
    private static function websiteId(): int
    {
        return (int)Container::get(StoreManagerInterface::class)->getStore('default')->getWebsiteId();
    }
}
