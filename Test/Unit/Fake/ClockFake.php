<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\Clock\Api\UtcClockInterface;

/**
 * A UTC clock a test moves forward
 */
class ClockFake implements UtcClockInterface
{
    /**
     * @param int $now The time it tells, in Unix seconds
     */
    public function __construct(public int $now)
    {
    }

    /**
     * @inheritDoc
     */
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('@' . $this->now);
    }
}
