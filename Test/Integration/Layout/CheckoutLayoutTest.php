<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Layout;

use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Container;
use Magento\Checkout\Block\Onepage;
use Magento\Framework\View\Layout;
use Magento\Framework\View\LayoutInterface;
use Magento\Framework\View\Model\Layout\Merge;
use Magento\Framework\View\Page\Layout\Reader as PageLayoutReader;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The storefront checkout page, built from its real layout and its real layout processors, offers the consents of
 * the checkout form in the place-order area of the payment step, which every payment method's block renders above
 * its Place Order button.
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class CheckoutLayoutTest extends TestCase
{
    /**
     * Path of the payment step's place-order area's children in the checkout page's layout
     */
    private const PLACE_ORDER_AREA = [
        'components', 'checkout', 'children', 'steps', 'children', 'billing-step', 'children', 'payment', 'children',
        'payments-list', 'children', 'before-place-order', 'children',
    ];

    /**
     * @return void
     */
    public function testThePaymentStepOffersTheCheckoutConsentsAbovePlaceOrder(): void
    {
        $consent = Consents::save('privacy_policy', 'I agree.', null, true, ['checkout'], 0, null, 'Privacy Policy');

        $node = self::below(self::checkoutJsLayout(), [...self::PLACE_ORDER_AREA, 'privacy-consents']);

        self::assertSame('Hryvinskyi_PrivacyConsentFrontend/js/view/checkout-consents', $node['component'] ?? null);
        $consents = [];
        foreach (self::below($node, ['config', 'consents']) as $one) {
            $consents[] = is_array($one)
                ? [$one['code'] ?? null, $one['versionId'] ?? null, $one['required'] ?? null]
                : $one;
        }
        self::assertSame([['privacy_policy', Consents::currentVersionId($consent), true]], $consents);
    }

    /**
     * The checkout page's JavaScript layout, as its block prints it after every layout processor ran
     *
     * @return array<mixed>
     */
    private static function checkoutJsLayout(): array
    {
        $layout = Container::create(LayoutInterface::class);
        $merge = $layout->getUpdate();
        if (!$layout instanceof Layout || !$merge instanceof Merge) {
            throw new \LogicException('The storefront layout is not the framework layout.');
        }
        $merge->addHandle(['default', 'checkout_index_index']);
        $merge->load();
        $declared = $merge->getPageLayout();
        Container::get(PageLayoutReader::class)->read(
            $layout->getReaderContext(),
            is_string($declared) && $declared !== '' ? $declared : 'checkout'
        );
        $layout->generateXml();
        $layout->generateElements();

        $block = $layout->getBlock('checkout.root');
        if (!$block instanceof Onepage) {
            throw new \LogicException('The checkout page has no checkout block.');
        }
        $jsLayout = json_decode($block->getJsLayout(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($jsLayout);

        return $jsLayout;
    }

    /**
     * The array a path of keys leads to below a node
     *
     * @param array<mixed> $node
     * @param list<string> $path
     * @return array<mixed>
     */
    private static function below(array $node, array $path): array
    {
        foreach ($path as $key) {
            $child = $node[$key] ?? null;
            self::assertIsArray($child, sprintf('The checkout layout has no "%s" below the path walked so far.', $key));
            $node = $child;
        }

        return $node;
    }
}
