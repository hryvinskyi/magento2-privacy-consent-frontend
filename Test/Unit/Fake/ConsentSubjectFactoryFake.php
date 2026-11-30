<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentSubjectFactoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;

/**
 * Creates subjects holding exactly what the caller passed; refuses an e-mail the real factory refuses (empty, or
 * longer than 255 characters)
 */
class ConsentSubjectFactoryFake implements ConsentSubjectFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function forCustomer(int $customerId, string $email): ConsentSubjectInterface
    {
        return new ConsentSubjectFake($customerId, $this->checked($email));
    }

    /**
     * @inheritDoc
     */
    public function forGuest(string $email): ConsentSubjectInterface
    {
        return new ConsentSubjectFake(null, $this->checked($email));
    }

    /**
     * @inheritDoc
     */
    public function anonymous(): ConsentSubjectInterface
    {
        return new ConsentSubjectFake(null, null);
    }

    /**
     * @param string $email
     * @return string
     */
    private function checked(string $email): string
    {
        $email = strtolower(trim($email));
        if ($email === '' || strlen($email) > 255) {
            throw new \InvalidArgumentException('The e-mail cannot name a subject.');
        }

        return $email;
    }
}
