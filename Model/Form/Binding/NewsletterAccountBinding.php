<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Form\Binding;

use Hryvinskyi\PrivacyConsentFrontend\Model\Form\FormBindingInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\SubmittedRequest;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Phrase;

/**
 * The newsletter page of the customer account
 *
 * The page changes the subscription only when the posted state differs from the stored one, so consents are asked
 * for only when the submission subscribes the signed-in customer: saving with the box still ticked subscribes
 * nobody, and ending a subscription needs no consent. The page's own save swallows every exception, which is why
 * the refusal comes before it runs.
 */
class NewsletterAccountBinding implements FormBindingInterface
{
    public const FORM_CODE = 'newsletter_account';

    /**
     * @param SubmittedRequest $submitted
     * @param Session $session
     * @param CustomerRepositoryInterface $customers
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly SubmittedRequest $submitted,
        private readonly Session $session,
        private readonly CustomerRepositoryInterface $customers,
        private readonly ManagerInterface $messages,
        private readonly RedirectFactory $redirects
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getFormCode(): string
    {
        return self::FORM_CODE;
    }

    /**
     * @inheritDoc
     */
    public function appliesTo(RequestInterface $request): bool
    {
        if (!$this->submitted->isPost($request) || !$request->getParam('is_subscribed', false)) {
            return false;
        }
        $customerId = (int)$this->session->getCustomerId();
        if ($customerId < 1) {
            return false;
        }

        try {
            $customer = $this->customers->getById($customerId);
        } catch (NoSuchEntityException) {
            return false;
        }

        return $customer->getExtensionAttributes()?->getIsSubscribed() !== true;
    }

    /**
     * @inheritDoc
     */
    public function refuse(RequestInterface $request, Phrase $message): ResultInterface
    {
        $this->messages->addErrorMessage($message);

        return $this->redirects->create()->setPath('newsletter/manage');
    }
}
