<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Withdrawal;

use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Url\HostChecker;
use Magento\Framework\UrlInterface;

/**
 * Where a customer goes after a withdrawal: back to the page they came from when it belongs to this store, and to
 * the consents page otherwise
 *
 * The platform answers a missing or foreign referring page with the store's home page, so the home page counts as
 * no referring page. Another page may show the consents block, which is why the way back is not fixed.
 */
class ReturnUrl
{
    public const CONSENTS_PATH = 'privacyconsent/consents';

    /**
     * @param RedirectInterface $redirect
     * @param HostChecker $hostChecker
     * @param UrlInterface $url
     */
    public function __construct(
        private readonly RedirectInterface $redirect,
        private readonly HostChecker $hostChecker,
        private readonly UrlInterface $url
    ) {
    }

    /**
     * Get the address to send the customer to
     *
     * @return string
     */
    public function get(): string
    {
        $referer = $this->redirect->getRefererUrl();
        $homePage = $this->url->getBaseUrl();
        if ($referer !== $homePage && $this->hostChecker->isOwnOrigin($referer)) {
            return $referer;
        }

        return $this->url->getUrl(self::CONSENTS_PATH);
    }
}
