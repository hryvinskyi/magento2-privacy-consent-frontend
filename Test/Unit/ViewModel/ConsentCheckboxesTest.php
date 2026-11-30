<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\ViewModel;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ShownConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ShownConsentsInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\RefusedTicks;
use Hryvinskyi\PrivacyConsentFrontend\Model\Text\CheckboxText;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ClockFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ConsentConfigFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\DataPersistorFake;
use Hryvinskyi\PrivacyConsentFrontend\ViewModel\ConsentCheckboxes;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A page shows a box ticked only when the page cannot be cached and the form's own consent refusal remembered that
 * tick, and only once: a cached page is served to every visitor, so it never carries one. A store view with
 * consents switched off shows none.
 */
class ConsentCheckboxesTest extends TestCase
{
    private const STORE_ID = 4;

    /**
     * @var RefusedTicks
     */
    private RefusedTicks $refusedTicks;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->refusedTicks = new RefusedTicks(new DataPersistorFake(), new ClockFake(1_800_000_000), 300);
    }

    /**
     * @return void
     */
    public function testACacheablePageRestoresNoTickEvenAfterTheFormWasRefused(): void
    {
        $this->refusedTicks->remember('registration', ['privacy']);

        self::assertSame([], $this->viewModel(true, [self::STORE_ID])->tickedCodes('registration'));
    }

    /**
     * A refusal from a form on a page that can be cached must not leave its ticks waiting for a later page that
     * cannot be: they are taken by the render that did not show them
     *
     * @return void
     */
    public function testTicksRememberedByARefusalAreSpentByTheCacheablePageThatDidNotShowThem(): void
    {
        $this->refusedTicks->remember('newsletter', ['privacy']);
        $this->refusedTicks->remember('contact', ['privacy']);

        $cacheable = $this->viewModel(true, [self::STORE_ID])->tickedCodes('newsletter');
        $later = $this->viewModel(false, [self::STORE_ID]);

        self::assertSame(
            [
                'cacheable render' => [],
                'later page of the same form' => [],
                'later page of another form' => ['privacy'],
            ],
            [
                'cacheable render' => $cacheable,
                'later page of the same form' => $later->tickedCodes('newsletter'),
                'later page of another form' => $later->tickedCodes('contact'),
            ]
        );
    }

    /**
     * @return void
     */
    public function testAnUncacheablePageRestoresTheTicksOfItsFormsRefusalOnce(): void
    {
        $this->refusedTicks->remember('registration', ['privacy', 'marketing']);
        $this->refusedTicks->remember('contact', ['privacy']);
        $viewModel = $this->viewModel(false, [self::STORE_ID]);

        self::assertSame(
            [
                'first render' => ['privacy', 'marketing'],
                'second render' => [],
                'another form' => ['privacy'],
            ],
            [
                'first render' => $viewModel->tickedCodes('registration'),
                'second render' => $viewModel->tickedCodes('registration'),
                'another form' => $viewModel->tickedCodes('contact'),
            ]
        );
    }

    /**
     * @return void
     */
    public function testAStoreViewWithConsentsSwitchedOffShowsNoConsent(): void
    {
        self::assertSame(
            ['switched on' => 1, 'switched off' => 0],
            [
                'switched on' => count($this->viewModel(true, [self::STORE_ID])->forForm('registration')),
                'switched off' => count($this->viewModel(true, [self::STORE_ID + 1])->forForm('registration')),
            ]
        );
    }

    /**
     * The view model in store view 4, whose registration form shows one consent
     *
     * @param bool $cacheable Whether the page's layout can be cached
     * @param list<int> $enabledStoreIds Store views with consents switched on
     * @return ConsentCheckboxes
     */
    private function viewModel(bool $cacheable, array $enabledStoreIds): ConsentCheckboxes
    {
        $shown = $this->createMock(ShownConsentInterface::class);
        $shownConsents = $this->createMock(ShownConsentsInterface::class);
        $shownConsents->method('forForm')->willReturnCallback(
            static fn (string $formCode, int $storeId): array => $formCode === 'registration'
                && $storeId === self::STORE_ID ? [$shown] : []
        );
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn((string)self::STORE_ID);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('isCacheable')->willReturn($cacheable);

        return new ConsentCheckboxes(
            $shownConsents,
            $storeManager,
            new ConsentConfigFake($enabledStoreIds),
            new CheckboxText($this->createMock(Escaper::class), $this->createMock(UrlInterface::class)),
            $layout,
            $this->refusedTicks
        );
    }
}
