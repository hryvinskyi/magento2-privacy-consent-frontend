<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentWithdrawalInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;

/**
 * A withdrawal service that keeps every journaled-withdrawal request it is handed, or fails with the given exception
 */
class WithdrawalFake implements ConsentWithdrawalInterface
{
    /**
     * @var list<array{subject: ConsentSubjectInterface, action: string, store: int, form: string, address: ?string}>
     */
    public array $journaled = [];

    /**
     * @param \Throwable|null $failure Thrown on every journaling call when given
     */
    public function __construct(private readonly ?\Throwable $failure = null)
    {
    }

    /**
     * @inheritDoc
     */
    public function withdraw(int $customerId, string $consentCode, int $storeId, ?string $clientAddress): void
    {
        throw new \LogicException('A withdrawal on the consents page is not part of what is under test.');
    }

    /**
     * @inheritDoc
     */
    public function recordWithdrawnByAction(
        ConsentSubjectInterface $subject,
        string $withdrawalActionCode,
        int $storeId,
        string $formCode,
        ?string $clientAddress
    ): int {
        $this->journaled[] = [
            'subject' => $subject,
            'action' => $withdrawalActionCode,
            'store' => $storeId,
            'form' => $formCode,
            'address' => $clientAddress,
        ];
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return 1;
    }
}
