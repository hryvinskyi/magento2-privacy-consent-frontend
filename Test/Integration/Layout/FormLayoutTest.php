<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Layout;

use Hryvinskyi\PrivacyConsentFrontend\Block\ConsentCheckboxes;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\CheckboxLayout;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Container;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\Registry;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The checkboxes of each form are placed by the page's real layout inside the form that posts them, so a submission
 * carries them.
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true), DataFixture(ProductFixture::class, as: 'product')]
class FormLayoutTest extends TestCase
{
    /**
     * @param string $formCode
     * @param list<string> $handles
     * @param string $formBlock Block that prints its child container inside its form
     * @return void
     */
    #[DataProvider('forms')]
    public function testTheCheckboxesSitInsideTheBlockThatPrintsTheForm(
        string $formCode,
        array $handles,
        string $formBlock
    ): void {
        // The product page's own blocks read the page's product, as the product controller registers it
        $product = Container::get(ProductRepositoryInterface::class)->getById(Consents::fixtureId('product'));
        Container::get(Registry::class)->register('product', $product);
        Container::get(Registry::class)->register('current_product', $product);

        $layout = CheckboxLayout::build($handles, $formCode);

        $block = $layout->getBlock('privacy.consent.' . $formCode);
        self::assertInstanceOf(ConsentCheckboxes::class, $block);
        $ancestors = [];
        $parent = $layout->getParentName((string)$block->getNameInLayout());
        while (is_string($parent) && $parent !== '') {
            $ancestors[] = $parent;
            $parent = $layout->getParentName($parent);
        }
        self::assertContains($formBlock, $ancestors);
    }

    /**
     * @return array<string, array{string, list<string>, string}>
     */
    public static function forms(): array
    {
        return [
            'registration' => ['registration', ['default', 'customer_account_create'], 'customer_form_register'],
            'contact' => ['contact', ['default', 'contact_index_index'], 'contactForm'],
            'review' => ['review', ['default', 'catalog_product_view'], 'product.review.form'],
        ];
    }
}
