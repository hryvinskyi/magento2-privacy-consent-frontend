<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\ViewModel;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentWithdrawalInterface;
use Hryvinskyi\PrivacyConsentApi\Api\CustomerConsentsInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentRecordInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\CustomerConsentStateInterface;
use Hryvinskyi\PrivacyConsentApi\Api\FormListInterface;
use Hryvinskyi\PrivacyConsentApi\Api\FormProviderInterface;
use Hryvinskyi\PrivacyConsentFrontend\ViewModel\CustomerConsents;
use Magento\Customer\Model\Session;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * What the consents page says about the signed-in customer's consents: a signed-out visitor is shown none, each
 * state reads in words, and a form is named by its label (a withdrawal on this page by "My account", an unknown
 * code by itself).
 */
class CustomerConsentsTest extends TestCase
{
    private const CUSTOMER_ID = 41;
    private const STORE_ID = 3;

    /**
     * @return void
     */
    public function testASignedInCustomerIsShownTheirStatesInTheCurrentStoreViewAndAVisitorNone(): void
    {
        $state = $this->createMock(CustomerConsentStateInterface::class);
        $service = $this->createMock(CustomerConsentsInterface::class);
        $service->method('forCustomer')->willReturnCallback(
            static fn (int $customerId, int $storeId): array => $customerId === self::CUSTOMER_ID
                && $storeId === self::STORE_ID ? [$state] : []
        );

        self::assertSame(
            ['signed in' => [$state], 'signed out' => []],
            [
                'signed in' => $this->viewModel(self::CUSTOMER_ID, $service)->forCurrentCustomer(),
                'signed out' => $this->viewModel(0, $service)->forCurrentCustomer(),
            ]
        );
    }

    /**
     * @param ConsentAction|null $action The latest record's action, null for no record
     * @param string $expected
     * @return void
     * @dataProvider stateWords
     */
    public function testEachStateReadsInWords(?ConsentAction $action, string $expected): void
    {
        self::assertSame($expected, (string)$this->viewModel()->stateLabel($this->state($action)));
    }

    /**
     * @return array<string, array{ConsentAction|null, string}>
     */
    public static function stateWords(): array
    {
        return [
            'given' => [ConsentAction::Given, 'Given'],
            'withdrawn' => [ConsentAction::Withdrawn, 'Withdrawn'],
            'never given or withdrawn' => [null, 'Not given'],
        ];
    }

    /**
     * @return void
     */
    public function testAFormIsNamedByItsLabelAWithdrawalOnThisPageByMyAccountAndAnUnknownCodeByItself(): void
    {
        $viewModel = $this->viewModel();

        self::assertSame(
            [
                'a form of the store' => 'Customer registration',
                'a withdrawal on this page' => 'My account',
                'a code no form has' => 'unsubscribe',
            ],
            [
                'a form of the store' => $viewModel->formLabel('registration'),
                'a withdrawal on this page' => $viewModel->formLabel(ConsentWithdrawalInterface::FORM_CODE_ACCOUNT),
                'a code no form has' => $viewModel->formLabel('unsubscribe'),
            ]
        );
    }

    /**
     * A state whose latest record has the action, or no record
     *
     * @param ConsentAction|null $action
     * @return CustomerConsentStateInterface
     */
    private function state(?ConsentAction $action): CustomerConsentStateInterface
    {
        $record = null;
        if ($action !== null) {
            $record = $this->createMock(ConsentRecordInterface::class);
            $record->method('getAction')->willReturn($action);
        }
        $state = $this->createMock(CustomerConsentStateInterface::class);
        $state->method('getLatestRecord')->willReturn($record);

        return $state;
    }

    /**
     * The view model in store view 3, for the customer with the id (0: nobody signed in), over a form list holding
     * the registration form
     *
     * @param int $customerId
     * @param CustomerConsentsInterface|null $service
     * @return CustomerConsents
     */
    private function viewModel(
        int $customerId = self::CUSTOMER_ID,
        ?CustomerConsentsInterface $service = null
    ): CustomerConsents {
        $session = $this->createMock(Session::class);
        $session->method('getCustomerId')->willReturn($customerId === 0 ? null : $customerId);
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn((string)self::STORE_ID);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $registration = $this->createMock(FormProviderInterface::class);
        $registration->method('getLabel')->willReturn(__('Customer registration'));
        $forms = $this->createMock(FormListInterface::class);
        $forms->method('getAll')->willReturn(['registration' => $registration]);

        return new CustomerConsents(
            $service ?? $this->createMock(CustomerConsentsInterface::class),
            $storeManager,
            $session,
            $forms,
            $this->createMock(TimezoneInterface::class),
            $this->createMock(UrlInterface::class),
            $this->createMock(FormKey::class)
        );
    }
}
