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
 * What a form's request carries once it is submitted: only an HTTP POST is a submission, and its posted values are
 * what the form keeps for the visitor when it refuses the submission
 */
class SubmittedRequest
{
    /**
     * Whether the request is a POST
     *
     * @param RequestInterface $request
     * @return bool
     */
    public function isPost(RequestInterface $request): bool
    {
        return $request instanceof HttpRequest && $request->isPost();
    }

    /**
     * Get the values a POST carried, by name
     *
     * @param RequestInterface $request
     * @return array<string, mixed>
     * @throws \LogicException When the request is not an HTTP request
     */
    public function values(RequestInterface $request): array
    {
        if (!$request instanceof HttpRequest) {
            throw new \LogicException('Only an HTTP request carries posted values.');
        }
        $posted = $request->getPostValue();
        $values = [];
        foreach (is_array($posted) ? $posted : [] as $name => $value) {
            $values[(string)$name] = $value;
        }

        return $values;
    }
}
