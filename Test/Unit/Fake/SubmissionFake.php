<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubmissionInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\PostedConsentInterface;

/**
 * A submission holding exactly what it was created with
 */
class SubmissionFake implements ConsentSubmissionInterface
{
    /**
     * @param string $formCode
     * @param int $storeId
     * @param ConsentSubjectInterface $subject
     * @param list<PostedConsentInterface> $postedConsents
     * @param string|null $reference
     * @param string|null $clientAddress
     */
    public function __construct(
        private readonly string $formCode,
        private readonly int $storeId,
        private readonly ConsentSubjectInterface $subject,
        private readonly array $postedConsents,
        private readonly ?string $reference,
        private readonly ?string $clientAddress
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getFormCode(): string
    {
        return $this->formCode;
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getSubject(): ConsentSubjectInterface
    {
        return $this->subject;
    }

    /**
     * @inheritDoc
     */
    public function getPostedConsents(): array
    {
        return $this->postedConsents;
    }

    /**
     * @inheritDoc
     */
    public function getReference(): ?string
    {
        return $this->reference;
    }

    /**
     * @inheritDoc
     */
    public function getClientAddress(): ?string
    {
        return $this->clientAddress;
    }
}
