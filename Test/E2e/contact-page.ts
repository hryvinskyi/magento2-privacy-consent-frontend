/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page, Storefront } from '@hryvinskyi/magento2-e2e';
import { ConsentBox } from './consent-box';

/** What a visitor types into the contact form. */
export interface ContactMessage {
    readonly name: string;
    readonly email: string;
    readonly comment: string;
}

/** The storefront's "Contact Us" form. */
export class ContactPage {
    readonly page: Page;
    private readonly storefront: Storefront;

    constructor(storefront: Storefront) {
        this.storefront = storefront;
        this.page = storefront.page;
    }

    async open(): Promise<void> {
        await this.storefront.open('contact/');
        await expect(this.form.getByRole('button', { name: 'Submit' })).toBeVisible();
    }

    /** Types the message; the form keeps it after a refusal. */
    async fill(message: ContactMessage): Promise<void> {
        await this.form.getByRole('textbox', { name: /^Name/ }).fill(message.name);
        await this.form.getByRole('textbox', { name: /^Email/ }).fill(message.email);
        await this.form.getByRole('textbox', { name: /^What/ }).fill(message.comment);
    }

    async submit(): Promise<void> {
        await this.form.getByRole('button', { name: 'Submit' }).click();
    }

    consent(code: string): ConsentBox {
        return ConsentBox.onForm(this.page, 'contact', code);
    }

    /** What the visitor reads once the message is sent. */
    get sent(): Locator {
        return this.page.getByText('Thanks for contacting us with your comments and questions').first();
    }

    private get form(): Locator {
        return this.page.locator('#contact-form');
    }
}
