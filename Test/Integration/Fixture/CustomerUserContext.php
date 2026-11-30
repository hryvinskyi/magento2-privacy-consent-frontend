<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\ObjectManager\ConfigInterface as ObjectManagerConfig;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;

/**
 * The caller of a REST call made by a signed-in customer, as the customer's token makes the REST area see it
 */
class CustomerUserContext implements UserContextInterface
{
    /**
     * @param int $customerId
     */
    public function __construct(private readonly int $customerId)
    {
    }

    /**
     * Make the customer the caller of the REST area's services for the rest of the test
     *
     * @param int $customerId
     * @return void
     */
    public static function signIn(int $customerId): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $config = $objectManager->get(ObjectManagerConfig::class);
        if (!$objectManager instanceof TestObjectManager || !$config instanceof ObjectManagerConfig) {
            throw new \LogicException('The test application has no test object manager.');
        }
        $objectManager->addSharedInstance(
            new self($customerId),
            $config->getPreference(UserContextInterface::class)
        );
    }

    /**
     * @inheritDoc
     */
    public function getUserId()
    {
        return $this->customerId;
    }

    /**
     * @inheritDoc
     */
    public function getUserType()
    {
        return UserContextInterface::USER_TYPE_CUSTOMER;
    }
}
