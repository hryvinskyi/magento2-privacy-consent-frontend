<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture;

use Hryvinskyi\PrivacyConsentApi\Api\PostedConsentFactoryInterface;
use Magento\Framework\Api\ExtensionAttributesFactory;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\DataObject;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\PaymentExtensionInterface;
use Magento\Quote\Api\Data\PaymentInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;

/**
 * Carts, payments and orders of the checkout tests
 */
class Checkout
{
    /**
     * The payment the storefront posts: the check / money order method, with the given consents ticked
     *
     * @param array<string, int|null>|null $ticked Version id the page showed, by consent code; null posts no consent
     *                                             list at all
     * @return PaymentInterface
     */
    public static function payment(?array $ticked): PaymentInterface
    {
        $payment = Container::create(PaymentInterface::class);
        $payment->setMethod('checkmo');
        if ($ticked === null) {
            return $payment;
        }
        $posted = [];
        foreach ($ticked as $code => $versionId) {
            $posted[] = Container::get(PostedConsentFactoryInterface::class)->create($code, $versionId);
        }
        $extension = Container::get(ExtensionAttributesFactory::class)->create(PaymentInterface::class);
        if (!$extension instanceof PaymentExtensionInterface) {
            throw new \LogicException('The payment has no extension attributes of its own.');
        }
        $extension->setPrivacyConsents($posted);
        $payment->setExtensionAttributes($extension);

        return $payment;
    }

    /**
     * The orders placed from a cart
     *
     * @param int $quoteId
     * @return list<OrderInterface>
     */
    public static function ordersOf(int $quoteId): array
    {
        $criteria = Container::create(SearchCriteriaBuilder::class)->addFilter('quote_id', $quoteId)->create();

        return array_values(Container::get(OrderRepositoryInterface::class)->getList($criteria)->getItems());
    }

    /**
     * The one order placed from a cart
     *
     * @param int $quoteId
     * @return OrderInterface
     */
    public static function onlyOrderOf(int $quoteId): OrderInterface
    {
        $orders = self::ordersOf($quoteId);
        if (count($orders) !== 1) {
            throw new \LogicException(sprintf('The cart has %d orders, not one.', count($orders)));
        }

        return $orders[0];
    }

    /**
     * Whether a cart can still be checked out
     *
     * @param int $quoteId
     * @return bool
     */
    public static function isActive(int $quoteId): bool
    {
        return (bool)Container::get(CartRepositoryInterface::class)->get($quoteId)->getIsActive();
    }

    /**
     * A value of a data fixture's entity
     *
     * @param string $name Name the fixture is stored as
     * @param string $key
     * @return string
     */
    public static function fixtureValue(string $name, string $key): string
    {
        $entity = DataFixtureStorageManager::getStorage()->get($name);
        $value = $entity instanceof DataObject ? $entity->getData($key) : null;
        if (!is_scalar($value) || (string)$value === '') {
            throw new \LogicException(sprintf('The fixture "%s" has no %s.', $name, $key));
        }

        return (string)$value;
    }
}
