<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Journal;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentConfigInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentRecorderInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentSubmissionFactoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentSubjectInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\PostedConsents;
use Magento\Framework\App\RequestInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Journals the boxes ticked in the current request once a form's action has succeeded
 *
 * The submission is built from the request's ticked boxes (each with the version id it showed), the current store
 * view and the store's visitor address of the request. A form is journaled at most once per request. The form's
 * action has already succeeded, so nothing here reaches its caller: a failure is logged with its class and code
 * only, never with the person's e-mail or address. Nothing is journaled when no box was ticked or consents are
 * switched off in the store view.
 */
class SubmissionRecorder
{
    /**
     * @var array<string, true> Forms already journaled in this request
     */
    private array $journaled = [];

    /**
     * @param PostedConsents $posted
     * @param RequestInterface $request
     * @param StoreManagerInterface $storeManager
     * @param ClientAddressInterface $clientAddress The store's visitor address of the request
     * @param ConsentConfigInterface $config
     * @param ConsentSubmissionFactoryInterface $submissions
     * @param ConsentRecorderInterface $recorder
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly PostedConsents $posted,
        private readonly RequestInterface $request,
        private readonly StoreManagerInterface $storeManager,
        private readonly ClientAddressInterface $clientAddress,
        private readonly ConsentConfigInterface $config,
        private readonly ConsentSubmissionFactoryInterface $submissions,
        private readonly ConsentRecorderInterface $recorder,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Journal the boxes the current request ticked in a form, for the person who submitted it
     *
     * @param string $formCode
     * @param ConsentSubjectInterface $subject
     * @param string|null $reference What was submitted (a review id, an order increment id), or null
     * @return void
     */
    public function record(string $formCode, ConsentSubjectInterface $subject, ?string $reference): void
    {
        if (isset($this->journaled[$formCode])) {
            return;
        }

        try {
            $boxes = $this->posted->boxes($this->request);
            $storeId = (int)$this->storeManager->getStore()->getId();
            if ($boxes === [] || !$this->config->isEnabled($storeId)) {
                return;
            }
            $this->journaled[$formCode] = true;
            $address = $this->clientAddress->current();
            $this->recorder->recordGiven($this->submissions->create(
                $formCode,
                $storeId,
                $subject,
                $boxes,
                $reference,
                $address !== '' ? $address : null
            ));
        } catch (\Throwable $failure) {
            $this->logger->error(
                'The consents ticked in a submitted form could not be journaled.',
                ['form' => $formCode, 'exception' => get_class($failure), 'code' => $failure->getCode()]
            );
        }
    }
}
