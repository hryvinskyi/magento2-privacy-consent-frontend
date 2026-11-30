<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Observer;

use Hryvinskyi\PrivacyConsentApi\Api\Exception\MissingConsentException;
use Hryvinskyi\PrivacyConsentApi\Api\RequiredConsentCheckInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\PostedConsents;
use Hryvinskyi\PrivacyConsentFrontend\Observer\RefuseMissingConsent;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ConsentConfigFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\FormBindingFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\PostedConsentFactoryFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\RefusedTicksFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ResultFake;
use Magento\Framework\App\ActionFlag;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Before a form's action runs, a submission that lacks a required consent of the form in the current store view is
 * refused: the action does not run, the posted ticks are remembered for the form, and the form's own refusal is the
 * answer. A request the form does not check, a store view with consents switched off, and a request another check
 * already refused are left alone.
 */
class RefuseMissingConsentTest extends TestCase
{
    private const STORE_ID = 3;
    private const FORM = 'registration';

    /**
     * @var ActionFlag
     */
    private ActionFlag $actionFlag;

    /**
     * @var HttpRequest&MockObject
     */
    private HttpRequest $request;

    /**
     * @var ResponseInterface
     */
    private ResponseInterface $response;

    /**
     * @var RefusedTicksFake
     */
    private RefusedTicksFake $refusedTicks;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $request = $this->createMock(HttpRequest::class);
        $request->method('getRouteName')->willReturn('customer');
        $request->method('getControllerName')->willReturn('account');
        $request->method('getActionName')->willReturn('createpost');
        $this->request = $request;
        $this->actionFlag = new ActionFlag($request);
        $this->response = $this->createMock(ResponseInterface::class);
        $this->refusedTicks = new RefusedTicksFake();
    }

    /**
     * @return void
     */
    public function testASubmissionWithoutARequiredConsentIsRefusedAndItsTicksAreRemembered(): void
    {
        $binding = $this->binding(true);
        $this->post(['marketing' => '5']);

        $this->observer($binding, [self::STORE_ID], true)->execute($this->event());

        self::assertTrue($this->actionIsStopped(), 'The action does not run.');
        self::assertSame(['Please accept: Privacy policy.'], $binding->refusals);
        self::assertSame([$this->response], $binding->result->renderedInto, 'The refusal is the answer.');
        self::assertSame([self::FORM => ['marketing']], $this->refusedTicks->remembered);
    }

    /**
     * A form whose refusal returns to a page the store may cache must not park ticks in the session: the page that
     * would take them is served from the cache, and a later page would show them to someone else's request
     *
     * @return void
     */
    public function testAFormThatDoesNotRememberTicksIsStillRefusedAndRemembersNone(): void
    {
        $binding = $this->binding(true);
        $this->post(['marketing' => '5']);

        $this->observer($binding, [self::STORE_ID], false)->execute($this->event());

        self::assertTrue($this->actionIsStopped(), 'The action does not run.');
        self::assertSame([$this->response], $binding->result->renderedInto, 'The refusal is the answer.');
        self::assertSame([], $this->refusedTicks->remembered);
    }

    /**
     * @return void
     */
    public function testASubmissionWithEveryRequiredConsentReachesTheAction(): void
    {
        $binding = $this->binding(true);
        $this->post(['privacy' => '7']);

        $this->observer($binding, [self::STORE_ID])->execute($this->event());

        $this->assertLeftAlone($binding);
    }

    /**
     * @return void
     */
    public function testARequestTheFormDoesNotCheckIsLeftAlone(): void
    {
        $binding = $this->binding(false);
        $this->post([]);

        $this->observer($binding, [self::STORE_ID])->execute($this->event());

        $this->assertLeftAlone($binding);
    }

    /**
     * @return void
     */
    public function testAStoreViewWithConsentsSwitchedOffIsLeftAlone(): void
    {
        $binding = $this->binding(true);
        $this->post([]);

        $this->observer($binding, [self::STORE_ID + 1])->execute($this->event());

        $this->assertLeftAlone($binding);
    }

    /**
     * @return void
     */
    public function testARequestAnotherCheckAlreadyRefusedGetsNoSecondRefusal(): void
    {
        $binding = $this->binding(true);
        $this->post([]);
        $this->actionFlag->set('', ActionInterface::FLAG_NO_DISPATCH, '1');

        $this->observer($binding, [self::STORE_ID])->execute($this->event());

        self::assertSame([], $binding->refusals);
        self::assertSame([], $binding->result->renderedInto);
        self::assertSame([], $this->refusedTicks->remembered);
    }

    /**
     * Whether the front controller skips the action, which it decides by the flag's truth
     *
     * @return bool
     */
    private function actionIsStopped(): bool
    {
        return (bool)$this->actionFlag->get('', ActionInterface::FLAG_NO_DISPATCH);
    }

    /**
     * Nothing was refused: the action runs and nothing is remembered
     *
     * @param FormBindingFake $binding
     * @return void
     */
    private function assertLeftAlone(FormBindingFake $binding): void
    {
        self::assertFalse($this->actionIsStopped());
        self::assertSame([], $binding->refusals);
        self::assertSame([], $binding->result->renderedInto);
        self::assertSame([], $this->refusedTicks->remembered);
    }

    /**
     * The registration form, checking the request or not
     *
     * @param bool $applies
     * @return FormBindingFake
     */
    private function binding(bool $applies): FormBindingFake
    {
        return new FormBindingFake(self::FORM, $applies, new ResultFake());
    }

    /**
     * Make the request post the given consent entries
     *
     * @param array<string, string> $consents
     * @return void
     */
    private function post(array $consents): void
    {
        $this->request->method('getParam')->willReturnCallback(
            static fn (string $key, mixed $default = null): mixed => $key === 'privacy_consent' ? $consents : $default
        );
    }

    /**
     * The observer for the registration form, whose required consent is "privacy" (titled "Privacy policy") in
     * the current store view
     *
     * @param FormBindingFake $binding
     * @param list<int> $enabledStoreIds Store views with consents switched on
     * @param bool $rememberTicks Whether the form's refusal remembers the posted ticks
     * @return RefuseMissingConsent
     */
    private function observer(
        FormBindingFake $binding,
        array $enabledStoreIds,
        bool $rememberTicks = false
    ): RefuseMissingConsent {
        $check = $this->createMock(RequiredConsentCheckInterface::class);
        $check->method('assertAccepted')->willReturnCallback(
            static function (string $formCode, int $storeId, array $ticked): void {
                if ($formCode === self::FORM && $storeId === self::STORE_ID && !in_array('privacy', $ticked, true)) {
                    throw new MissingConsentException(['Privacy policy']);
                }
            }
        );
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn((string)self::STORE_ID);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        return new RefuseMissingConsent(
            $binding,
            $check,
            new PostedConsents(new PostedConsentFactoryFake()),
            $storeManager,
            new ConsentConfigFake($enabledStoreIds),
            $this->refusedTicks,
            $this->actionFlag,
            $this->response,
            rememberTicks: $rememberTicks
        );
    }

    /**
     * The predispatch event of the form's controller, as the front controller dispatches it
     *
     * @return Observer
     */
    private function event(): Observer
    {
        $data = ['controller_action' => $this->createMock(ActionInterface::class), 'request' => $this->request];

        return new Observer(['event' => new Event($data)] + $data);
    }
}
