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
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Phrase;

/**
 * The customer registration form: a submission without a required consent goes back to the form with the entered
 * values, as the form itself does when it refuses an account
 */
class RegistrationBinding implements FormBindingInterface
{
    public const FORM_CODE = 'registration';

    /**
     * @param SubmittedRequest $submitted
     * @param Session $session
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly SubmittedRequest $submitted,
        private readonly Session $session,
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
        return $this->submitted->isPost($request);
    }

    /**
     * @inheritDoc
     */
    public function refuse(RequestInterface $request, Phrase $message): ResultInterface
    {
        $this->messages->addErrorMessage($message);
        $this->session->setCustomerFormData($this->submitted->values($request));

        return $this->redirects->create()->setPath('customer/account/create', ['_secure' => true]);
    }
}
