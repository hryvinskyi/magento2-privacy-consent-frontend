<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Block;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;

/**
 * The consent boxes of one form
 *
 * Layout arguments: form_code (the form whose consents are shown), form_id (optional: the id of the form the boxes
 * join when they are printed outside it), view_model and asset_renderer. A page showing the block is tagged with
 * the consents' cache tag of its form, so saving a consent that the form shows cleans the page from the full-page
 * cache and saving a consent of another form does not.
 */
class ConsentCheckboxes extends Template implements IdentityInterface
{
    /**
     * @var string
     */
    protected $_template = 'Hryvinskyi_PrivacyConsentFrontend::checkboxes.phtml';

    /**
     * Get the code of the form whose consents are shown
     *
     * @return string
     */
    public function getFormCode(): string
    {
        $formCode = $this->getData('form_code');

        return is_string($formCode) ? $formCode : '';
    }

    /**
     * Get the id of the form the boxes join, or null when they are printed inside it
     *
     * @return string|null
     */
    public function getFormId(): ?string
    {
        $formId = $this->getData('form_id');

        return is_string($formId) && $formId !== '' ? $formId : null;
    }

    /**
     * @inheritDoc
     */
    public function getIdentities(): array
    {
        return [ConsentInterface::CACHE_TAG . '_' . $this->getFormCode()];
    }
}
