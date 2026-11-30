<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Controller\Consents;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;

/**
 * The customer's consents page
 *
 * A visitor who is not signed in is sent to the sign-in page, and returns here after signing in. The check is made
 * here and not by the platform's account marker: that marker's check answers with nothing, which only an action
 * built on the platform's deprecated base class turns back into a response.
 */
class Index implements HttpGetActionInterface
{
    /**
     * @param PageFactory $pages
     * @param Session $customerSession
     * @param ResponseInterface $response
     */
    public function __construct(
        private readonly PageFactory $pages,
        private readonly Session $customerSession,
        private readonly ResponseInterface $response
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

        return $this->pages->create();
    }
}
