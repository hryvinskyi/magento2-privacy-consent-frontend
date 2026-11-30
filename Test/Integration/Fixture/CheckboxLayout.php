<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture;

use Hryvinskyi\PrivacyConsentFrontend\Block\ConsentCheckboxes;
use Hryvinskyi\PrivacyConsentFrontend\ViewModel\ConsentCheckboxes as ConsentCheckboxesViewModel;
use Magento\Framework\ObjectManager\ConfigInterface as ObjectManagerConfig;
use Magento\Framework\View\Layout;
use Magento\Framework\View\LayoutInterface;
use Magento\Framework\View\Model\Layout\Merge;
use Magento\Framework\View\Page\Layout\Reader as PageLayoutReader;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;

/**
 * Storefront layouts holding one consent checkbox block, built as the page builder builds a page's layout
 *
 * The built layout becomes the request's layout, so the checkbox view model, which asks the request's layout
 * whether the page can be cached, asks this one.
 */
class CheckboxLayout
{
    public const BLOCK_NAME = 'privacy.consent.checkboxes.test';

    /**
     * Build a layout from the real updates of the given handles, plus the checkbox block for a form
     *
     * @param list<string> $handles Layout handles of the page, empty for a layout holding the block alone
     * @param string $formCode
     * @param string|null $container Container the block goes into; null puts it at the layout's root
     * @param string|null $formId Id of the form the boxes join
     * @return Layout
     */
    public static function build(
        array $handles,
        string $formCode,
        ?string $container = null,
        ?string $formId = null
    ): Layout {
        $objectManager = self::objectManager();
        $layout = $objectManager->create(LayoutInterface::class);
        if (!$layout instanceof Layout) {
            throw new \LogicException('The storefront layout is not the framework layout.');
        }
        // Shared under the class the container resolves the layout contract to, which is what the view model's
        // constructor asks for
        $config = $objectManager->get(ObjectManagerConfig::class);
        if (!$config instanceof ObjectManagerConfig) {
            throw new \LogicException('The test application has no object manager configuration.');
        }
        $objectManager->addSharedInstance($layout, $config->getPreference(LayoutInterface::class));
        $objectManager->removeSharedInstance(ConsentCheckboxesViewModel::class);

        $block = self::blockXml($formCode, $formId);
        $update = $container === null
            ? $block
            : sprintf('<referenceContainer name="%s">%s</referenceContainer>', $container, $block);
        // A handle no layout file declares: it keeps the cached merge and structure of the page's own handles free
        // of the block this layout adds.
        $layout->getUpdate()->addHandle(array_merge($handles, ['privacy_consent_test_' . hash('sha256', $update)]));
        $layout->getUpdate()->load();
        $layout->getUpdate()->addUpdate($update);

        $pageLayout = $objectManager->get(PageLayoutReader::class);
        $merge = $layout->getUpdate();
        $context = $layout->getReaderContext();
        if (!$pageLayout instanceof PageLayoutReader || !$merge instanceof Merge) {
            throw new \LogicException('The storefront layout is not built by the framework\'s readers.');
        }
        $declared = $merge->getPageLayout();
        $pageLayout->read($context, is_string($declared) && $declared !== '' ? $declared : '1column');
        $layout->generateXml();
        $layout->generateElements();

        return $layout;
    }

    /**
     * Render the checkbox block of a layout holding it alone
     *
     * @param string $formCode
     * @param string|null $formId
     * @return string
     */
    public static function render(string $formCode, ?string $formId = null): string
    {
        $block = self::build([], $formCode, null, $formId)->getBlock(self::BLOCK_NAME);
        if (!$block instanceof ConsentCheckboxes) {
            throw new \LogicException('The layout holds no consent checkbox block.');
        }

        return $block->toHtml();
    }

    /**
     * The layout definition of a checkbox block for a form, as a page's layout file declares it
     *
     * @param string $formCode
     * @param string|null $formId
     * @return string
     */
    public static function blockXml(string $formCode, ?string $formId = null): string
    {
        $formIdArgument = $formId === null
            ? ''
            : sprintf('<argument name="form_id" xsi:type="string">%s</argument>', $formId);

        return sprintf(
            '<block class="%s" name="%s"><arguments>'
            . '<argument name="form_code" xsi:type="string">%s</argument>%s'
            . '<argument name="view_model" xsi:type="object">%s</argument>'
            . '<argument name="asset_renderer" xsi:type="object">%s</argument>'
            . '</arguments></block>',
            ConsentCheckboxes::class,
            self::BLOCK_NAME,
            $formCode,
            $formIdArgument,
            ConsentCheckboxesViewModel::class,
            'Hryvinskyi\ThemeAssets\Api\AssetRendererInterface'
        );
    }

    /**
     * @return TestObjectManager
     */
    private static function objectManager(): TestObjectManager
    {
        $objectManager = Bootstrap::getObjectManager();
        if (!$objectManager instanceof TestObjectManager) {
            throw new \LogicException('The test application has no test object manager.');
        }

        return $objectManager;
    }
}
