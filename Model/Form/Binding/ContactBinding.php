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
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Phrase;

/**
 * The contact form: a submission without a required consent goes back to the form with the entered values, kept
 * the way the form keeps them when it refuses a message
 */
class ContactBinding implements FormBindingInterface
{
    public const FORM_CODE = 'contact';

    /**
     * @param SubmittedRequest $submitted
     * @param DataPersistorInterface $dataPersistor
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly SubmittedRequest $submitted,
        private readonly DataPersistorInterface $dataPersistor,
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
        $this->dataPersistor->set('contact_us', $request->getParams());

        return $this->redirects->create()->setPath('contact/index');
    }
}
