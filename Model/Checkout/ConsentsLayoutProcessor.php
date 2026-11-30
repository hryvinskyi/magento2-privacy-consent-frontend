<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Checkout;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ShownConsentInterface;
use Hryvinskyi\PrivacyConsentFrontend\ViewModel\ConsentCheckboxes;
use Magento\Checkout\Block\Checkout\LayoutProcessorInterface;

/**
 * Configures the checkout page's consents component with the consents of the checkout form of the current store
 * view, or takes the component out of the page when the checkout shows none
 *
 * Each consent is configured with its code, the id of the version the page shows (the one the order posts back),
 * whether it is required, its checkbox text as safe HTML, and the message that asks for it. The configuration is
 * the same for every visitor of the store view; it holds nothing of the person checking out. A page whose layout
 * declares no consents component is left as it is.
 */
class ConsentsLayoutProcessor implements LayoutProcessorInterface
{
    /**
     * Name of the component in the place-order area of the payment step
     */
    private const COMPONENT = 'privacy-consents';

    /**
     * Path of the place-order area's children in the checkout page's layout; every payment method's block renders
     * that area above its Place Order button
     */
    private const AREA_PATH = [
        'components', 'checkout', 'children', 'steps', 'children', 'billing-step', 'children', 'payment', 'children',
        'payments-list', 'children', 'before-place-order', 'children',
    ];

    /**
     * @param ConsentCheckboxes $checkboxes
     */
    public function __construct(private readonly ConsentCheckboxes $checkboxes)
    {
    }

    /**
     * @inheritDoc
     *
     * @param array<mixed> $jsLayout
     * @return array<mixed>
     */
    public function process($jsLayout): array
    {
        return $this->withArea($jsLayout, self::AREA_PATH);
    }

    /**
     * The layout node with the place-order area below it configured
     *
     * @param array<mixed> $node
     * @param list<string> $path Keys from the node down to the place-order area's children
     * @return array<mixed>
     */
    private function withArea(array $node, array $path): array
    {
        $key = array_shift($path);
        if ($key === null) {
            return $this->configuredArea($node);
        }
        $child = $node[$key] ?? null;
        if (!is_array($child)) {
            return $node;
        }
        $node[$key] = $this->withArea($child, $path);

        return $node;
    }

    /**
     * The place-order area's children with the consents component configured, or without it
     *
     * @param array<mixed> $area
     * @return array<mixed>
     */
    private function configuredArea(array $area): array
    {
        $component = $area[self::COMPONENT] ?? null;
        if (!is_array($component)) {
            return $area;
        }

        $consents = $this->checkboxes->forForm(CheckoutConsentCheck::FORM_CODE);
        if ($consents === []) {
            unset($area[self::COMPONENT]);

            return $area;
        }

        $config = is_array($component['config'] ?? null) ? $component['config'] : [];
        $config['consents'] = array_map(fn (ShownConsentInterface $shown): array => $this->entry($shown), $consents);
        $component['config'] = $config;
        $area[self::COMPONENT] = $component;

        return $area;
    }

    /**
     * The configuration of one consent box
     *
     * @param ShownConsentInterface $shown
     * @return array{code: string, versionId: int, required: bool, label: string, message: string}
     */
    private function entry(ShownConsentInterface $shown): array
    {
        $consent = $shown->getConsent();

        return [
            'code' => $consent->getCode(),
            'versionId' => $shown->getVersion()->getId(),
            'required' => $consent->isRequired(),
            'label' => $this->checkboxes->label($shown),
            'message' => (string)__('Please accept: %1.', $consent->getTitle()),
        ];
    }
}
