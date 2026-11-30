<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentFrontend\Model\Form\FormBindingInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Phrase;

/**
 * A form that checks the requests it is told to, and records every refusal with the message it was given
 */
class FormBindingFake implements FormBindingInterface
{
    /**
     * @var list<string> Message of each refusal, rendered
     */
    public array $refusals = [];

    /**
     * @param string $formCode
     * @param bool $applies Whether the form checks the request
     * @param ResultFake $result What a refusal answers
     */
    public function __construct(
        private readonly string $formCode,
        private readonly bool $applies,
        public readonly ResultFake $result
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getFormCode(): string
    {
        return $this->formCode;
    }

    /**
     * @inheritDoc
     */
    public function appliesTo(RequestInterface $request): bool
    {
        return $this->applies;
    }

    /**
     * @inheritDoc
     */
    public function refuse(RequestInterface $request, Phrase $message): ResultInterface
    {
        $this->refusals[] = $message->render();

        return $this->result;
    }
}
