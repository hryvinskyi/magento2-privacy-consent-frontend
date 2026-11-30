<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * A controller result that records the response it was rendered into
 */
class ResultFake implements ResultInterface
{
    /**
     * @var list<ResponseInterface>
     */
    public array $renderedInto = [];

    /**
     * @inheritDoc
     */
    public function setHttpResponseCode($httpCode)
    {
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function setHeader($name, $value, $replace = false)
    {
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function renderResult(ResponseInterface $response)
    {
        $this->renderedInto[] = $response;

        return $this;
    }
}
