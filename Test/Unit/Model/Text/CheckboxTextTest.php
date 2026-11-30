<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Model\Text;

use Hryvinskyi\PrivacyConsentFrontend\Model\Text\CheckboxText;
use Magento\Framework\Escaper;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Framework\Translate\InlineInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\ZendEscaper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A consent's checkbox text is plain text: everything in it is printed as text, except the one
 * {{link}}…{{/link}} span, which becomes a link to the consent's CMS page in the current store view, opening in a
 * new window. Without a CMS page the span's words are printed without a link.
 */
class CheckboxTextTest extends TestCase
{
    /**
     * The URL the store gives the page: it holds characters an attribute must escape
     */
    private const PAGE_URL = 'https://shop.test/privacy-policy?a=1&b="2"';
    private const LINK = '<a href="https://shop.test/privacy-policy?a=1&amp;b=&quot;2&quot;" target="_blank"'
        . ' rel="noopener">';

    /**
     * @param string $text
     * @param string|null $cmsPageIdentifier
     * @param string $expected
     * @return void
     */
    #[DataProvider('texts')]
    public function testTheTextIsPrintedAsTextWithItsLinkSpanAsALinkToTheCmsPage(
        string $text,
        ?string $cmsPageIdentifier,
        string $expected
    ): void {
        $url = $this->createMock(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(
            static fn (?string $route = null, array $params = []): string => $route === null
                && ($params['_direct'] ?? null) === 'privacy-policy' ? self::PAGE_URL : 'https://shop.test/wrong'
        );

        self::assertSame($expected, (new CheckboxText($this->escaper(), $url))->toHtml($text, $cmsPageIdentifier));
    }

    /**
     * @return array<string, array{string, string|null, string}>
     */
    public static function texts(): array
    {
        return [
            'no link span' => ['I agree & accept.', 'privacy-policy', 'I agree &amp; accept.'],
            'one link span' => [
                'I agree to the {{link}}Privacy Policy{{/link}}.',
                'privacy-policy',
                'I agree to the ' . self::LINK . 'Privacy Policy</a>.',
            ],
            'markup inside the link span' => [
                'I agree to the {{link}}<b>Privacy Policy</b>{{/link}}.',
                'privacy-policy',
                'I agree to the ' . self::LINK . '&lt;b&gt;Privacy Policy&lt;/b&gt;</a>.',
            ],
            'markup outside the link span' => [
                '<b onclick="x()">Yes</b>, the {{link}}Privacy Policy{{/link}}',
                'privacy-policy',
                '&lt;b onclick=&quot;x()&quot;&gt;Yes&lt;/b&gt;, the ' . self::LINK . 'Privacy Policy</a>',
            ],
            'no CMS page' => [
                'I agree to the {{link}}Privacy Policy{{/link}}.',
                null,
                'I agree to the Privacy Policy.',
            ],
        ];
    }

    /**
     * A real escaper with inline translation off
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
