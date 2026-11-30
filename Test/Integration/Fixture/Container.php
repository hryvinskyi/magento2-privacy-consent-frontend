<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture;

use Magento\TestFramework\Helper\Bootstrap;

/**
 * The test application's object manager, typed as the class or interface asked for
 */
class Container
{
    /**
     * Get the shared instance of a type
     *
     * @template T of object
     * @param class-string<T> $type Class or interface name
     * @return T
     */
    public static function get(string $type): object
    {
        return self::typed(Bootstrap::getObjectManager()->get($type), $type);
    }

    /**
     * Build a new instance of a type, with some constructor arguments given by name
     *
     * @template T of object
     * @param class-string<T> $type Class or interface name
     * @param array<string, mixed> $arguments Constructor arguments by parameter name
     * @return T
     */
    public static function create(string $type, array $arguments = []): object
    {
        return self::typed(Bootstrap::getObjectManager()->create($type, $arguments), $type);
    }

    /**
     * @template T of object
     * @param mixed $service
     * @param class-string<T> $type
     * @return T
     */
    private static function typed(mixed $service, string $type): object
    {
        if (!$service instanceof $type) {
            throw new \LogicException(sprintf('The container gave an object that is not a %s.', $type));
        }

        return $service;
    }
}
