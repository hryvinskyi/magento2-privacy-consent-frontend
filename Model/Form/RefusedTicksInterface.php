<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Model\Form;

/**
 * The boxes a person had ticked when the consent check refused their submission, kept for a short time
 *
 * It is the only source of a restored tick. A tick is restored once, and only where the page cannot be cached;
 * remembered ticks expire after a configured number of seconds, and taking them always forgets them.
 *
 * @api
 */
interface RefusedTicksInterface
{
    /**
     * Remember the codes ticked in a refused submission of a form, replacing what was remembered for it
     *
     * @param string $formCode
     * @param list<string> $codes
     * @return void
     */
    public function remember(string $formCode, array $codes): void;

    /**
     * Get the codes remembered for a form and forget them
     *
     * @param string $formCode
     * @return list<string>
     */
    public function takeFor(string $formCode): array;
}
