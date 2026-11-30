<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Template;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentRecordInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\CustomerConsentStateInterface;
use Hryvinskyi\PrivacyConsentFrontend\ViewModel\CustomerConsents;
use Magento\Framework\Escaper;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Framework\Translate\InlineInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\ZendEscaper;
use PHPUnit\Framework\TestCase;

/**
 * The consents template prints a row for each consent with its state; a customer with no consent to list is told so
 * instead of being shown an empty table.
 */
class ConsentsTemplateTest extends TestCase
{
    private const TEMPLATE = '/view/frontend/templates/consents.phtml';

    /**
     * @return void
     */
    public function testEachConsentIsPrintedWithItsStateInItsRow(): void
    {
        $page = $this->parse($this->render($this->viewModel(['Order mails', 'Account mails'])));

        self::assertSame(
            ['Order mails' => 'Given', 'Account mails' => 'Given'],
            $this->cellsByTitle($page, 'state')
        );
    }

    /**
     * @return void
     */
    public function testACustomerWithNoConsentToListIsToldSoInsteadOfAnEmptyTable(): void
    {
        $page = $this->parse($this->render($this->viewModel([])));

        self::assertCount(0, $this->query($page, '//table'));
        $messages = $this->query($page, '//*[contains(@class, "message")]');
        self::assertCount(1, $messages);
        self::assertSame('You have not given any consent yet.', trim($messages[0]->textContent));
    }

    /**
     * A view model listing one state, "Given", for each title
     *
     * @param list<string> $titles
     * @return CustomerConsents
     */
    private function viewModel(array $titles): CustomerConsents
    {
        $states = [];
        foreach ($titles as $title) {
            $consent = $this->createMock(ConsentInterface::class);
            $consent->method('getTitle')->willReturn($title);
            $consent->method('getCode')->willReturn(strtolower(str_replace(' ', '_', $title)));
            $record = $this->createMock(ConsentRecordInterface::class);
            $record->method('getFormCode')->willReturn('registration');
            $record->method('getCreatedAt')->willReturn(new \DateTimeImmutable('2026-01-15 10:00:00'));
            $state = $this->createMock(CustomerConsentStateInterface::class);
            $state->method('getConsent')->willReturn($consent);
            $state->method('getLatestRecord')->willReturn($record);
            $state->method('getVersionNumber')->willReturn(2);
            $state->method('canWithdraw')->willReturn(false);
            $states[$title] = $state;
        }

        $viewModel = $this->createMock(CustomerConsents::class);
        $viewModel->method('forCurrentCustomer')->willReturn(array_values($states));
        $viewModel->method('stateLabel')->willReturn(__('Given'));
        $viewModel->method('formLabel')->willReturn('Customer registration');
        $viewModel->method('formatDate')->willReturn('1/15/26, 10:00 AM');
        $viewModel->method('withdrawUrl')->willReturn('https://shop.test/privacyconsent/consents/withdraw');
        $viewModel->method('formKey')->willReturn('key');

        return $viewModel;
    }

    /**
     * Render the template as the block does
     *
     * @param CustomerConsents $viewModel
     * @return string Printed HTML
     */
    private function render(CustomerConsents $viewModel): string
    {
        $arguments = ['view_model' => $viewModel];
        $block = $this->createMock(Template::class);
        $block->method('getData')->willReturnCallback(
            static fn (string $key = ''): mixed => $arguments[$key] ?? null
        );
        $escaper = $this->escaper();

        $render = static function (string $file, Template $block, Escaper $escaper): void {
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
     * The text of a column's cell in each row, by the row's consent title
     *
     * @param \DOMXPath $page
     * @param string $column Part of the column's class
     * @return array<string, string>
     */
    private function cellsByTitle(\DOMXPath $page, string $column): array
    {
        $cells = [];
        foreach ($this->query($page, '//tbody/tr') as $row) {
            $title = $this->cell($page, $row, 'consent');
            $cells[$title] = $this->cell($page, $row, $column);
        }

        return $cells;
    }

    /**
     * The whitespace-normalised text of a row's cell
     *
     * @param \DOMXPath $page
     * @param \DOMElement $row
     * @param string $column
     * @return string
     */
    private function cell(\DOMXPath $page, \DOMElement $row, string $column): string
    {
        $nodes = $page->query('.//td[contains(concat(" ", normalize-space(@class), " "), " ' . $column . ' ")]', $row);
        $node = $nodes === false ? null : $nodes->item(0);

        return $node instanceof \DOMElement ? trim((string)preg_replace('/\s+/', ' ', $node->textContent)) : '';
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
