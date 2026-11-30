<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Form;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Phrase;

/**
 * The storefront half of one form that shows consents: which requests submit it, and how it refuses one
 *
 * The consent check runs before the form's action; a form refuses a submission the way it refuses one on its own
 * errors, so the person is back on the form with their input and one message.
 *
 * @api
 */
interface FormBindingInterface
{
    /**
     * Get the code of the form, as the form list knows it
     *
     * @return string
     */
    public function getFormCode(): string;

    /**
     * Tell whether a request is a submission of this form that the consent check must look at
     *
     * @param RequestInterface $request
     * @return bool
     */
    public function appliesTo(RequestInterface $request): bool;

    /**
     * Refuse a submission of the form
     *
     * Keeps the form's input the way the form keeps it on its own errors, adds the message, and answers with the
     * redirect the form uses on its own errors.
     *
     * @param RequestInterface $request
     * @param Phrase $message The refusal naming the consents that are missing
     * @return ResultInterface
     */
    public function refuse(RequestInterface $request, Phrase $message): ResultInterface;
}
