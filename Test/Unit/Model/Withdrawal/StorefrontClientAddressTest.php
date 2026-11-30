<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Model\Withdrawal;

use Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal\StorefrontClientAddress;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The address a request came from is the visitor's only when the request is a storefront one: an unsubscribe made
 * by staff in the admin, by an integration through the API or by a scheduled job came from a staff member's, an
 * integration's or the server's address, which says nothing about the subscriber.
 */
class StorefrontClientAddressTest extends TestCase
{
    private const ADDRESS = '203.0.113.77';

    /**
     * @param string|null $area The area the request runs in; null when no area was set
     * @param string|false $remote What the server knows of the client, false when nothing
     * @param string|null $expected
     * @return void
     */
    #[DataProvider('requests')]
    public function testTheAddressIsGivenOnlyForAStorefrontRequest(
        ?string $area,
        string|false $remote,
        ?string $expected
    ): void {
        $state = $this->createMock(State::class);
        if ($area === null) {
            $state->method('getAreaCode')->willThrowException(new LocalizedException(__('Area code is not set')));
        } else {
            $state->method('getAreaCode')->willReturn($area);
        }
        $address = $this->createMock(RemoteAddress::class);
        $address->method('getRemoteAddress')->willReturn($remote);

        self::assertSame($expected, (new StorefrontClientAddress($state, $address))->ofStorefrontVisitor());
    }

    /**
     * @return array<string, array{string|null, string|false, string|null}>
     */
    public static function requests(): array
    {
        return [
            'the storefront' => ['frontend', self::ADDRESS, self::ADDRESS],
            'the storefront, address unknown' => ['frontend', false, null],
            'the admin' => ['adminhtml', self::ADDRESS, null],
            'the REST API' => ['webapi_rest', self::ADDRESS, null],
            'a scheduled job' => ['crontab', self::ADDRESS, null],
            'no area set' => [null, self::ADDRESS, null],
        ];
    }
}
