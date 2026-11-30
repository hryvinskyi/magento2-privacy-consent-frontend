<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentFrontend\Model\Form\RefusedTicksInterface;

/**
 * Remembered ticks in memory, recording every remember call
 */
class RefusedTicksFake implements RefusedTicksInterface
{
    /**
     * @var array<string, list<string>> Ticks remembered, by form code
     */
    public array $remembered = [];

    /**
     * @inheritDoc
     */
    public function remember(string $formCode, array $codes): void
    {
        $this->remembered[$formCode] = $codes;
    }

    /**
     * @inheritDoc
     */
    public function takeFor(string $formCode): array
    {
        $codes = $this->remembered[$formCode] ?? [];
        unset($this->remembered[$formCode]);

        return $codes;
    }
}
