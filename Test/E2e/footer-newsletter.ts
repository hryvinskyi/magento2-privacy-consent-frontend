/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page, Storefront } from '@hryvinskyi/magento2-e2e';
import { ConsentBox } from './consent-box';

/** The newsletter form of every storefront page's footer. */
export class FooterNewsletter {
    readonly page: Page;
    private readonly storefront: Storefront;

    constructor(storefront: Storefront) {
        this.storefront = storefront;
        this.page = storefront.page;
    }

    async open(): Promise<void> {
        await this.storefront.open();
        await expect(this.form.getByRole('button', { name: 'Subscribe' })).toBeVisible();
    }

    /** Types the address; a refusal sends the visitor back to the page with an empty field. */
    async fill(email: string): Promise<void> {
        await this.form.locator('#newsletter').fill(email);
    }

    async subscribe(): Promise<void> {
        await this.form.getByRole('button', { name: 'Subscribe' }).click();
    }

    /** The box the page prints beside the footer form; it joins the form by the HTML `form` attribute. */
    consent(code: string): ConsentBox {
        return ConsentBox.onForm(this.page, 'newsletter', code);
    }

    /** What the visitor reads once the address is subscribed. */
    get subscribed(): Locator {
        return this.page.getByText('Thank you for your subscription.').first();
    }

    private get form(): Locator {
        return this.page.locator('#newsletter-validate-detail');
    }
}
