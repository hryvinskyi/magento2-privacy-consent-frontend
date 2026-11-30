<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentApi\Api\Exception\MissingConsentException;
use Hryvinskyi\PrivacyConsentApi\Api\RequiredConsentCheckInterface;

/**
 * A required-consent rule for one form of one store view: one consent, required there and nowhere else
 */
class RequiredConsentCheckFake implements RequiredConsentCheckInterface
{
    /**
     * @param string $formCode Form whose consent is required
     * @param int $storeId Store view where it is required
     * @param string $code Code of the required consent
     * @param string $title Title the refusal names
     */
    public function __construct(
        private readonly string $formCode,
        private readonly int $storeId,
        private readonly string $code,
        private readonly string $title
    ) {
    }

    /**
     * Nothing is listed: the callers of this fake ask through assertAccepted()
     *
     * @inheritDoc
     */
    public function missing(string $formCode, int $storeId, array $tickedCodes): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function assertAccepted(string $formCode, int $storeId, array $tickedCodes): void
    {
        if ($formCode === $this->formCode
            && $storeId === $this->storeId
            && !in_array($this->code, $tickedCodes, true)
        ) {
            throw new MissingConsentException([$this->title]);
        }
    }
}
