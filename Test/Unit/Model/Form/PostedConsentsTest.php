<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Model\Form;

use Hryvinskyi\PrivacyConsentFrontend\Model\Form\PostedConsents;
use Hryvinskyi\PrivacyConsentFrontend\Test\Unit\Fake\PostedConsentFactoryFake;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A form posts one `privacy_consent[<code>]=<shown version id>` entry per ticked box. Each entry whose key can be a
 * consent code is a ticked box; its version id is kept only when the value is a positive whole number, and the
 * recorder decides later whether that version belongs to the consent.
 */
class PostedConsentsTest extends TestCase
{
    /**
     * @param mixed $posted The request's privacy_consent parameter
     * @param array<string, int|null> $expected Ticked boxes, code => version id
     * @return void
     */
    #[DataProvider('postedValues')]
    public function testEachEntryWhoseKeyCanBeAConsentCodeIsATickedBox(mixed $posted, array $expected): void
    {
        $postedConsents = new PostedConsents(new PostedConsentFactoryFake());
        $request = $this->request($posted);

        $boxes = [];
        foreach ($postedConsents->boxes($request) as $box) {
            $boxes[$box->getCode()] = $box->getVersionId();
        }

        self::assertSame($expected, $boxes);
        self::assertSame(array_keys($expected), $postedConsents->codes($request));
    }

    /**
     * @return array<string, array{mixed, array<string, int|null>}>
     */
    public static function postedValues(): array
    {
        $longest = 'a' . str_repeat('b', 63);

        return [
            'boxes posting the ids of the versions they showed' => [
                ['privacy' => '12', 'marketing' => '1'],
                ['privacy' => 12, 'marketing' => 1],
            ],
            'the longest code a consent can have' => [[$longest => '3'], [$longest => 3]],
            'a key one character longer than any code' => [[$longest . 'c' => '3'], []],
            'a key that does not start with a lower-case letter' => [['1privacy' => '3', 'Privacy' => '3'], []],
            'a key holding a character no code holds' => [['privacy-policy' => '3'], []],
            'a key ending in a line break' => [["privacy\n" => '3'], []],
            'the value zero' => [['privacy' => '0'], ['privacy' => null]],
            'a value that is not a whole number' => [['privacy' => 'on'], ['privacy' => null]],
            'an empty value' => [['privacy' => ''], []],
            'a nested value' => [['privacy' => ['12']], []],
            'no consent parameter' => [null, []],
            'a consent parameter that is not a list of boxes' => ['privacy', []],
        ];
    }

    /**
     * A request whose privacy_consent parameter holds the given value
     *
     * @param mixed $posted
     * @return RequestInterface
     */
    private function request(mixed $posted): RequestInterface
    {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn (string $key, mixed $default = null): mixed => $key === 'privacy_consent' ? $posted : $default
        );

        return $request;
    }
}
