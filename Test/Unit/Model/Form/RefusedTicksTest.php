<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Model\Form;

use Hryvinskyi\PrivacyConsentFrontend\Model\Form\RefusedTicks;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ClockFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\DataPersistorFake;
use PHPUnit\Framework\TestCase;

/**
 * The ticks a refusal remembered are given back once, to the form they were remembered for, and only within the
 * lifetime the module is configured with: a tick that nobody asked for in that time is gone.
 */
class RefusedTicksTest extends TestCase
{
    private const LIFETIME = 300;
    private const FORM = 'registration';

    /**
     * @var DataPersistorFake
     */
    private DataPersistorFake $persistor;

    /**
     * @var ClockFake
     */
    private ClockFake $clock;

    /**
     * @var RefusedTicks
     */
    private RefusedTicks $ticks;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->persistor = new DataPersistorFake();
        $this->clock = new ClockFake(1_800_000_000);
        $this->ticks = new RefusedTicks($this->persistor, $this->clock, self::LIFETIME);
    }

    /**
     * The last second of the lifetime still counts: the ticks are older only from the next second on
     *
     * @return void
     */
    public function testTicksAskedForWithinTheLifetimeAreGivenBackOnce(): void
    {
        $this->ticks->remember(self::FORM, ['privacy', 'marketing']);
        $this->clock->now += self::LIFETIME;

        self::assertSame(['privacy', 'marketing'], $this->ticks->takeFor(self::FORM));
        self::assertSame([], $this->ticks->takeFor(self::FORM), 'Taking clears them.');
    }

    /**
     * @return void
     */
    public function testTicksOlderThanTheLifetimeAreGivenBackAsNothingAndStillCleared(): void
    {
        $this->ticks->remember(self::FORM, ['privacy']);
        $this->clock->now += self::LIFETIME + 1;

        self::assertSame([], $this->ticks->takeFor(self::FORM));
        self::assertSame([], $this->persistor->values, 'An expired entry does not stay in the session.');
    }

    /**
     * @return void
     */
    public function testTicksAreGivenBackOnlyToTheFormTheyWereRememberedFor(): void
    {
        $this->ticks->remember(self::FORM, ['privacy']);

        self::assertSame([], $this->ticks->takeFor('contact'));
        self::assertSame(['privacy'], $this->ticks->takeFor(self::FORM));
    }
}
