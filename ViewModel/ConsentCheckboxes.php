<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\ViewModel;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentConfigInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ShownConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ShownConsentsInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\RefusedTicksInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Text\CheckboxText;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * What a form's consent boxes show in the current store view
 *
 * The boxes are the same for every visitor of a store view. A box is shown ticked only on a page that cannot be
 * cached, after the form's consent refusal remembered that tick, and only once: a cached page is served to every
 * visitor, so it never carries a tick. The remembered ticks of a form are spent whenever its boxes are printed, so
 * a refusal never leaves them waiting for a later page.
 */
class ConsentCheckboxes implements ArgumentInterface
{
    /**
     * @param ShownConsentsInterface $shownConsents
     * @param StoreManagerInterface $storeManager
     * @param ConsentConfigInterface $config
     * @param CheckboxText $text
     * @param LayoutInterface $layout The layout of the page being rendered
     * @param RefusedTicksInterface $refusedTicks
     */
    public function __construct(
        private readonly ShownConsentsInterface $shownConsents,
        private readonly StoreManagerInterface $storeManager,
        private readonly ConsentConfigInterface $config,
        private readonly CheckboxText $text,
        private readonly LayoutInterface $layout,
        private readonly RefusedTicksInterface $refusedTicks
    ) {
    }

    /**
     * Get the consents a form shows in the current store view, in their order; none while consents are switched off
     *
     * @param string $formCode
     * @return list<ShownConsentInterface>
     */
    public function forForm(string $formCode): array
    {
        $storeId = (int)$this->storeManager->getStore()->getId();

        return $this->config->isEnabled($storeId) ? $this->shownConsents->forForm($formCode, $storeId) : [];
    }

    /**
     * Get the safe HTML of a shown consent's checkbox text, at the version shown
     *
     * @param ShownConsentInterface $shown
     * @return string
     */
    public function label(ShownConsentInterface $shown): string
    {
        $version = $shown->getVersion();

        return $this->text->toHtml($version->getText(), $version->getCmsPageIdentifier());
    }

    /**
     * Get the codes whose boxes are shown ticked: none on a page that can be cached
     *
     * The form's remembered ticks are taken either way.
     *
     * @param string $formCode
     * @return list<string>
     */
    public function tickedCodes(string $formCode): array
    {
        $remembered = $this->refusedTicks->takeFor($formCode);

        return $this->layout->isCacheable() ? [] : $remembered;
    }
}
