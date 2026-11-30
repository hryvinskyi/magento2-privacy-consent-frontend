<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentRecorderInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubmissionInterface;

/**
 * A journal recorder that keeps every submission it is handed, or fails with the given exception
 */
class RecorderFake implements ConsentRecorderInterface
{
    /**
     * @var list<ConsentSubmissionInterface>
     */
    public array $submissions = [];

    /**
     * @param \Throwable|null $failure Thrown on every call when given
     */
    public function __construct(private readonly ?\Throwable $failure = null)
    {
    }

    /**
     * @inheritDoc
     */
    public function recordGiven(ConsentSubmissionInterface $submission): int
    {
        $this->submissions[] = $submission;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return count($submission->getPostedConsents());
    }
}
