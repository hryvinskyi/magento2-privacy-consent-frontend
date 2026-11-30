<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Template;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentVersionInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ShownConsentInterface;
use Hryvinskyi\PrivacyConsentFrontend\Block\ConsentCheckboxes;
use Hryvinskyi\PrivacyConsentFrontend\ViewModel\ConsentCheckboxes as ConsentCheckboxesViewModel;
use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;
use Magento\Framework\Escaper;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Framework\Translate\InlineInterface;
use Magento\Framework\ZendEscaper;
use PHPUnit\Framework\TestCase;

/**
 * The checkbox template prints one box per consent the form shows: it posts privacy_consent[<code>] with the id of
 * the version printed, carries the element id the form code and the consent code make, joins the form the block
 * names, and marks a required box for the client-side check, with its hidden message. A box is ticked only when
 * the view model restores that tick. The validation script is requested once, as an external deferred file. A form
 * that shows no consent prints and requests nothing.
 */
class CheckboxesTemplateTest extends TestCase
{
    private const TEMPLATE = '/view/frontend/templates/checkboxes.phtml';
    private const SCRIPT = 'Hryvinskyi_PrivacyConsentFrontend::js/privacy-consent.js';

    /**
     * @var RecordingAssetRenderer
     */
    private RecordingAssetRenderer $renderer;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->renderer = new RecordingAssetRenderer();
    }

    /**
     * @return void
     */
    public function testEachShownConsentIsABoxPostingItsVersionAndJoiningTheNamedForm(): void
    {
        $html = $this->render($this->viewModel([]), 'newsletter', 'newsletter-validate-detail');
        $page = $this->parse($html);

        self::assertSame(
            [
                [
                    'type' => 'checkbox',
                    'name' => 'privacy_consent[privacy]',
                    'value' => '12',
                    'id' => 'privacy-consent-newsletter-privacy',
                    'form' => 'newsletter-validate-detail',
                    'required' => '1',
                    'checked' => false,
                ],
                [
                    'type' => 'checkbox',
                    'name' => 'privacy_consent[marketing]',
                    'value' => '30',
                    'id' => 'privacy-consent-newsletter-marketing',
                    'form' => 'newsletter-validate-detail',
                    'required' => null,
                    'checked' => false,
                ],
            ],
            $this->boxes($page)
        );
        self::assertSame(
            [
                'privacy-consent-newsletter-privacy' => 'Label of privacy',
                'privacy-consent-newsletter-marketing' => 'Label of marketing',
            ],
            $this->labels($page)
        );
        $message = $this->element($page, 'privacy-consent-newsletter-privacy-error');
        self::assertTrue($message->hasAttribute('hidden'));
        self::assertNotSame('', trim($message->textContent));
        self::assertSame(
            'privacy-consent-newsletter-privacy-error',
            $this->element($page, 'privacy-consent-newsletter-privacy')->getAttribute('aria-describedby')
        );
        self::assertCount(1, $this->query($page, '//*[@hidden]'), 'Only the required box has a message.');

        self::assertCount(1, $this->renderer->calls);
        self::assertSame(self::SCRIPT, $this->renderer->calls[0]['fileId']);
        self::assertSame(AssetRendererInterface::RENDER_EXTERNAL, $this->renderer->calls[0]['renderType']);
        self::assertSame(AssetRendererInterface::LOAD_DEFER, $this->renderer->calls[0]['loadStrategy']);
        self::assertFalse($this->renderer->calls[0]['preload']);
        self::assertCount(1, $this->query($page, '//script[@data-marker-file-id]'));
    }

    /**
     * @return void
     */
    public function testABoxIsTickedOnlyWhenItsTickIsRestored(): void
    {
        $boxes = $this->boxes($this->parse($this->render($this->viewModel(['marketing']), 'contact', null)));

        self::assertSame(
            ['privacy-consent-contact-privacy' => false, 'privacy-consent-contact-marketing' => true],
            array_column($boxes, 'checked', 'id')
        );
    }

    /**
     * @return void
     */
    public function testABlockNamingNoFormPrintsBoxesWithoutTheFormAttribute(): void
    {
        $boxes = $this->boxes($this->parse($this->render($this->viewModel([]), 'contact', null)));

        self::assertSame([null, null], array_column($boxes, 'form'));
    }

    /**
     * @return void
     */
    public function testAFormThatShowsNoConsentPrintsAndRequestsNothing(): void
    {
        $viewModel = $this->createMock(ConsentCheckboxesViewModel::class);
        $viewModel->method('forForm')->willReturn([]);

        self::assertSame('', trim($this->render($viewModel, 'contact', null)));
        self::assertSame([], $this->renderer->calls);
    }

    /**
     * A view model whose forms show a required consent "privacy" at version 12 and an optional "marketing" at
     * version 30, labelled by code, restoring the given ticks
     *
     * @param list<string> $ticked
     * @return ConsentCheckboxesViewModel
     */
    private function viewModel(array $ticked): ConsentCheckboxesViewModel
    {
        $viewModel = $this->createMock(ConsentCheckboxesViewModel::class);
        $viewModel->method('forForm')->willReturn(
            [$this->shown('privacy', 12, true), $this->shown('marketing', 30, false)]
        );
        $viewModel->method('label')->willReturnCallback(
            static fn (ShownConsentInterface $shown): string => 'Label of <i>'
                . $shown->getConsent()->getCode() . '</i>'
        );
        $viewModel->method('tickedCodes')->willReturn($ticked);

        return $viewModel;
    }

    /**
     * A consent shown at its current version
     *
     * @param string $code
     * @param int $versionId
     * @param bool $required
     * @return ShownConsentInterface
     */
    private function shown(string $code, int $versionId, bool $required): ShownConsentInterface
    {
        $consent = $this->createMock(ConsentInterface::class);
        $consent->method('getCode')->willReturn($code);
        $consent->method('isRequired')->willReturn($required);
        $version = $this->createMock(ConsentVersionInterface::class);
        $version->method('getId')->willReturn($versionId);
        $version->method('isRequired')->willReturn($required);
        $shown = $this->createMock(ShownConsentInterface::class);
        $shown->method('getConsent')->willReturn($consent);
        $shown->method('getVersion')->willReturn($version);

        return $shown;
    }

    /**
     * Render the template as the checkbox block does
     *
     * @param ConsentCheckboxesViewModel $viewModel
     * @param string $formCode
     * @param string|null $formId
     * @return string Printed HTML
     */
    private function render(ConsentCheckboxesViewModel $viewModel, string $formCode, ?string $formId): string
    {
        $arguments = ['view_model' => $viewModel, 'asset_renderer' => $this->renderer];
        $block = $this->createMock(ConsentCheckboxes::class);
        $block->method('getData')->willReturnCallback(
            static fn (string $key = ''): mixed => $arguments[$key] ?? null
        );
        $block->method('getFormCode')->willReturn($formCode);
        $block->method('getFormId')->willReturn($formId);
        $escaper = $this->escaper();

        $render = static function (string $file, ConsentCheckboxes $block, Escaper $escaper): void {
            include $file;
        };

        ob_start();
        try {
            $render(dirname(__DIR__, 3) . self::TEMPLATE, $block, $escaper);
        } finally {
            $html = ob_get_clean();
        }

        return is_string($html) ? $html : '';
    }

    /**
     * The printed checkboxes, in document order
     *
     * @param \DOMXPath $page
     * @return list<array{type: string, name: string, value: string, id: string, form: string|null,
     *     required: string|null, checked: bool}>
     */
    private function boxes(\DOMXPath $page): array
    {
        $boxes = [];
        foreach ($this->query($page, '//input') as $input) {
            $boxes[] = [
                'type' => $input->getAttribute('type'),
                'name' => $input->getAttribute('name'),
                'value' => $input->getAttribute('value'),
                'id' => $input->getAttribute('id'),
                'form' => $input->hasAttribute('form') ? $input->getAttribute('form') : null,
                'required' => $input->hasAttribute('data-privacy-consent-required')
                    ? $input->getAttribute('data-privacy-consent-required')
                    : null,
                'checked' => $input->hasAttribute('checked'),
            ];
        }

        return $boxes;
    }

    /**
     * The text of each label, by the element id it is for
     *
     * @param \DOMXPath $page
     * @return array<string, string>
     */
    private function labels(\DOMXPath $page): array
    {
        $labels = [];
        foreach ($this->query($page, '//label') as $label) {
            $labels[$label->getAttribute('for')] = trim($label->textContent);
        }

        return $labels;
    }

    /**
     * The element with an id
     *
     * @param \DOMXPath $page
     * @param string $id
     * @return \DOMElement
     */
    private function element(\DOMXPath $page, string $id): \DOMElement
    {
        $elements = $this->query($page, '//*[@id="' . $id . '"]');
        self::assertCount(1, $elements);

        return $elements[0];
    }

    /**
     * The elements an XPath expression finds
     *
     * @param \DOMXPath $page
     * @param string $expression
     * @return list<\DOMElement>
     */
    private function query(\DOMXPath $page, string $expression): array
    {
        $elements = [];
        $nodes = $page->query($expression);
        foreach ($nodes === false ? [] : $nodes as $node) {
            if ($node instanceof \DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    /**
     * Parse printed HTML into a document
     *
     * @param string $html
     * @return \DOMXPath
     */
    private function parse(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>'
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new \DOMXPath($document);
    }

    /**
     * A real escaper with inline translation off
     *
     * @return Escaper
     */
    private function escaper(): Escaper
    {
        $translateInline = $this->createMock(InlineInterface::class);
        $translateInline->method('isAllowed')->willReturn(false);
        $objectManager = new ObjectManager($this);
        $escaper = $objectManager->getObject(Escaper::class);
        self::assertInstanceOf(Escaper::class, $escaper);
        $objectManager->setBackwardCompatibleProperty($escaper, 'escaper', new ZendEscaper());
        $objectManager->setBackwardCompatibleProperty($escaper, 'translateInline', $translateInline);

        return $escaper;
    }
}
