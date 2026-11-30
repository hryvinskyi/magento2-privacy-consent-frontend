<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Form;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;

/**
 * The controller action the current request was routed to
 */
class CurrentAction
{
    /**
     * @param RequestInterface $request
     */
    public function __construct(private readonly RequestInterface $request)
    {
    }

    /**
     * Whether the current request runs the given action
     *
     * @param string $fullActionName Route, controller and action joined by underscores, in lower case, such as
     *     customer_account_createpost
     * @return bool
     */
    public function isFullName(string $fullActionName): bool
    {
        return $this->request instanceof HttpRequest
            && strtolower($this->request->getFullActionName()) === $fullActionName;
    }
}
