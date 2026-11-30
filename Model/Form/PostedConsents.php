<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Form;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\PostedConsentInterface;
use Hryvinskyi\PrivacyConsentApi\Api\PostedConsentFactoryInterface;
use Magento\Framework\App\RequestInterface;

/**
 * The boxes a storefront form posted: one privacy_consent[<code>]=<shown version id> entry per ticked box
 *
 * An entry whose key cannot be a consent code, whose value is empty, or whose value is not a single value is no box.
 * A value that is not a positive whole number keeps the box with no version id; whether a posted version belongs to
 * its consent is decided when the box is recorded.
 */
class PostedConsents
{
    public const PARAMETER = 'privacy_consent';

    /**
     * @param PostedConsentFactoryInterface $postedConsents
     */
    public function __construct(private readonly PostedConsentFactoryInterface $postedConsents)
    {
    }

    /**
     * Get the ticked boxes of a request, in the order they were posted
     *
     * @param RequestInterface $request
     * @return list<PostedConsentInterface>
     */
    public function boxes(RequestInterface $request): array
    {
        $posted = $request->getParam(self::PARAMETER);
        if (!is_array($posted)) {
            return [];
        }

        $boxes = [];
        foreach ($posted as $code => $value) {
            if (!is_string($code) || preg_match(ConsentInterface::CODE_PATTERN, $code) !== 1 || !is_scalar($value)) {
                continue;
            }
            $value = (string)$value;
            if ($value === '') {
                continue;
            }
            $boxes[] = $this->postedConsents->create($code, $this->versionId($value));
        }

        return $boxes;
    }

    /**
     * Get the codes of the ticked boxes of a request
     *
     * @param RequestInterface $request
     * @return list<string>
     */
    public function codes(RequestInterface $request): array
    {
        return array_map(
            static fn (PostedConsentInterface $box): string => $box->getCode(),
            $this->boxes($request)
        );
    }

    /**
     * Read a posted value as the id of a version: a positive whole number, or none
     *
     * @param string $value
     * @return int|null
     */
    private function versionId(string $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return is_int($id) ? $id : null;
    }
}
