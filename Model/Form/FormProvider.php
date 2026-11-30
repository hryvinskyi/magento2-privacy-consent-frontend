<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Form;

use Hryvinskyi\PrivacyConsentApi\Api\FormProviderInterface;
use Magento\Framework\Phrase;

/**
 * A storefront form in the form list, configured by its code and its label
 *
 * Each form is a virtual type of this class added to the form list's providers in the global di.xml, so the admin
 * offers it.
 */
class FormProvider implements FormProviderInterface
{
    /**
     * @param string $code Code of the form
     * @param string $label The form's name in the admin, translated when read
     */
    public function __construct(
        private readonly string $code,
        private readonly string $label
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): Phrase
    {
        return __($this->label);
    }
}
