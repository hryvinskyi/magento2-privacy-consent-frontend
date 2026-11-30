<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentRecordRepositoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentRecordInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\ResourceConnection;

/**
 * The rows of the consent journal, as the published repository reads them
 */
class Journal
{
    /**
     * Get every journal row, oldest first
     *
     * @return list<ConsentRecordInterface>
     */
    public static function rows(): array
    {
        $criteria = Container::get(SearchCriteriaBuilder::class)->create();
        $rows = Container::get(ConsentRecordRepositoryInterface::class)->getList($criteria)->getItems();
        usort(
            $rows,
            static fn (ConsentRecordInterface $a, ConsentRecordInterface $b): int => $a->getId() <=> $b->getId()
        );

        return $rows;
    }

    /**
     * Set the moment the rows of a consent were written, as the database keeps it
     *
     * @param string $consentCode
     * @param string $utc A UTC date and time, "Y-m-d H:i:s"
     * @return void
     */
    public static function setCreatedAt(string $consentCode, string $utc): void
    {
        $resource = Container::get(ResourceConnection::class);
        $resource->getConnection()->update(
            $resource->getTableName('hryvinskyi_privacy_consent_record'),
            ['created_at' => $utc],
            ['consent_code = ?' => $consentCode]
        );
    }
}
