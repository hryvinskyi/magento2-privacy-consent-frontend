<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Controller;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentFrontend\Block\ConsentCheckboxes;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\RefusedTicksInterface;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\CheckboxLayout;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Container;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * The registration form through the real controller: a required consent that is not ticked stops the account from
 * being created and brings the customer back to the form with the input; ticked consents are journaled once the
 * account exists, and only the ones the registration form shows.
 */
#[AppIsolation(true), DbIsolation(true)]
class RegistrationConsentTest extends FormControllerCase
{
    private const EMAIL = 'consent.registration@example.com';
    private const TAKEN_EMAIL = 'consent.taken@example.com';

    /**
     * @return void
     */
    public function testARegistrationWithoutTheRequiredBoxCreatesNoAccountAndKeepsTheInput(): void
    {
        Consents::save('reg_privacy', 'I agree.', null, true, ['registration'], 0, null, 'Privacy Policy');

        $this->submit('customer/account/createPost', $this->account());

        $this->assertRedirect($this->stringEndsWith('customer/account/create/'));
        $this->assertSessionMessages(
            $this->containsEqual('Please accept: Privacy Policy.'),
            MessageInterface::TYPE_ERROR
        );
        $formData = Container::get(Session::class)->getCustomerFormData();
        self::assertIsArray($formData);
        self::assertSame(self::EMAIL, $formData['email'] ?? null);
        self::assertFalse($this->accountExists(self::EMAIL));
        self::assertSame([], $this->journal());
    }

    /**
     * @return void
     */
    public function testARegistrationWithTheRequiredBoxCreatesTheAccountAndJournalsTheConsent(): void
    {
        $privacy = Consents::save('reg_privacy', 'I agree.', null, true);

        $this->submit('customer/account/createPost', $this->account() + self::ticked($privacy));

        self::assertTrue($this->accountExists(self::EMAIL));
        $customerId = (int)Container::get(CustomerRepositoryInterface::class)->get(self::EMAIL)->getId();
        $rows = $this->journal();
        self::assertCount(1, $rows);
        self::assertSame(ConsentAction::Given, $rows[0]->getAction());
        self::assertSame('reg_privacy', $rows[0]->getConsentCode());
        self::assertSame(Consents::currentVersionId($privacy), $rows[0]->getVersionId());
        self::assertSame('registration', $rows[0]->getFormCode());
        self::assertSame(Consents::defaultStoreId(), $rows[0]->getStoreId());
        self::assertSame($customerId, $rows[0]->getCustomerId());
        self::assertSame(self::EMAIL, $rows[0]->getEmail());
        self::assertSame(self::STORED_ADDRESS, $rows[0]->getIp());
    }

    /**
     * @return void
     */
    public function testARegistrationTheFormItselfRefusesJournalsNothingWhileTheNextOneDoes(): void
    {
        $privacy = Consents::save('reg_privacy', 'I agree.', null, true);

        $this->submit(
            'customer/account/createPost',
            ['password_confirmation' => 'another password'] + $this->account() + self::ticked($privacy)
        );

        $this->assertRedirect($this->stringEndsWith('customer/account/create/'));
        self::assertFalse($this->accountExists(self::EMAIL));
        self::assertSame([], $this->journal());

        $this->nextRequest();
        $this->submit('customer/account/createPost', $this->account() + self::ticked($privacy));

        $rows = $this->journal();
        self::assertCount(1, $rows);
        self::assertSame(self::EMAIL, $rows[0]->getEmail());
    }

    /**
     * @return void
     */
    #[DataFixture(CustomerFixture::class, ['email' => self::TAKEN_EMAIL])]
    public function testARegistrationOfAnEmailThatAlreadyHasAnAccountJournalsNothing(): void
    {
        $privacy = Consents::save('reg_privacy', 'I agree.', null, true);

        $this->submit(
            'customer/account/createPost',
            ['email' => self::TAKEN_EMAIL] + $this->account() + self::ticked($privacy)
        );

        $this->assertRedirect($this->stringEndsWith('customer/account/create/'));
        $this->assertSessionMessages($this->logicalNot($this->isEmpty()), MessageInterface::TYPE_ERROR);
        self::assertSame([], $this->journal());
    }

    /**
     * @return void
     */
    public function testABoxOfAConsentTheFormDoesNotShowIsIgnoredAndNeverJournaled(): void
    {
        $privacy = Consents::save('reg_privacy', 'I agree.', null, true);
        $contactOnly = Consents::save('contact_only', 'Reply to me.', null, false, ['contact']);

        $this->submit('customer/account/createPost', $this->account() + self::ticked($privacy, $contactOnly));

        self::assertTrue($this->accountExists(self::EMAIL));
        self::assertSame(['reg_privacy'], array_map(fn ($row): string => $row->getConsentCode(), $this->journal()));
    }

    /**
     * The ticks of a refused submission come back on the form only while the page cannot be cached
     *
     * @return void
     */
    public function testARefusedTickComesBackCheckedOnlyWhenTheFormPageCannotBeCached(): void
    {
        Consents::save('reg_privacy', 'I agree.', null, true, ['registration'], 1, null, 'Privacy Policy');
        $marketing = Consents::save('reg_marketing', 'Send news.', null, false, ['registration'], 2);

        $this->submit('customer/account/createPost', $this->account() + self::ticked($marketing));
        $this->assertRedirect($this->stringEndsWith('customer/account/create/'));

        $layout = CheckboxLayout::build(['default', 'customer_account_create'], 'registration');
        $block = $layout->getBlock('privacy.consent.registration');
        self::assertInstanceOf(ConsentCheckboxes::class, $block, 'The registration page holds the checkboxes.');
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($block->toHtml());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $boxes = (new \DOMXPath($document))->query('//input[@name="privacy_consent[reg_marketing]"]');
        self::assertNotFalse($boxes);
        self::assertSame(1, $boxes->length, 'The registration form shows the consent.');
        $box = $boxes->item(0);
        self::assertInstanceOf(\DOMElement::class, $box);
        self::assertSame(!$layout->isCacheable(), $box->hasAttribute('checked'));
        self::assertSame((string)Consents::currentVersionId($marketing), $box->getAttribute('value'));
    }

    /**
     * The registration form returns the visitor to a page the store does not cache, so its refusal keeps the ticks
     * for the page that prints the boxes again
     *
     * @return void
     */
    public function testARefusedRegistrationRemembersItsTicksForTheFormToShowAgain(): void
    {
        Consents::save('reg_privacy', 'I agree.', null, true, ['registration'], 1, null, 'Privacy Policy');
        $marketing = Consents::save('reg_marketing', 'Send news.', null, false, ['registration'], 2);

        $this->submit('customer/account/createPost', $this->account() + self::ticked($marketing));

        self::assertSame(['reg_marketing'], Container::get(RefusedTicksInterface::class)->takeFor('registration'));
    }

    /**
     * @return array<string, string>
     */
    private function account(): array
    {
        return [
            'firstname' => 'Jane',
            'lastname' => 'Doe',
            'email' => self::EMAIL,
            'password' => '_Password1',
            'password_confirmation' => '_Password1',
        ];
    }

    /**
     * @param string $email
     * @return bool
     */
    private function accountExists(string $email): bool
    {
        try {
            Container::get(CustomerRepositoryInterface::class)->get($email);

            return true;
        } catch (NoSuchEntityException) {
            return false;
        }
    }
}
