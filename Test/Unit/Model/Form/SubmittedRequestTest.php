<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Model\Form;

use Hryvinskyi\PrivacyConsentFrontend\Model\Form\SubmittedRequest;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Only a POST is a submission of a form: a GET of the form's action URL, or a request that is no HTTP request, is
 * left to the form's own handling.
 */
class SubmittedRequestTest extends TestCase
{
    /**
     * @param bool|null $httpPost Whether an HTTP request is a POST; null for a request that is no HTTP request
     * @param bool $expected
     * @return void
     */
    #[DataProvider('requests')]
    public function testOnlyAPostIsASubmission(?bool $httpPost, bool $expected): void
    {
        if ($httpPost === null) {
            $request = $this->createMock(RequestInterface::class);
        } else {
            $request = $this->createMock(HttpRequest::class);
            $request->method('isPost')->willReturn($httpPost);
        }

        self::assertSame($expected, (new SubmittedRequest())->isPost($request));
    }

    /**
     * @return array<string, array{bool|null, bool}>
     */
    public static function requests(): array
    {
        return [
            'a POST' => [true, true],
            'a GET' => [false, false],
            'a request that is no HTTP request' => [null, false],
        ];
    }
}
