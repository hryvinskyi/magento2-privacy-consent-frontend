<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentDraftFactoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentRepositoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentVersionRepositoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;

/**
 * Consents saved through the published repository, and the ids of the entities data fixtures created
 */
class Consents
{
    /**
     * Save an active consent in the given store views and forms
     *
     * @param string $code
     * @param string $text
     * @param int|null $cmsPageId
     * @param bool $required
     * @param list<string> $formCodes
     * @param int $sortOrder
     * @param list<int>|null $storeIds Null for the default store view
     * @param string $title
     * @param list<string> $withdrawalActions Codes of the withdrawal actions the consent triggers
     * @return ConsentInterface
     */
    public static function save(
        string $code,
        string $text = 'I agree.',
        ?int $cmsPageId = null,
        bool $required = false,
        array $formCodes = ['registration'],
        int $sortOrder = 0,
        ?array $storeIds = null,
        string $title = 'Consent',
        array $withdrawalActions = []
    ): ConsentInterface {
        $draft = Container::get(ConsentDraftFactoryInterface::class)->create(
            null,
            $code,
            $title,
            $text,
            $cmsPageId,
            $required,
            true,
            $sortOrder,
            $storeIds ?? [self::defaultStoreId()],
            $formCodes,
            $withdrawalActions
        );

        return Container::get(ConsentRepositoryInterface::class)->save($draft);
    }

    /**
     * Save a consent again with another checkbox text, which makes the next version
     *
     * @param ConsentInterface $consent
     * @param string $text
     * @return ConsentInterface
     */
    public static function reword(ConsentInterface $consent, string $text): ConsentInterface
    {
        $draft = Container::get(ConsentDraftFactoryInterface::class)->create(
            $consent->getId(),
            $consent->getCode(),
            $consent->getTitle(),
            $text,
            $consent->getCmsPageId(),
            $consent->isRequired(),
            $consent->isActive(),
            $consent->getSortOrder(),
            $consent->getStoreIds(),
            $consent->getFormCodes(),
            $consent->getWithdrawalActionCodes()
        );

        return Container::get(ConsentRepositoryInterface::class)->save($draft);
    }

    /**
     * Get the id of a consent's current version, the one a form shows and posts
     *
     * @param ConsentInterface $consent
     * @return int
     */
    public static function currentVersionId(ConsentInterface $consent): int
    {
        return Container::get(ConsentVersionRepositoryInterface::class)->getCurrent($consent->getId())->getId();
    }

    /**
     * Get the id of the default store view
     *
     * @return int
     */
    public static function defaultStoreId(): int
    {
        return (int)Container::get(StoreManagerInterface::class)->getStore('default')->getId();
    }

    /**
     * Get the id of an entity a data fixture created (a CMS page, a customer, a product)
     *
     * @param string $name Name the fixture was stored under
     * @return int
     */
    public static function fixtureId(string $name): int
    {
        $entity = DataFixtureStorageManager::getStorage()->get($name);
        if (!$entity instanceof AbstractModel) {
            throw new \LogicException(sprintf('No fixture is stored as "%s".', $name));
        }
        $id = $entity->getId();

        return is_numeric($id) ? (int)$id : throw new \LogicException(sprintf('The fixture "%s" has no id.', $name));
    }
}
