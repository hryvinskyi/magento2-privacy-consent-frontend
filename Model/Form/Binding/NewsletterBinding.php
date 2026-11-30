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
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Phrase;

/**
 * The footer newsletter form: a submission without a required consent goes back to the page it came from, as the
 * form does when it refuses an address. The form is on every page, so there is no input to keep.
 */
class NewsletterBinding implements FormBindingInterface
{
    public const FORM_CODE = 'newsletter';

    /**
     * @param SubmittedRequest $submitted
     * @param RedirectInterface $redirect
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly SubmittedRequest $submitted,
        private readonly RedirectInterface $redirect,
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

        return $this->redirects->create()->setUrl($this->redirect->getRefererUrl());
    }
}
