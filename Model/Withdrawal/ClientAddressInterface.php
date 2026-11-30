<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal;

/**
 * The address of the visitor whose action the current request carries out
 *
 * @api
 */
interface ClientAddressInterface
{
    /**
     * Get the address the current request came from when the request is a visitor's storefront request
     *
     * @return string|null Null for a request made by staff, an integration or the server, and for an unknown address
     */
    public function ofStorefrontVisitor(): ?string;
}
