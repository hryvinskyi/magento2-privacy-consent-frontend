<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Model\Checkout;

use Hryvinskyi\PrivacyConsentApi\Api\Exception\MissingConsentException;
use Hryvinskyi\PrivacyConsentFrontend\Model\Checkout\CheckoutConsentCheck;
use Hryvinskyi\PrivacyConsentFrontend\Model\Checkout\PostedCheckoutConsents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ConsentConfigFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\PostedConsentFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\RequiredConsentCheckFake;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\Data\PaymentExtension;
use Magento\Quote\Api\Data\PaymentInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An order is refused when the payment it is placed with does not carry every required consent of the checkout form
 * of its cart's store view; a store view with consents switched off checks nothing.
 */
class CheckoutConsentCheckTest extends TestCase
{
    private const QUOTE_ID = 17;
    private const STORE_ID = 3;

    /**
     * @param PaymentExtension|null $extension What the payment carries besides its method
     * @return void
     */
    #[DataProvider('paymentsWithoutTheRequiredConsent')]
    public function testAnOrderWithoutTheRequiredConsentOfItsCartsStoreViewIsRefused(
        ?PaymentExtension $extension
    ): void {
        $this->expectException(MissingConsentException::class);
        $this->expectExceptionMessage('Please accept: Privacy Policy.');

        $this->check([self::STORE_ID])->assertAccepted(self::QUOTE_ID, $this->payment($extension));
    }

    /**
     * @return array<string, array{PaymentExtension|null}>
     */
    public static function paymentsWithoutTheRequiredConsent(): array
    {
        return [
            'another consent ticked' => [self::extension([new PostedConsentFake('marketing', 5)])],
            'no consent list' => [self::extension(null)],
            'nothing besides the method' => [null],
        ];
    }

    /**
     * @return void
     */
    public function testAnOrderWithTheRequiredConsentIsLetThrough(): void
    {
        $this->check([self::STORE_ID])->assertAccepted(
            self::QUOTE_ID,
            $this->payment(self::extension([
                new PostedConsentFake('marketing', 5),
                new PostedConsentFake('privacy', 8),
            ]))
        );

        $this->addToAssertionCount(1);
    }

    /**
     * @return void
     */
    public function testAStoreViewWithConsentsSwitchedOffChecksNothing(): void
    {
        $this->check([])->assertAccepted(self::QUOTE_ID, $this->payment(null));

        $this->addToAssertionCount(1);
    }

    /**
     * The check for a cart of store view 3, whose checkout form requires the consent "privacy"
     *
     * @param list<int> $enabledStoreIds Store views with consents switched on
     * @return CheckoutConsentCheck
     */
    private function check(array $enabledStoreIds): CheckoutConsentCheck
    {
        $cart = $this->createMock(CartInterface::class);
        $cart->method('getStoreId')->willReturn(self::STORE_ID);
        $carts = $this->createMock(CartRepositoryInterface::class);
        $carts->method('getActive')->willReturnCallback(
            static fn (int $quoteId): CartInterface => $quoteId === self::QUOTE_ID
                ? $cart
                : throw new \LogicException('Another cart was read.')
        );

        return new CheckoutConsentCheck(
            $carts,
            new ConsentConfigFake($enabledStoreIds),
            new RequiredConsentCheckFake('checkout', self::STORE_ID, 'privacy', 'Privacy Policy'),
            new PostedCheckoutConsents()
        );
    }

    /**
     * @param PaymentExtension|null $extension
     * @return PaymentInterface
     */
    private function payment(?PaymentExtension $extension): PaymentInterface
    {
        $payment = $this->createMock(PaymentInterface::class);
        $payment->method('getExtensionAttributes')->willReturn($extension);

        return $payment;
    }

    /**
     * @param list<PostedConsentFake>|null $consents Null leaves the consent list unset
     * @return PaymentExtension
     */
    private static function extension(?array $consents): PaymentExtension
    {
        $extension = new PaymentExtension();
        if ($consents !== null) {
            $extension->setPrivacyConsents($consents);
        }

        return $extension;
    }
}
