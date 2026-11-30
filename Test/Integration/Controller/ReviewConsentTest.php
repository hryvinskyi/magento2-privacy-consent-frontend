<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Controller;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Container;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Message\MessageInterface;
use Magento\Framework\Registry;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * The product review form through the real controller: a required consent that is not ticked stops the review from
 * being saved and keeps the input in the review session; ticked consents are journaled once the review is saved,
 * and a guest's review leaves an anonymous row that names the review.
 */
#[AppIsolation(true), DbIsolation(true), DataFixture(ProductFixture::class, as: 'product')]
class ReviewConsentTest extends FormControllerCase
{
    /**
     * @return void
     */
    public function testAReviewWithoutTheRequiredBoxIsNotSavedAndTheInputIsKept(): void
    {
        Consents::save('review_privacy', 'I agree.', null, true, ['review'], 0, null, 'Privacy Policy');

        $this->submit($this->postUri(), $this->review());

        $this->assertSessionMessages(
            $this->containsEqual('Please accept: Privacy Policy.'),
            MessageInterface::TYPE_ERROR
        );
        $formData = $this->reviewSession()->getFormData();
        self::assertIsArray($formData);
        self::assertSame('Great', $formData['title'] ?? null);
        self::assertSame([], $this->reviewIds());
        self::assertSame([], $this->journal());
    }

    /**
     * @return void
     */
    public function testAGuestReviewWithTheRequiredBoxIsSavedAndJournaledAnonymouslyNamingTheReview(): void
    {
        $privacy = Consents::save('review_privacy', 'I agree.', null, true, ['review']);

        $this->submit($this->postUri(), $this->review() + self::ticked($privacy));

        $reviewIds = $this->reviewIds();
        self::assertCount(1, $reviewIds);
        $rows = $this->journal();
        self::assertCount(1, $rows);
        self::assertSame(ConsentAction::Given, $rows[0]->getAction());
        self::assertSame('review_privacy', $rows[0]->getConsentCode());
        self::assertSame(Consents::currentVersionId($privacy), $rows[0]->getVersionId());
        self::assertSame('review', $rows[0]->getFormCode());
        self::assertSame(Consents::defaultStoreId(), $rows[0]->getStoreId());
        self::assertNull($rows[0]->getCustomerId());
        self::assertNull($rows[0]->getEmail());
        self::assertSame((string)$reviewIds[0], $rows[0]->getReference());
        self::assertSame(self::STORED_ADDRESS, $rows[0]->getIp());
    }

    /**
     * @return void
     */
    public function testAReviewTheFormItselfRefusesJournalsNothingWhileTheNextOneDoes(): void
    {
        $privacy = Consents::save('review_privacy', 'I agree.', null, true, ['review']);

        $this->submit($this->postUri(), ['title' => ''] + $this->review() + self::ticked($privacy));

        $this->assertSessionMessages($this->logicalNot($this->isEmpty()), MessageInterface::TYPE_ERROR);
        self::assertSame([], $this->reviewIds());
        self::assertSame([], $this->journal());

        $this->nextRequest();
        $this->reviewSession()->unsFormData();
        foreach (['current_product', 'product'] as $key) {
            Container::get(Registry::class)->unregister($key);
        }
        $this->submit($this->postUri(), $this->review() + self::ticked($privacy));

        self::assertCount(1, $this->reviewIds());
        self::assertCount(1, $this->journal());
    }

    /**
     * @return string
     */
    private function postUri(): string
    {
        return 'review/product/post/id/' . Consents::fixtureId('product');
    }

    /**
     * @return array<string, string>
     */
    private function review(): array
    {
        return ['nickname' => 'Jane', 'title' => 'Great', 'detail' => 'Works well.'];
    }

    /**
     * @return list<int>
     */
    private function reviewIds(): array
    {
        $connection = Container::get(ResourceConnection::class)->getConnection();
        $ids = $connection->fetchCol(
            $connection->select()
                ->from(Container::get(ResourceConnection::class)->getTableName('review'), ['review_id'])
                ->where('entity_pk_value = ?', Consents::fixtureId('product'))
        );

        return array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int)$id : 0, $ids));
    }

    /**
     * @return \Magento\Framework\Session\Generic
     */
    private function reviewSession(): \Magento\Framework\Session\Generic
    {
        $session = $this->_objectManager->get('Magento\Review\Model\Session');
        if (!$session instanceof \Magento\Framework\Session\Generic) {
            throw new \LogicException('The review session is not a generic session.');
        }

        return $session;
    }
}
