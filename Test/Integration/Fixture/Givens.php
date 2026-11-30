<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentRecorderInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentSubjectFactoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentSubmissionFactoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentApi\Api\PostedConsentFactoryInterface;

/**
 * Consents given earlier, journaled without a request
 */
class Givens
{
    /**
     * Journal a consent as given by a guest e-mail address in the default store view
     *
     * @param ConsentInterface $consent
     * @param string $email
     * @param string $formCode
     * @return void
     */
    public static function byAddress(ConsentInterface $consent, string $email, string $formCode): void
    {
        self::record($consent, Container::get(ConsentSubjectFactoryInterface::class)->forGuest($email), $formCode);
    }

    /**
     * Journal a consent as given by a customer in the default store view
     *
     * @param ConsentInterface $consent
     * @param int $customerId
     * @param string $email
     * @param string $formCode
     * @return void
     */
    public static function byCustomer(ConsentInterface $consent, int $customerId, string $email, string $formCode): void
    {
        self::record(
            $consent,
            Container::get(ConsentSubjectFactoryInterface::class)->forCustomer($customerId, $email),
            $formCode
        );
    }

    /**
     * @param ConsentInterface $consent
     * @param ConsentSubjectInterface $subject
     * @param string $formCode
     * @return void
     */
    private static function record(
        ConsentInterface $consent,
        ConsentSubjectInterface $subject,
        string $formCode
    ): void {
        $box = Container::get(PostedConsentFactoryInterface::class)
            ->create($consent->getCode(), Consents::currentVersionId($consent));
        Container::get(ConsentRecorderInterface::class)->recordGiven(
            Container::get(ConsentSubmissionFactoryInterface::class)->create(
                $formCode,
                Consents::defaultStoreId(),
                $subject,
                [$box],
                null,
                null
            )
        );
    }
}
