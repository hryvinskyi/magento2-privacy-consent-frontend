<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Block;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentFrontend\Block\ConsentCheckboxes;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\CheckboxLayout;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Container;
use Laminas\Http\Header\HeaderInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Cms\Test\Fixture\Page as PageFixture;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Registry;
use Magento\PageCache\Model\Layout\LayoutPlugin;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The consent checkboxes a storefront page prints, built from the layout definition a page's layout file uses:
 * - the markup holds nothing about the visitor: a guest and a signed-in customer get the same boxes, none ticked,
 *   and a box's text links to its CMS page in the current store view;
 * - the home page's and the product page's real layouts holding the block can still be cached by the full-page
 *   cache, and the page cache tags them with the consents' cache tag, so saving a consent cleans them.
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class ConsentCheckboxesTest extends TestCase
{
    /**
     * @return void
     */
    #[
        DataFixture(PageFixture::class, ['identifier' => 'consent-checkbox-policy', 'title' => 'Privacy'], 'policy'),
        DataFixture(CustomerFixture::class, as: 'customer')
    ]
    public function testAGuestAndASignedInCustomerGetTheSameBoxesNoneTicked(): void
    {
        $privacy = Consents::save(
            'checkbox_privacy',
            'I agree to the {{link}}Privacy Policy{{/link}}.',
            Consents::fixtureId('policy'),
            true,
            ['registration'],
            1
        );
        $marketing = Consents::save('checkbox_marketing', 'Send me news.', null, false, ['registration'], 2);

        $asGuest = CheckboxLayout::render('registration');
        Container::get(Session::class)->loginById(Consents::fixtureId('customer'));
        $asCustomer = CheckboxLayout::render('registration');

        self::assertSame($asGuest, $asCustomer);
        $page = $this->parse($asCustomer);
        $boxes = [];
        foreach ($this->query($page, '//input') as $input) {
            $boxes[$input->getAttribute('name')] = [$input->getAttribute('value'), $input->hasAttribute('checked')];
        }
        self::assertSame(
            [
                'privacy_consent[checkbox_privacy]' => [(string)Consents::currentVersionId($privacy), false],
                'privacy_consent[checkbox_marketing]' => [(string)Consents::currentVersionId($marketing), false],
            ],
            $boxes
        );
        $links = $this->query($page, '//label[@for="privacy-consent-registration-checkbox_privacy"]/a');
        self::assertCount(1, $links);
        $store = Container::get(StoreManagerInterface::class)->getStore();
        self::assertInstanceOf(Store::class, $store);
        $storeUrl = $store->getBaseUrl();
        self::assertSame($storeUrl . 'consent-checkbox-policy', $links[0]->getAttribute('href'));
        self::assertSame('Privacy Policy', $links[0]->textContent);
    }

    /**
     * @param list<string> $handles
     * @return void
     */
    #[DataProvider('cacheablePages'), Cache('full_page', true), DataFixture(ProductFixture::class, as: 'product')]
    public function testAPageLayoutHoldingTheBoxesStaysCacheableAndIsTaggedForItsForm(array $handles): void
    {
        // The product page's own blocks read the page's product, as the product controller registers it
        $product = Container::get(ProductRepositoryInterface::class)->getById(Consents::fixtureId('product'));
        Container::get(Registry::class)->register('product', $product);
        Container::get(Registry::class)->register('current_product', $product);
        $layout = CheckboxLayout::build($handles, 'registration', 'content');

        $checkboxBlocks = array_filter(
            $layout->getAllBlocks(),
            static fn (mixed $block): bool => $block instanceof ConsentCheckboxes
        );
        self::assertArrayHasKey(CheckboxLayout::BLOCK_NAME, $checkboxBlocks);
        self::assertTrue($layout->isCacheable());

        Container::get(LayoutPlugin::class)->afterGetOutput($layout, '');
        $response = Container::get(ResponseInterface::class);
        self::assertInstanceOf(HttpResponse::class, $response);
        $tags = $response->getHeader('X-Magento-Tags');
        self::assertInstanceOf(HeaderInterface::class, $tags, 'The page cache tagged the page.');
        $tagged = explode(',', $tags->getFieldValue());
        self::assertContains(ConsentInterface::CACHE_TAG . '_registration', $tagged);
        self::assertNotContains(
            ConsentInterface::CACHE_TAG,
            $tagged,
            'The page is tagged for its form, not for every consent.'
        );
    }

    /**
     * @return array<string, array{list<string>}>
     */
    public static function cacheablePages(): array
    {
        return [
            'any page' => [['default']],
            'a product page' => [['default', 'catalog_product_view']],
        ];
    }

    /**
     * The elements an XPath expression finds
     *
     * @param \DOMXPath $page
     * @param string $expression
     * @return list<\DOMElement>
     */
    private function query(\DOMXPath $page, string $expression): array
    {
        $elements = [];
        $nodes = $page->query($expression);
        foreach ($nodes === false ? [] : $nodes as $node) {
            if ($node instanceof \DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    /**
     * Parse printed HTML into a document
     *
     * @param string $html
     * @return \DOMXPath
     */
    private function parse(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>'
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new \DOMXPath($document);
    }
}
