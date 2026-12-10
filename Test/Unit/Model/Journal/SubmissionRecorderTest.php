<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Model\Journal;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubmissionInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\PostedConsents;
use Hryvinskyi\PrivacyConsentFrontend\Model\Journal\SubmissionRecorder;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\ConsentConfigFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\PostedConsentFactoryFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\RecorderFake;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\SubmissionFactoryFake;
use Magento\Framework\App\RequestInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * After a form's action succeeded, the boxes ticked in the request are handed to the journal with the form, the
 * store view, the subject, the reference and the store's visitor address — once per form in a request. The form's
 * action has already succeeded, so a journal failure never reaches it: it is logged without the person's data. A
 * store view with consents switched off records nothing.
 */
class SubmissionRecorderTest extends TestCase
{
    private const STORE_ID = 2;
    private const ADDRESS = '203.0.113.77';

    /**
     * @var ConsentSubjectInterface
     */
    private ConsentSubjectInterface $subject;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->subject = $this->createMock(ConsentSubjectInterface::class);
        $this->logger = new LoggerFake();
    }

    /**
     * @return void
     */
    public function testTheTickedBoxesAreJournaledOnceForEachFormOfARequest(): void
    {
        $recorder = new RecorderFake();
        $submissionRecorder = $this->submissionRecorder($recorder, [self::STORE_ID]);

        $submissionRecorder->record('registration', $this->subject, null);
        $submissionRecorder->record('registration', $this->subject, null);
        $submissionRecorder->record('newsletter', $this->subject, 'subscriber 9');

        self::assertSame(
            [
                [
                    'form' => 'registration',
                    'store' => self::STORE_ID,
                    'boxes' => ['privacy' => 7, 'marketing' => null],
                    'reference' => null,
                    'address' => self::ADDRESS,
                ],
                [
                    'form' => 'newsletter',
                    'store' => self::STORE_ID,
                    'boxes' => ['privacy' => 7, 'marketing' => null],
                    'reference' => 'subscriber 9',
                    'address' => self::ADDRESS,
                ],
            ],
            array_map(
                fn (ConsentSubmissionInterface $submission): array => $this->summary($submission),
                $recorder->submissions
            )
        );
        self::assertSame($this->subject, $recorder->submissions[0]->getSubject());
    }

    /**
     * @return void
     */
    public function testAFailingJournalIsLoggedWithoutThePersonsDataAndNeverReachesTheForm(): void
    {
        $failure = new \RuntimeException('Duplicate entry jane@example.com from ' . self::ADDRESS, 1062);
        $submissionRecorder = $this->submissionRecorder(new RecorderFake($failure), [self::STORE_ID]);

        $submissionRecorder->record('registration', $this->subject, null);

        self::assertCount(1, $this->logger->entries);
        self::assertSame(
            ['form' => 'registration', 'exception' => \RuntimeException::class, 'code' => 1062],
            $this->logger->entries[0]['context']
        );
        $logged = json_encode($this->logger->entries, JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('example.com', $logged);
        self::assertStringNotContainsString('203.0.113', $logged);
    }

    /**
     * @return void
     */
    public function testAStoreViewWithConsentsSwitchedOffJournalsNothing(): void
    {
        $recorder = new RecorderFake();

        $this->submissionRecorder($recorder, [self::STORE_ID + 1])->record('registration', $this->subject, null);

        self::assertSame([], $recorder->submissions);
    }

    /**
     * What a submission holds, apart from its subject
     *
     * @param ConsentSubmissionInterface $submission
     * @return array{form: string, store: int, boxes: array<string, int|null>, reference: string|null,
     *     address: string|null}
     */
    private function summary(ConsentSubmissionInterface $submission): array
    {
        $boxes = [];
        foreach ($submission->getPostedConsents() as $box) {
            $boxes[$box->getCode()] = $box->getVersionId();
        }

        return [
            'form' => $submission->getFormCode(),
            'store' => $submission->getStoreId(),
            'boxes' => $boxes,
            'reference' => $submission->getReference(),
            'address' => $submission->getClientAddress(),
        ];
    }

    /**
     * The recorder in a request that ticked "privacy" (showing version 7) and "marketing" (with no version id),
     * from the client 203.0.113.77, in store view 2
     *
     * @param RecorderFake $recorder
     * @param list<int> $enabledStoreIds Store views with consents switched on
     * @return SubmissionRecorder
     */
    private function submissionRecorder(RecorderFake $recorder, array $enabledStoreIds): SubmissionRecorder
    {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn (string $key, mixed $default = null): mixed => $key === 'privacy_consent'
                ? ['privacy' => '7', 'marketing' => 'on']
                : $default
        );
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn((string)self::STORE_ID);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $clientAddress = $this->createMock(ClientAddressInterface::class);
        $clientAddress->method('current')->willReturn(self::ADDRESS);

        return new SubmissionRecorder(
            new PostedConsents(new PostedConsentFactoryFake()),
            $request,
            $storeManager,
            $clientAddress,
            new ConsentConfigFake($enabledStoreIds),
            new SubmissionFactoryFake(),
            $recorder,
            $this->logger
        );
    }
}
