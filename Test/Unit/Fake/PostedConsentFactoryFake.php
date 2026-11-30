<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentApi\Api\Data\PostedConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\PostedConsentFactoryInterface;

/**
 * Creates ticked boxes holding exactly what the caller passed
 */
class PostedConsentFactoryFake implements PostedConsentFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function create(string $code, ?int $versionId): PostedConsentInterface
    {
        return new PostedConsentFake($code, $versionId);
    }
}
