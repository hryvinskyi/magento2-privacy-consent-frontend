<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Observer;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\CurrentAction;
use Hryvinskyi\PrivacyConsentFrontend\Model\Journal\SubmissionRecorder;
use Hryvinskyi\PrivacyConsentFrontend\Observer\RecordRegistrationConsent;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ConsentSubjectFactoryFake;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;

/**
 * The consents ticked in the registration form are journaled for the new customer once the account exists, and
 * only when the registration event comes from the registration form's own action.
 */
class RecordRegistrationConsentTest extends TestCase
{
    /**
     * @return void
     */
    public function testTheNewCustomerIsJournaledByIdAndEmailWhenTheRegistrationFormCreatedTheAccount(): void
    {
        $recorder = $this->createMock(SubmissionRecorder::class);
        $recorder->expects(self::once())->method('record')->with(
            'registration',
            self::callback(
                static fn (ConsentSubjectInterface $subject): bool => $subject->getCustomerId() === 41
                    && $subject->getEmail() === 'jane@example.com'
            ),
            null
        );

        $this->observer('customer_account_createpost', $recorder)->execute($this->event(41, 'Jane@Example.com'));
    }

    /**
     * @return void
     */
    public function testARegistrationEventOfAnotherActionJournalsNothing(): void
    {
        $recorder = $this->createMock(SubmissionRecorder::class);
        $recorder->expects(self::never())->method('record');

        $this->observer('customer_account_confirm', $recorder)->execute($this->event(41, 'jane@example.com'));
    }

    /**
     * @param string $fullActionName
     * @param SubmissionRecorder $recorder
     * @return RecordRegistrationConsent
     */
    private function observer(string $fullActionName, SubmissionRecorder $recorder): RecordRegistrationConsent
    {
        $request = $this->createMock(HttpRequest::class);
        $request->method('getFullActionName')->willReturn($fullActionName);

        return new RecordRegistrationConsent(new CurrentAction($request), $recorder, new ConsentSubjectFactoryFake());
    }

    /**
     * @param int $customerId
     * @param string $email
     * @return Observer
     */
    private function event(int $customerId, string $email): Observer
    {
        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getId')->willReturn((string)$customerId);
        $customer->method('getEmail')->willReturn($email);
        $observer = new Observer();
        $observer->setData('event', new Event(['customer' => $customer]));

        return $observer;
    }
}
