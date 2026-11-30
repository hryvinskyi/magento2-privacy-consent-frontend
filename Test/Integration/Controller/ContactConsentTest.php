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
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Mail\Template\TransportBuilderMock;

/**
 * The contact form through the real controller: a required consent that is not ticked stops the message from being
 * sent and brings the visitor back to the form with the input; ticked consents are journaled once the message was
 * sent, for the signed-in customer when there is one.
 */
#[AppIsolation(true), DbIsolation(true)]
class ContactConsentTest extends FormControllerCase
{
    private const EMAIL = 'consent.contact@example.com';

    /**
     * @return void
     */
    public function testAMessageWithoutTheRequiredBoxIsNotSentAndTheInputIsKept(): void
    {
        Consents::save('contact_privacy', 'I agree.', null, true, ['contact'], 0, null, 'Privacy Policy');

        $this->submit('contact/index/post', $this->message());

        $this->assertRedirect($this->stringContains('contact/index'));
        $this->assertSessionMessages(
            $this->containsEqual('Please accept: Privacy Policy.'),
            MessageInterface::TYPE_ERROR
        );
        $kept = Container::get(DataPersistorInterface::class)->get('contact_us');
        self::assertIsArray($kept);
        self::assertSame(self::EMAIL, $kept['email'] ?? null);
        self::assertNull(Container::get(TransportBuilderMock::class)->getSentMessage());
        self::assertSame([], $this->journal());
    }

    /**
     * @return void
     */
    public function testAGuestMessageWithTheRequiredBoxIsSentAndJournaledByItsEmail(): void
    {
        $privacy = Consents::save('contact_privacy', 'I agree.', null, true, ['contact']);

        $this->submit('contact/index/post', $this->message() + self::ticked($privacy));

        self::assertNotNull(Container::get(TransportBuilderMock::class)->getSentMessage());
        $rows = $this->journal();
        self::assertCount(1, $rows);
        self::assertSame(ConsentAction::Given, $rows[0]->getAction());
        self::assertSame('contact_privacy', $rows[0]->getConsentCode());
        self::assertSame(Consents::currentVersionId($privacy), $rows[0]->getVersionId());
        self::assertSame('contact', $rows[0]->getFormCode());
        self::assertSame(Consents::defaultStoreId(), $rows[0]->getStoreId());
        self::assertNull($rows[0]->getCustomerId());
        self::assertSame(self::EMAIL, $rows[0]->getEmail());
        self::assertSame(self::STORED_ADDRESS, $rows[0]->getIp());
    }

    /**
     * @return void
     */
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testASignedInCustomersMessageIsJournaledWithTheCustomersId(): void
    {
        $privacy = Consents::save('contact_privacy', 'I agree.', null, true, ['contact']);
        $customerId = Consents::fixtureId('customer');
        Container::get(Session::class)->loginById($customerId);

        $this->submit('contact/index/post', $this->message() + self::ticked($privacy));

        $rows = $this->journal();
        self::assertCount(1, $rows);
        self::assertSame($customerId, $rows[0]->getCustomerId());
        self::assertSame(self::EMAIL, $rows[0]->getEmail());
    }

    /**
     * @return void
     */
    public function testAMessageTheFormItselfRefusesJournalsNothingWhileTheNextOneDoes(): void
    {
        $privacy = Consents::save('contact_privacy', 'I agree.', null, true, ['contact']);

        $this->submit('contact/index/post', ['email' => 'not-an-email'] + $this->message() + self::ticked($privacy));

        $this->assertSessionMessages(
            $this->containsEqual('The email address is invalid. Verify the email address and try again.'),
            MessageInterface::TYPE_ERROR
        );
        self::assertNull(Container::get(TransportBuilderMock::class)->getSentMessage());
        self::assertSame([], $this->journal());

        $this->nextRequest();
        $this->submit('contact/index/post', $this->message() + self::ticked($privacy));

        self::assertCount(1, $this->journal());
    }

    /**
     * @return array<string, string>
     */
    private function message(): array
    {
        return ['name' => 'Jane Doe', 'email' => self::EMAIL, 'comment' => 'Hello', 'hideit' => ''];
    }
}
