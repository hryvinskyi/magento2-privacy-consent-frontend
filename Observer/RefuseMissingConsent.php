<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Observer;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentConfigInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Exception\MissingConsentException;
use Hryvinskyi\PrivacyConsentApi\Api\RequiredConsentCheckInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\FormBindingInterface;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\PostedConsents;
use Hryvinskyi\PrivacyConsentFrontend\Model\Form\RefusedTicksInterface;
use Magento\Framework\App\ActionFlag;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Refuses a submission of a form that lacks a required consent of the form, before the form's action runs
 *
 * Listens to the predispatch event of the form's controller. A refused request does not reach the action: the
 * posted ticks are remembered for the form when it returns the visitor to a page the store does not cache, and the
 * form's own refusal is rendered into the response. A request the form does not check, a store view with consents
 * switched off, and a request another check already refused (one refusal per request) are left alone. Each form
 * wires one virtual type of this observer with its binding.
 */
class RefuseMissingConsent implements ObserverInterface
{
    /**
     * @param FormBindingInterface $binding The form this observer checks
     * @param RequiredConsentCheckInterface $check
     * @param PostedConsents $posted
     * @param StoreManagerInterface $storeManager
     * @param ConsentConfigInterface $config
     * @param RefusedTicksInterface $refusedTicks
     * @param ActionFlag $actionFlag
     * @param ResponseInterface $response The response the front controller returns when the action does not run
     * @param bool $rememberTicks Whether the form's refusal returns to a page the store does not cache, so the
     *     posted ticks are kept for the page that prints the boxes again; a form on a cached page keeps none
     */
    public function __construct(
        private readonly FormBindingInterface $binding,
        private readonly RequiredConsentCheckInterface $check,
        private readonly PostedConsents $posted,
        private readonly StoreManagerInterface $storeManager,
        private readonly ConsentConfigInterface $config,
        private readonly RefusedTicksInterface $refusedTicks,
        private readonly ActionFlag $actionFlag,
        private readonly ResponseInterface $response,
        private readonly bool $rememberTicks = false
    ) {
    }

    /**
     * Refuse the submission when a required consent of the form is not ticked
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        if ($this->actionFlag->get('', ActionInterface::FLAG_NO_DISPATCH)) {
            return;
        }
        $request = $observer->getEvent()->getData('request');
        if (!$request instanceof RequestInterface) {
            return;
        }
        $storeId = (int)$this->storeManager->getStore()->getId();
        if (!$this->config->isEnabled($storeId) || !$this->binding->appliesTo($request)) {
            return;
        }

        $formCode = $this->binding->getFormCode();
        $codes = $this->posted->codes($request);
        try {
            $this->check->assertAccepted($formCode, $storeId, $codes);
        } catch (MissingConsentException $refusal) {
            if ($this->rememberTicks) {
                $this->refusedTicks->remember($formCode, $codes);
            }
            $this->actionFlag->set('', ActionInterface::FLAG_NO_DISPATCH, '1');
            $message = __($refusal->getRawMessage(), $refusal->getParameters());
            $this->binding->refuse($request, $message)->renderResult($this->response);
        }
    }
}
