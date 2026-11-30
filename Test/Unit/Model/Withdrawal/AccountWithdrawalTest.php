<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Model\Withdrawal;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentRepositoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentWithdrawalInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal\AccountWithdrawal;
use Magento\Customer\Model\Session;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A withdrawal on the consents page is made for the signed-in customer in the store view the page was listed for
 * (not the store view their account was created in), with the client's address, or none when the request carries
 * none, and answers with the sentence that names the consent.
 */
class AccountWithdrawalTest extends TestCase
{
    private const CUSTOMER_ID = 41;
    private const STORE_ID = 3;

    /**
     * @param string|false $remoteAddress What the request reports as the client's address
     * @param string|null $passedOn
     * @return void
     * @dataProvider clientAddresses
     */
    public function testTheCustomerWithdrawsInTheCurrentStoreViewFromTheirAddress(
        string|false $remoteAddress,
        ?string $passedOn
    ): void {
        $service = $this->createMock(ConsentWithdrawalInterface::class);
        $service->expects(self::once())->method('withdraw')
            ->with(self::CUSTOMER_ID, 'marketing', self::STORE_ID, $passedOn);

        $sentence = $this->withdrawal($service, $remoteAddress)->withdraw('marketing');

        self::assertSame('You withdrew your consent to "Marketing mails".', (string)$sentence);
    }

    /**
     * @return array<string, array{string|false, string|null}>
     */
    public static function clientAddresses(): array
    {
        return [
            'an address' => ['203.0.113.77', '203.0.113.77'],
            'no address' => [false, null],
        ];
    }

    /**
     * @return void
     */
    public function testARefusalReachesTheCallerAndNoSentenceIsMade(): void
    {
        $service = $this->createMock(ConsentWithdrawalInterface::class);
        $service->method('withdraw')->willThrowException(new LocalizedException(__('Refused.')));

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Refused.');

        $this->withdrawal($service, '203.0.113.77')->withdraw('marketing');
    }

    /**
     * The use case for the customer, in store view 3, over a consent "marketing" titled "Marketing mails"
     *
     * @param ConsentWithdrawalInterface $service
     * @param string|false $remoteAddress
     * @return AccountWithdrawal
     */
    private function withdrawal(ConsentWithdrawalInterface $service, string|false $remoteAddress): AccountWithdrawal
    {
        $consent = $this->createMock(ConsentInterface::class);
        $consent->method('getTitle')->willReturn('Marketing mails');
        $consents = $this->createMock(ConsentRepositoryInterface::class);
        $consents->method('getByCode')->willReturnCallback(
            fn (string $code): ConsentInterface => $code === 'marketing'
                ? $consent
                : throw new \LogicException('Only the consent "marketing" is read.')
        );
        $session = $this->createMock(Session::class);
        $session->method('getCustomerId')->willReturn(self::CUSTOMER_ID);
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn((string)self::STORE_ID);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $address = $this->createMock(RemoteAddress::class);
        $address->method('getRemoteAddress')->willReturn($remoteAddress);

        return new AccountWithdrawal($service, $consents, $session, $storeManager, $address);
    }
}
