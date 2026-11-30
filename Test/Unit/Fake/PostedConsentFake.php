<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentApi\Api\Data\PostedConsentInterface;

/**
 * One ticked box as the request reader hands it on
 */
class PostedConsentFake implements PostedConsentInterface
{
    /**
     * @param string $code
     * @param int|null $versionId
     */
    public function __construct(
        private string $code,
        private ?int $versionId
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function setCode(string $code): self
    {
        $this->code = $code;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getVersionId(): ?int
    {
        return $this->versionId;
    }

    /**
     * @inheritDoc
     */
    public function setVersionId(?int $versionId): self
    {
        $this->versionId = $versionId;

        return $this;
    }
}
