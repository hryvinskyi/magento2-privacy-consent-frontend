<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Model\Checkout;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Checkout\CheckoutConsentJournal;
use Hryvinskyi\PrivacyConsentFrontend\Model\Checkout\PostedCheckoutConsents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ConsentConfigFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ConsentSubjectFactoryFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\PostedConsentFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\RecorderFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\SubmissionFactoryFake;
use Magento\Quote\Api\Data\PaymentExtension;
use Magento\Quote\Api\Data\PaymentInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use PHPUnit\Framework\TestCase;

/**
 * The consents ticked for a placed order are journaled in the order's store view, with the store's visitor address,
 * while consents are switched on there, and a failure to journal them is logged without personal data and never
 * fails the order, which is placed by then.
 */
class CheckoutConsentJournalTest extends TestCase
{
    private const SWITCHED_ON_ORDER_ID = 31;
    private const SWITCHED_OFF_ORDER_ID = 32;
    private const SWITCHED_ON_STORE_ID = 3;
    private const SWITCHED_OFF_STORE_ID = 4;
    private const EMAIL = 'jane@example.com';
    private const CLIENT_ADDRESS = '203.0.113.77';

    /**
     * @return void
     */
    public function testAnOrderIsJournaledOnlyInAStoreViewWithConsentsSwitchedOn(): void
    {
        $recorder = new RecorderFake();
        $journal = $this->journal($recorder, new LoggerFake());

        $journal->record(self::SWITCHED_OFF_ORDER_ID, $this->payment(), null);
        $journal->record(self::SWITCHED_ON_ORDER_ID, $this->payment(), null);

        self::assertSame(
            [[self::SWITCHED_ON_STORE_ID, self::CLIENT_ADDRESS]],
            array_map(
                static fn ($submission): array => [$submission->getStoreId(), $submission->getClientAddress()],
                $recorder->submissions
            )
        );
    }

    /**
     * @return void
     */
    public function testAJournalFailureIsLoggedWithoutPersonalDataAndNeverReachesTheOrder(): void
    {
        $logger = new LoggerFake();
        $failure = new \RuntimeException(
            sprintf('Cannot write the row of %s from %s.', self::EMAIL, self::CLIENT_ADDRESS),
            7
        );

        $this->journal(new RecorderFake($failure), $logger)->record(self::SWITCHED_ON_ORDER_ID, $this->payment(), null);

        self::assertCount(1, $logger->entries);
        self::assertSame(
            ['form' => 'checkout', 'exception' => \RuntimeException::class, 'code' => 7],
            $logger->entries[0]['context']
        );
        $logged = json_encode($logger->entries, JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString(self::EMAIL, $logged);
        self::assertStringNotContainsString(self::CLIENT_ADDRESS, $logged);
    }

    /**
     * The journal over two orders of a customer, one per store view; consents are switched on in the first only
     *
     * @param RecorderFake $recorder
     * @param LoggerFake $logger
     * @return CheckoutConsentJournal
     */
    private function journal(RecorderFake $recorder, LoggerFake $logger): CheckoutConsentJournal
    {
        $orders = $this->createMock(OrderRepositoryInterface::class);
        $orders->method('get')->willReturnCallback(fn (int $orderId): OrderInterface => $this->order(
            $orderId === self::SWITCHED_ON_ORDER_ID ? self::SWITCHED_ON_STORE_ID : self::SWITCHED_OFF_STORE_ID
        ));
        $clientAddress = $this->createMock(ClientAddressInterface::class);
        $clientAddress->method('current')->willReturn(self::CLIENT_ADDRESS);

        return new CheckoutConsentJournal(
            $orders,
            new ConsentConfigFake([self::SWITCHED_ON_STORE_ID]),
            new PostedCheckoutConsents(),
            new ConsentSubjectFactoryFake(),
            new SubmissionFactoryFake(),
            $recorder,
            $clientAddress,
            $logger
        );
    }

    /**
     * @param int $storeId
     * @return OrderInterface
     */
    private function order(int $storeId): OrderInterface
    {
        $order = $this->createMock(OrderInterface::class);
        $order->method('getStoreId')->willReturn($storeId);
        $order->method('getIncrementId')->willReturn('000000042');
        $order->method('getCustomerId')->willReturn(5);
        $order->method('getCustomerEmail')->willReturn(self::EMAIL);

        return $order;
    }

    /**
     * A payment that carries one ticked consent
     *
     * @return PaymentInterface
     */
    private function payment(): PaymentInterface
    {
        $extension = new PaymentExtension();
        $extension->setPrivacyConsents([new PostedConsentFake('privacy', 8)]);
        $payment = $this->createMock(PaymentInterface::class);
        $payment->method('getExtensionAttributes')->willReturn($extension);

        return $payment;
    }
}
