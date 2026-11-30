<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Model\Form\Binding;

use Hryvinskyi\PrivacyConsentFrontend\Model\Form\Binding\NewsletterAccountBinding;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\SubmittedRequest;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerExtensionInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The customer account newsletter form asks for its consents only when the submission would subscribe the signed-in
 * customer: saving the page with the subscription box still ticked subscribes nobody and must not be refused, and
 * neither must ending a subscription.
 */
class NewsletterAccountBindingTest extends TestCase
{
    /**
     * @param bool $isPost
     * @param string|null $ticked The posted subscription value, null when the box was not posted
     * @param int|null $customerId The signed-in customer
     * @param string $customer What the customer repository holds
     * @param bool $expected
     * @return void
     */
    #[DataProvider('submissions')]
    public function testOnlyASubmissionThatWouldSubscribeTheSignedInCustomerIsChecked(
        bool $isPost,
        ?string $ticked,
        ?int $customerId,
        string $customer,
        bool $expected
    ): void {
        $request = $this->createMock(HttpRequest::class);
        $request->method('isPost')->willReturn($isPost);
        $request->method('getParam')->willReturnCallback(
            static fn (string $name, mixed $default = null): mixed => $name === 'is_subscribed' ? ($ticked ?? $default)
                : $default
        );
        $session = $this->createMock(Session::class);
        $session->method('getCustomerId')->willReturn($customerId);

        $binding = new NewsletterAccountBinding(
            new SubmittedRequest(),
            $session,
            $this->customers($customer),
            $this->createMock(ManagerInterface::class),
            $this->createMock(RedirectFactory::class)
        );

        self::assertSame($expected, $binding->appliesTo($request));
    }

    /**
     * @return array<string, array{bool, string|null, int|null, string, bool}>
     */
    public static function submissions(): array
    {
        return [
            // The one case that subscribes
            'ticked, not subscribed yet' => [true, '1', 7, 'not subscribed', true],
            // The state is unknown, which the account page treats as not subscribed
            'ticked, no subscription state' => [true, '1', 7, 'no state', true],
            'ticked, already subscribed' => [true, '1', 7, 'subscribed', false],
            'box not posted: unsubscribing' => [true, null, 7, 'subscribed', false],
            'not a post' => [false, '1', 7, 'not subscribed', false],
            'nobody signed in' => [true, '1', null, 'not subscribed', false],
            'customer no longer exists' => [true, '1', 7, 'unreadable', false],
        ];
    }

    /**
     * @param string $state
     * @return CustomerRepositoryInterface
     */
    private function customers(string $state): CustomerRepositoryInterface
    {
        $repository = $this->createMock(CustomerRepositoryInterface::class);
        if ($state === 'unreadable') {
            $repository->method('getById')->willThrowException(new NoSuchEntityException());

            return $repository;
        }
        $extension = $this->createMock(CustomerExtensionInterface::class);
        $extension->method('getIsSubscribed')->willReturn(match ($state) {
            'subscribed' => true,
            'not subscribed' => false,
            default => null,
        });
        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getExtensionAttributes')->willReturn($extension);
        $repository->method('getById')->willReturn($customer);

        return $repository;
    }
}
