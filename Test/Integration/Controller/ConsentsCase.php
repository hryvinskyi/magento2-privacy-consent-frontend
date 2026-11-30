<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Controller;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Givens;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Response\Http as HttpResponse;

/**
 * Base of the tests of the customer's consents page: customers made by data fixtures, signed in through the
 * customer session, with consents they gave earlier
 */
abstract class ConsentsCase extends FormControllerCase
{
    /**
     * Sign the customer a data fixture made in
     *
     * @param string $fixtureName
     * @return int The customer's id
     */
    protected function signIn(string $fixtureName = 'customer'): int
    {
        $customerId = Consents::fixtureId($fixtureName);
        Container::get(Session::class)->loginById($customerId);

        return $customerId;
    }

    /**
     * Journal a consent as given by a customer through a form, without a request
     *
     * @param ConsentInterface $consent
     * @param int $customerId
     * @param string $formCode
     * @return void
     */
    protected function give(ConsentInterface $consent, int $customerId, string $formCode): void
    {
        $email = Container::get(CustomerRepositoryInterface::class)->getById($customerId)->getEmail();
        Givens::byCustomer($consent, $customerId, $email, $formCode);
    }

    /**
     * The table of the consents page as the customer reads it: each row's cells by column, keyed by the consent's
     * title, in page order; the withdraw form of a row is its action, consent code and form key, or null when the
     * row has none
     *
     * @return array<string, array{state: string, version: string, form: string, date: string,
     *     withdraw: array{action: string, consent: string, form_key: string}|null}>
     */
    protected function rows(): array
    {
        $response = $this->getResponse();
        if (!$response instanceof HttpResponse) {
            throw new \LogicException('The test application has no HTTP response.');
        }
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($response->getBody());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($document);

        $rows = [];
        $nodes = $xpath->query('//table[contains(@class, "privacy-consents")]/tbody/tr');
        foreach ($nodes === false ? [] : $nodes as $row) {
            if (!$row instanceof \DOMElement) {
                continue;
            }
            $rows[$this->text($xpath, $row, 'consent')] = [
                'state' => $this->text($xpath, $row, 'state'),
                'version' => $this->text($xpath, $row, 'version'),
                'form' => $this->text($xpath, $row, 'form'),
                'date' => $this->text($xpath, $row, 'date'),
                'withdraw' => $this->withdrawForm($xpath, $row),
            ];
        }

        return $rows;
    }

    /**
     * The whitespace-normalised text of a row's cell in a column
     *
     * @param \DOMXPath $xpath
     * @param \DOMElement $row
     * @param string $column
     * @return string
     */
    private function text(\DOMXPath $xpath, \DOMElement $row, string $column): string
    {
        $nodes = $xpath->query('.//td[contains(@class, "col ' . $column . '")]', $row);
        $node = $nodes === false ? null : $nodes->item(0);

        return $node instanceof \DOMElement ? trim((string)preg_replace('/\s+/', ' ', $node->textContent)) : '';
    }

    /**
     * @param \DOMXPath $xpath
     * @param \DOMElement $row
     * @return array{action: string, consent: string, form_key: string}|null
     */
    private function withdrawForm(\DOMXPath $xpath, \DOMElement $row): ?array
    {
        $forms = $xpath->query('.//form', $row);
        $form = $forms === false ? null : $forms->item(0);
        if (!$form instanceof \DOMElement) {
            return null;
        }
        $value = static function (string $name) use ($xpath, $form): string {
            $inputs = $xpath->query('.//input[@name="' . $name . '"]', $form);
            $input = $inputs === false ? null : $inputs->item(0);

            return $input instanceof \DOMElement ? $input->getAttribute('value') : '';
        };

        return [
            'action' => $form->getAttribute('action'),
            'consent' => $value('consent'),
            'form_key' => $value('form_key'),
        ];
    }
}
