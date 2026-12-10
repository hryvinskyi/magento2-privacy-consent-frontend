<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface as VisitorAddressInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;

/**
 * The store's visitor address of a request that runs in the storefront area
 *
 * The storefront covers the account page and the link of an e-mail. A request of the admin, the API or a scheduled
 * job comes from a staff member's, an integration's or the server's address, which is no evidence about the person
 * the action concerns, so none is given.
 */
class StorefrontClientAddress implements ClientAddressInterface
{
    /**
     * @param State $appState
     * @param VisitorAddressInterface $visitorAddress The store's visitor address of the request
     */
    public function __construct(
        private readonly State $appState,
        private readonly VisitorAddressInterface $visitorAddress
    ) {
    }

    /**
     * @inheritDoc
     */
    public function ofStorefrontVisitor(): ?string
    {
        try {
            $area = $this->appState->getAreaCode();
        } catch (LocalizedException) {
            return null;
        }
        if ($area !== Area::AREA_FRONTEND) {
            return null;
        }
        $address = $this->visitorAddress->current();

        return $address !== '' ? $address : null;
    }
}
