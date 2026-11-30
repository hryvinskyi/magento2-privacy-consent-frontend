<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Observer;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentSubjectFactoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentWithdrawalInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal\ClientAddressInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Newsletter\Model\Subscriber;
use Psr\Log\LoggerInterface;

/**
 * Journals an unsubscribe as the withdrawal of the consents that list the newsletter action
 *
 * Acts when a subscriber is saved with the status changed from subscribed to unsubscribed, wherever that happens:
 * the storefront, the link of an e-mail, the admin or the API. The withdrawal is journaled for the subscriber's
 * address, and also for its customer account when it belongs to one: a subscription made as a guest and linked to an
 * account later was given by the address, and the account never gave it. Each subject gets a record only for what its
 * own latest records say it gave, so the address's record claims nothing about the account. The client address is
 * journaled only for an unsubscribe made in the storefront. Nothing is run besides the journaling, and a failure to
 * journal is logged by class and code only: an unsubscribe never fails because of the journal.
 */
class RecordUnsubscribeWithdrawal implements ObserverInterface
{
    /**
     * @param ConsentSubjectFactoryInterface $subjects
     * @param ConsentWithdrawalInterface $withdrawal
     * @param ClientAddressInterface $clientAddress
     * @param LoggerInterface $logger
     * @param string $withdrawalActionCode The withdrawal action an unsubscribe stands for
     */
    public function __construct(
        private readonly ConsentSubjectFactoryInterface $subjects,
        private readonly ConsentWithdrawalInterface $withdrawal,
        private readonly ClientAddressInterface $clientAddress,
        private readonly LoggerInterface $logger,
        private readonly string $withdrawalActionCode = 'newsletter_unsubscribe'
    ) {
    }

    /**
     * Journal the unsubscribe of the saved subscriber
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $subscriber = $observer->getEvent()->getData('subscriber');
        if (!$subscriber instanceof Subscriber || !$this->isUnsubscribe($subscriber)) {
            return;
        }

        try {
            $subjects = $this->subjectsOf($subscriber);
        } catch (\Throwable $failure) {
            $this->logFailure($failure);
            return;
        }
        $storeId = $this->numberOf($subscriber, 'store_id');
        $clientAddress = $this->clientAddress->ofStorefrontVisitor();
        foreach ($subjects as $subject) {
            $this->journal($subject, $storeId, $clientAddress);
        }
    }

    /**
     * Log a journal failure with its class and code only: the message may hold personal data
     *
     * @param \Throwable $failure
     * @return void
     */
    private function logFailure(\Throwable $failure): void
    {
        $this->logger->error(
            'An unsubscribe could not be journaled as a withdrawal of consent.',
            ['exception' => get_class($failure), 'code' => $failure->getCode()]
        );
    }

    /**
     * Journal the withdrawal for one subject; a failure is logged and never stops the next subject or the save
     *
     * @param ConsentSubjectInterface $subject
     * @param int $storeId
     * @param string|null $clientAddress
     * @return void
     */
    private function journal(ConsentSubjectInterface $subject, int $storeId, ?string $clientAddress): void
    {
        try {
            $this->withdrawal->recordWithdrawnByAction(
                $subject,
                $this->withdrawalActionCode,
                $storeId,
                ConsentWithdrawalInterface::FORM_CODE_UNSUBSCRIBE,
                $clientAddress
            );
        } catch (\Throwable $failure) {
            $this->logFailure($failure);
        }
    }

    /**
     * Whether the subscriber was subscribed when it was loaded and is unsubscribed now
     *
     * @param Subscriber $subscriber
     * @return bool
     */
    private function isUnsubscribe(Subscriber $subscriber): bool
    {
        $before = $subscriber->getOrigData('subscriber_status');

        return (is_numeric($before) ? (int)$before : 0) === Subscriber::STATUS_SUBSCRIBED
            && $this->numberOf($subscriber, 'subscriber_status') === Subscriber::STATUS_UNSUBSCRIBED;
    }

    /**
     * Get the subjects of the subscriber: its customer account when it has one, then its e-mail address alone
     *
     * @param Subscriber $subscriber
     * @return list<ConsentSubjectInterface>
     */
    private function subjectsOf(Subscriber $subscriber): array
    {
        $customerId = $this->numberOf($subscriber, 'customer_id');
        $email = $subscriber->getData('subscriber_email');
        $email = is_string($email) ? $email : '';
        $address = $this->subjects->forGuest($email);

        return $customerId > 0 ? [$this->subjects->forCustomer($customerId, $email), $address] : [$address];
    }

    /**
     * Get a whole number the subscriber holds, 0 when it holds none
     *
     * @param Subscriber $subscriber
     * @param string $key
     * @return int
     */
    private function numberOf(Subscriber $subscriber, string $key): int
    {
        $value = $subscriber->getData($key);

        return is_numeric($value) ? (int)$value : 0;
    }
}
