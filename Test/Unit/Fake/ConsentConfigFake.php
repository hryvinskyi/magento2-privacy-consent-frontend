<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentConfigInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\IpMode;

/**
 * Store settings with the consent switch on for the listed store views only
 */
class ConsentConfigFake implements ConsentConfigInterface
{
    /**
     * @param list<int> $enabledStoreIds
     */
    public function __construct(private readonly array $enabledStoreIds)
    {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $storeId): bool
    {
        return in_array($storeId, $this->enabledStoreIds, true);
    }

    /**
     * @inheritDoc
     */
    public function getIpMode(int $storeId): IpMode
    {
        return IpMode::Anonymised;
    }
}
