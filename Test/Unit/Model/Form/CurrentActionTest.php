<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Model\Form;

use Hryvinskyi\PrivacyConsentFrontend\Model\Form\CurrentAction;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The current action is named the way the framework names the events of an action: by route, controller and action
 * in lower case, whatever letter case the visitor's URL used. A request that is no HTTP request runs no known action.
 */
class CurrentActionTest extends TestCase
{
    /**
     * @param string|null $requested Full action name the request was routed with; null for no HTTP request
     * @param bool $expected
     * @return void
     */
    #[DataProvider('requests')]
    public function testAnActionIsRecognisedWhateverTheLetterCaseOfTheRequestedUrl(
        ?string $requested,
        bool $expected
    ): void {
        if ($requested === null) {
            $request = $this->createMock(RequestInterface::class);
        } else {
            $request = $this->createMock(HttpRequest::class);
            $request->method('getFullActionName')->willReturn($requested);
        }

        self::assertSame($expected, (new CurrentAction($request))->isFullName('customer_account_createpost'));
    }

    /**
     * @return array<string, array{string|null, bool}>
     */
    public static function requests(): array
    {
        return [
            'the same name' => ['customer_account_createpost', true],
            'another letter case' => ['customer_account_createPost', true],
            'another action' => ['customer_account_confirm', false],
            'no HTTP request' => [null, false],
        ];
    }
}
