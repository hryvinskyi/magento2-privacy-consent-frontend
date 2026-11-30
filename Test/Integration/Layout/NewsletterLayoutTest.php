<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Layout;

use Hryvinskyi\PrivacyConsentFrontend\Block\ConsentCheckboxes;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\CheckboxLayout;
use Hryvinskyi\PrivacyConsentFrontend\Test\Integration\Fixture\Consents;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The newsletter forms' boxes are placed by the real page layouts: the footer's boxes sit right after the footer
 * form and join it by its id, so a browser submits them with it, and only while the form itself is shown; the
 * account page's boxes are the child its form template prints inside the form.
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class NewsletterLayoutTest extends TestCase
{
    /**
     * @return void
     */
    public function testTheFooterBoxesFollowTheFooterFormAndJoinItById(): void
    {
        Consents::save('foot_privacy', 'I agree.', null, true, ['newsletter'], 1, null, 'Privacy');
        Consents::save('foot_marketing', 'Send me offers.', null, false, ['newsletter'], 2, null, 'Marketing');

        $layout = CheckboxLayout::build(['default'], 'newsletter');

        $block = $layout->getBlock('privacy.consent.newsletter');
        self::assertInstanceOf(ConsentCheckboxes::class, $block);
        $footer = array_values($layout->getChildNames('footer'));
        $position = array_search('form.subscribe', $footer, true);
        self::assertIsInt($position);
        self::assertSame('privacy.consent.newsletter', $footer[$position + 1] ?? null);
        $inputs = $this->inputs($block->toHtml());
        self::assertCount(2, $inputs);
        foreach ($inputs as $input) {
            self::assertStringContainsString('form="newsletter-validate-detail"', $input);
        }
    }

    /**
     * With the newsletter switched off the footer form is not printed, and the boxes that would join it go with it
     *
     * @return void
     */
    #[Config('newsletter/general/active', 0, ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheFooterBoxesAreNotPlacedWhileTheNewsletterIsOff(): void
    {
        Consents::save('foot_privacy', 'I agree.', null, true, ['newsletter']);

        $layout = CheckboxLayout::build(['default'], 'newsletter');

        // The block this test adds shows the consent is there to be placed; the footer's own placement is what
        // the page layout withholds together with the form
        self::assertInstanceOf(ConsentCheckboxes::class, $layout->getBlock(CheckboxLayout::BLOCK_NAME));
        self::assertFalse($layout->getBlock('form.subscribe'));
        self::assertFalse($layout->getBlock('privacy.consent.newsletter'));
    }

    /**
     * @return void
     */
    public function testTheAccountPageBoxesAreTheChildItsFormTemplatePrints(): void
    {
        $layout = CheckboxLayout::build(['default', 'newsletter_manage_index'], 'newsletter_account');

        $child = $layout->getChildBlock('customer_newsletter', 'customer.form.newsletter.extra');
        self::assertInstanceOf(ConsentCheckboxes::class, $child);
        self::assertSame('newsletter_account', $child->getFormCode());
    }

    /**
     * @param string $html
     * @return list<string>
     */
    private function inputs(string $html): array
    {
        preg_match_all('/<input\b[^>]*>/', $html, $matches);

        return $matches[0];
    }
}
