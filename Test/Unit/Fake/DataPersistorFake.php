<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Magento\Framework\App\Request\DataPersistorInterface;

/**
 * A data persistor holding its values in memory for one test
 */
class DataPersistorFake implements DataPersistorInterface
{
    /**
     * @var array<string, mixed>
     */
    public array $values = [];

    /**
     * @inheritDoc
     */
    public function set($key, $data)
    {
        $this->values[(string)$key] = $data;
    }

    /**
     * @inheritDoc
     */
    public function get($key)
    {
        return $this->values[(string)$key] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function clear($key)
    {
        unset($this->values[(string)$key]);
    }
}
