<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Text;

use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;

/**
 * Turns a consent's checkbox text into safe HTML
 *
 * The text is plain text and is printed as text. Its one {{link}}…{{/link}} span becomes a link to the consent's
 * CMS page in the current store view, opening in a new window; without a CMS page the span's words are printed
 * without a link.
 */
class CheckboxText
{
    private const LINK_SPAN = '/\{\{link\}\}(.*?)\{\{\/link\}\}/s';

    /**
     * @param Escaper $escaper
     * @param UrlInterface $url
     */
    public function __construct(
        private readonly Escaper $escaper,
        private readonly UrlInterface $url
    ) {
    }

    /**
     * Get the HTML of a checkbox text
     *
     * @param string $text The text as the consent's version holds it
     * @param string|null $cmsPageIdentifier Identifier of the CMS page the span links to, or null
     * @return string
     */
    public function toHtml(string $text, ?string $cmsPageIdentifier): string
    {
        $escaped = $this->escaper->escapeHtml($text);
        $href = $cmsPageIdentifier === null || $cmsPageIdentifier === ''
            ? null
            : $this->escaper->escapeUrl($this->url->getUrl(null, ['_direct' => $cmsPageIdentifier]));

        return (string)preg_replace_callback(
            self::LINK_SPAN,
            static fn (array $span): string => $href === null
                ? $span[1]
                : '<a href="' . $href . '" target="_blank" rel="noopener">' . $span[1] . '</a>',
            $escaped,
            1
        );
    }
}
