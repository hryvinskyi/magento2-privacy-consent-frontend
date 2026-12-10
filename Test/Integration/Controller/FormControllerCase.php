<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Controller;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentRecordInterface;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Journal;
use Laminas\Stdlib\Parameters;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\TestFramework\Request as TestRequest;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * Base of the tests that submit a storefront form through its real controller and read the consent journal
 */
abstract class FormControllerCase extends AbstractController
{
    protected const CLIENT_ADDRESS = '203.0.113.77';
    protected const STORED_ADDRESS = '203.0.113.0';

    /**
     * Dispatch a POST as the browser sends it, from the test client address
     *
     * @param string $uri
     * @param array<string, mixed> $values
     * @return void
     */
    protected function submit(string $uri, array $values): void
    {
        $this->comeFromClientAddress()->setMethod(HttpRequest::METHOD_POST)->setPostValue($values);
        $this->dispatch($uri);
    }

    /**
     * Make the next request come from the test client address
     *
     * @return TestRequest The request
     */
    protected function comeFromClientAddress(): TestRequest
    {
        $request = $this->getRequest();
        if (!$request instanceof TestRequest) {
            throw new \LogicException('The test application has no test request.');
        }
        $current = $request->getServer();
        $server = $current instanceof Parameters ? $current->toArray() : [];
        $server['REMOTE_ADDR'] = self::CLIENT_ADDRESS;
        $request->setServer(new Parameters($server));
        // A fixture may already have asked for the address, and the services keep the first answer they computed
        $this->_objectManager->removeSharedInstance(RemoteAddress::class);
        $this->_objectManager->removeSharedInstance(ClientAddressInterface::class, true);

        return $request;
    }

    /**
     * Start the next request of the same test: a new request and an empty response, the session and the database
     * as they are
     *
     * @return void
     */
    protected function nextRequest(): void
    {
        $this->resetRequest();
        $response = $this->getResponse();
        if (!$response instanceof HttpResponse) {
            throw new \LogicException('The test application has no HTTP response.');
        }
        $response->clearBody();
        $response->clearHeaders();
        $response->setHttpResponseCode(200);
    }

    /**
     * The `privacy_consent` request parameter of a form whose boxes for the given consents are ticked, each posting
     * the id of the version the form showed
     *
     * @param ConsentInterface ...$consents
     * @return array{privacy_consent: array<string, string>}
     */
    protected static function ticked(ConsentInterface ...$consents): array
    {
        $boxes = [];
        foreach ($consents as $consent) {
            $boxes[$consent->getCode()] = (string)Consents::currentVersionId($consent);
        }

        return ['privacy_consent' => $boxes];
    }

    /**
     * The journal rows written so far
     *
     * @return list<ConsentRecordInterface>
     */
    protected function journal(): array
    {
        return Journal::rows();
    }
}
