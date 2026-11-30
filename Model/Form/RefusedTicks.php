<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Form;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Magento\Framework\App\Request\DataPersistorInterface;

/**
 * Refused ticks kept in the visitor's session under a key of this module, one per form, for a limited time
 *
 * The forms' own stores of submitted data are read and cleared by the forms before the boxes render, so the ticks
 * are kept apart from them. A remembered entry carries the moment it was stored: taking it after its lifetime gives
 * nothing, and taking it always forgets it.
 */
class RefusedTicks implements RefusedTicksInterface
{
    private const KEY_PREFIX = 'privacy_consent_';
    private const CODES = 'codes';
    private const AT = 'at';

    /**
     * @param DataPersistorInterface $dataPersistor
     * @param UtcClockInterface $clock
     * @param int $lifetime Seconds a remembered entry stays valid
     */
    public function __construct(
        private readonly DataPersistorInterface $dataPersistor,
        private readonly UtcClockInterface $clock,
        private readonly int $lifetime
    ) {
    }

    /**
     * @inheritDoc
     */
    public function remember(string $formCode, array $codes): void
    {
        $this->dataPersistor->set(
            self::KEY_PREFIX . $formCode,
            [self::CODES => $codes, self::AT => $this->clock->now()->getTimestamp()]
        );
    }

    /**
     * @inheritDoc
     */
    public function takeFor(string $formCode): array
    {
        $key = self::KEY_PREFIX . $formCode;
        $stored = $this->dataPersistor->get($key);
        $this->dataPersistor->clear($key);

        if (!is_array($stored) || !is_array($stored[self::CODES] ?? null) || !is_int($stored[self::AT] ?? null)) {
            return [];
        }
        if ($this->clock->now()->getTimestamp() - $stored[self::AT] > $this->lifetime) {
            return [];
        }

        return array_values(array_filter($stored[self::CODES], 'is_string'));
    }
}
