<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentSubmissionFactoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubmissionInterface;

/**
 * Creates submissions holding exactly what the caller passed
 */
class SubmissionFactoryFake implements ConsentSubmissionFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function create(
        string $formCode,
        int $storeId,
        ConsentSubjectInterface $subject,
        array $postedConsents,
        ?string $reference,
        ?string $clientAddress
    ): ConsentSubmissionInterface {
        return new SubmissionFake($formCode, $storeId, $subject, $postedConsents, $reference, $clientAddress);
    }
}
