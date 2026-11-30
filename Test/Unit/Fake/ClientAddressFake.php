<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal\ClientAddressInterface;

/**
 * A client address source that answers the given address, or none
 */
class ClientAddressFake implements ClientAddressInterface
{
    /**
     * @param string|null $address
     */
    public function __construct(private readonly ?string $address)
    {
    }

    /**
     * @inheritDoc
     */
    public function ofStorefrontVisitor(): ?string
    {
        return $this->address;
    }
}
