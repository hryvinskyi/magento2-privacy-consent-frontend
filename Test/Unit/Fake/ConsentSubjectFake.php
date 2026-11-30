<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;

/**
 * A subject holding exactly what it was created with
 */
class ConsentSubjectFake implements ConsentSubjectInterface
{
    /**
     * @param int|null $customerId
     * @param string|null $email
     */
    public function __construct(private readonly ?int $customerId, private readonly ?string $email)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCustomerId(): ?int
    {
        return $this->customerId;
    }

    /**
     * @inheritDoc
     */
    public function getEmail(): ?string
    {
        return $this->email;
    }

    /**
     * @inheritDoc
     */
    public function isAnonymous(): bool
    {
        return $this->customerId === null && $this->email === null;
    }
}
