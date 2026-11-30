<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Controller\Consents;

use Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal\AccountWithdrawal;
use Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal\ReturnUrl;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;

/**
 * Withdraws a consent the signed-in customer picked on the consents page, then returns them to where they were
 *
 * The platform checks the form key of this POST. A visitor who is not signed in is sent to the sign-in page, by a
 * check made here for the reason the consents page gives.
 */
class Withdraw implements HttpPostActionInterface
{
    /**
     * @param RequestInterface $request
     * @param ResponseInterface $response
     * @param Session $customerSession
     * @param AccountWithdrawal $withdrawal
     * @param ReturnUrl $returnUrl
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly ResponseInterface $response,
        private readonly Session $customerSession,
        private readonly AccountWithdrawal $withdrawal,
        private readonly ReturnUrl $returnUrl,
        private readonly ManagerInterface $messages,
        private readonly RedirectFactory $redirects
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResponseInterface|ResultInterface
    {
        if (!$this->customerSession->authenticate()) {
            return $this->response;
        }
        $consentCode = $this->request->getParam('consent');
        try {
            $this->messages->addSuccessMessage(
                $this->withdrawal->withdraw(is_string($consentCode) ? $consentCode : '')
            );
        } catch (LocalizedException $refusal) {
            $this->messages->addErrorMessage(__($refusal->getRawMessage(), $refusal->getParameters()));
        }

        return $this->redirects->create()->setUrl($this->returnUrl->get());
    }
}
