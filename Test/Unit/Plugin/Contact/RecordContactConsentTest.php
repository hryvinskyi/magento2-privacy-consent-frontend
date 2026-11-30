<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Plugin\Contact;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\CurrentAction;
use Hryvinskyi\PrivacyConsentFrontend\Model\Journal\SubmissionRecorder;
use Hryvinskyi\PrivacyConsentFrontend\Plugin\Contact\RecordContactConsent;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ConsentSubjectFactoryFake;
use Magento\Contact\Model\MailInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Request\Http as HttpRequest;
use PHPUnit\Framework\TestCase;

/**
 * The consents ticked in the contact form are journaled once the message was sent, and only for the contact form's
 * own action. A message whose e-mail cannot name a subject is still journaled, as an anonymous row, and never
 * fails the visitor's request after the mail went out.
 */
class RecordContactConsentTest extends TestCase
{
    /**
     * @return void
     */
    public function testAMessageWhoseEmailCannotNameASubjectIsJournaledAsAnAnonymousRow(): void
    {
        $recorder = $this->createMock(SubmissionRecorder::class);
        $recorder->expects(self::once())->method('record')->with(
            'contact',
            self::callback(static fn (ConsentSubjectInterface $subject): bool => $subject->isAnonymous()),
            null
        );

        $this->plugin('contact_index_post', str_repeat('a', 250) . '@example.com', $recorder)
            ->afterSend($this->createMock(MailInterface::class), null);
    }

    /**
     * @return void
     */
    public function testAMailSentByAnotherActionJournalsNothing(): void
    {
        $recorder = $this->createMock(SubmissionRecorder::class);
        $recorder->expects(self::never())->method('record');

        $this->plugin('sendfriend_product_send', 'jane@example.com', $recorder)
            ->afterSend($this->createMock(MailInterface::class), null);
    }

    /**
     * @param string $fullActionName
     * @param string $email The e-mail the request posted
     * @param SubmissionRecorder $recorder
     * @return RecordContactConsent
     */
    private function plugin(string $fullActionName, string $email, SubmissionRecorder $recorder): RecordContactConsent
    {
        $request = $this->createMock(HttpRequest::class);
        $request->method('getFullActionName')->willReturn($fullActionName);
        $request->method('getParam')->willReturnCallback(
            static fn (string $key): mixed => $key === 'email' ? $email : null
        );

        return new RecordContactConsent(
            new CurrentAction($request),
            $request,
            $this->createMock(Session::class),
            $recorder,
            new ConsentSubjectFactoryFake()
        );
    }
}
