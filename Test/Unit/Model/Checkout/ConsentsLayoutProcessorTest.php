<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Model\Checkout;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentVersionInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ShownConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ShownConsentsInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Checkout\ConsentsLayoutProcessor;
use Hryvinskyi\PrivacyConsentFrontend\Model\Text\CheckboxText;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ConsentConfigFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\RefusedTicksFake;
use Hryvinskyi\PrivacyConsentFrontend\ViewModel\ConsentCheckboxes;
use Magento\Framework\Escaper;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Framework\Translate\InlineInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Framework\ZendEscaper;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The checkout page's consents component is configured with the consents of the checkout form of the store view:
 * for each, its code, the version the page shows, whether it is required, its checkbox text as safe HTML and the
 * message that asks for it. A checkout without consents has no component.
 */
class ConsentsLayoutProcessorTest extends TestCase
{
    private const STORE_ID = 3;
    private const COMPONENT = 'Hryvinskyi_PrivacyConsentFrontend/js/view/checkout-consents';
    private const AREA_PATH = [
        'components', 'checkout', 'children', 'steps', 'children', 'billing-step', 'children', 'payment', 'children',
        'payments-list', 'children', 'before-place-order', 'children',
    ];

    /**
     * @return void
     */
    public function testEachCheckoutConsentIsConfiguredWithItsShownVersionLabelAndMessage(): void
    {
        $processor = $this->processor([
            $this->shown('privacy', 'Privacy Policy', true, 12, 'I agree to the {{link}}<b>policy</b>{{/link}}.'),
            $this->shown('marketing', 'Offers', false, 15, 'Send me <i>offers</i> & news.'),
        ]);

        $node = self::consentsNode($processor->process(self::jsLayout()));

        self::assertSame(
            [
                'component' => self::COMPONENT,
                'config' => [
                    'consents' => [
                        [
                            'code' => 'privacy',
                            'versionId' => 12,
                            'required' => true,
                            'label' => 'I agree to the <a href="https://shop.test/privacy-policy" target="_blank"'
                                . ' rel="noopener">&lt;b&gt;policy&lt;/b&gt;</a>.',
                            'message' => 'Please accept: Privacy Policy.',
                        ],
                        [
                            'code' => 'marketing',
                            'versionId' => 15,
                            'required' => false,
                            'label' => 'Send me &lt;i&gt;offers&lt;/i&gt; &amp; news.',
                            'message' => 'Please accept: Offers.',
                        ],
                    ],
                ],
            ],
            $node
        );
    }

    /**
     * @return void
     */
    public function testACheckoutWithoutConsentsHasNoConsentsComponent(): void
    {
        $children = self::beforePlaceOrder($this->processor([])->process(self::jsLayout()));

        self::assertSame(['another-component'], array_keys($children));
    }

    /**
     * @return void
     */
    public function testALayoutWhoseCheckoutHasNoConsentsComponentIsLeftAsItIs(): void
    {
        $jsLayout = self::jsLayout(false);

        $processor = $this->processor([$this->shown('privacy', 'Privacy Policy', true, 12, 'I agree.')]);

        self::assertSame($jsLayout, $processor->process($jsLayout));
    }

    /**
     * The checkout page's layout as the storefront declares it, reduced to the place-order area
     *
     * @param bool $withConsentsComponent Whether the layout declares the consents component
     * @return array<string, mixed>
     */
    private static function jsLayout(bool $withConsentsComponent = true): array
    {
        $area = ['another-component' => ['component' => 'uiComponent']];
        if ($withConsentsComponent) {
            $area['privacy-consents'] = ['component' => self::COMPONENT];
        }

        return ['components' => ['checkout' => ['children' => ['steps' => ['children' => ['billing-step' => [
            'children' => ['payment' => ['children' => ['payments-list' => ['children' => ['before-place-order' => [
                'children' => $area,
            ]]]]]],
        ]]]]]]];
    }

    /**
     * @param array<mixed> $jsLayout
     * @return array<mixed>
     */
    private static function beforePlaceOrder(array $jsLayout): array
    {
        $node = $jsLayout;
        foreach (self::AREA_PATH as $key) {
            $child = $node[$key] ?? null;
            self::assertIsArray($child, sprintf('The layout has no "%s" on the way to the place-order area.', $key));
            $node = $child;
        }

        return $node;
    }

    /**
     * @param array<mixed> $jsLayout
     * @return array<mixed>
     */
    private static function consentsNode(array $jsLayout): array
    {
        $node = self::beforePlaceOrder($jsLayout)['privacy-consents'] ?? null;
        self::assertIsArray($node);

        return $node;
    }

    /**
     * The processor in store view 3, whose checkout form shows the given consents
     *
     * @param list<ShownConsentInterface> $shown
     * @return ConsentsLayoutProcessor
     */
    private function processor(array $shown): ConsentsLayoutProcessor
    {
        $shownConsents = $this->createMock(ShownConsentsInterface::class);
        $shownConsents->method('forForm')->willReturnCallback(
            static fn (string $formCode, int $storeId): array => $formCode === 'checkout'
                && $storeId === self::STORE_ID ? $shown : []
        );
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn((string)self::STORE_ID);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $url = $this->createMock(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(
            static fn (?string $route = null, array $params = []): string => 'https://shop.test/'
                . (is_string($params['_direct'] ?? null) ? $params['_direct'] : 'wrong')
        );

        return new ConsentsLayoutProcessor(new ConsentCheckboxes(
            $shownConsents,
            $storeManager,
            new ConsentConfigFake([self::STORE_ID]),
            new CheckboxText($this->escaper(), $url),
            $this->createMock(LayoutInterface::class),
            new RefusedTicksFake()
        ));
    }

    /**
     * A consent the checkout shows, at its current version
     *
     * @param string $code
     * @param string $title
     * @param bool $required
     * @param int $versionId
     * @param string $text
     * @return ShownConsentInterface
     */
    private function shown(
        string $code,
        string $title,
        bool $required,
        int $versionId,
        string $text
    ): ShownConsentInterface {
        $consent = $this->createMock(ConsentInterface::class);
        $consent->method('getCode')->willReturn($code);
        $consent->method('getTitle')->willReturn($title);
        $consent->method('isRequired')->willReturn($required);
        $version = $this->createMock(ConsentVersionInterface::class);
        $version->method('getId')->willReturn($versionId);
        $version->method('getText')->willReturn($text);
        $version->method('getCmsPageIdentifier')->willReturn('privacy-policy');
        $version->method('isRequired')->willReturn($required);
        $shown = $this->createMock(ShownConsentInterface::class);
        $shown->method('getConsent')->willReturn($consent);
        $shown->method('getVersion')->willReturn($version);

        return $shown;
    }

    /**
     * Magento's escaper, without inline translation
     *
     * @return Escaper
     */
    private function escaper(): Escaper
    {
        $translateInline = $this->createMock(InlineInterface::class);
        $translateInline->method('isAllowed')->willReturn(false);
        $objectManager = new ObjectManager($this);
        $escaper = $objectManager->getObject(Escaper::class);
        self::assertInstanceOf(Escaper::class, $escaper);
        $objectManager->setBackwardCompatibleProperty($escaper, 'escaper', new ZendEscaper());
        $objectManager->setBackwardCompatibleProperty($escaper, 'translateInline', $translateInline);

        return $escaper;
    }
}
