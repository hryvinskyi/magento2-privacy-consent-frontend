/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page, Storefront } from '@hryvinskyi/magento2-e2e';
import { ConsentBox } from './consent-box';

/** A customer a test registers: a fresh e-mail address on every call, so runs never meet. */
export interface NewCustomer {
    readonly firstName: string;
    readonly lastName: string;
    readonly email: string;
    readonly password: string;
}

/** The storefront's "Create New Customer Account" form. */
export class SignUpPage {
    readonly page: Page;
    private readonly storefront: Storefront;

    constructor(storefront: Storefront) {
        this.storefront = storefront;
        this.page = storefront.page;
    }

    async open(): Promise<void> {
        await this.storefront.open('customer/account/create/');
        await expect(this.page.getByRole('button', { name: 'Create an Account' })).toBeVisible();
    }

    /** Ends the signed-in customer's session, which registering leaves open. */
    async signOut(): Promise<void> {
        await this.storefront.open('customer/account/logout/');
        await expect(this.page.getByText('You are signed out')).toBeVisible();
    }

    /** Types the customer's details; the form keeps the name and the e-mail after a refusal but never the password. */
    async fill(customer: NewCustomer, options: { readonly identity: boolean } = { identity: true }): Promise<void> {
        if (options.identity) {
            await this.page.getByRole('textbox', { name: /^First Name/ }).fill(customer.firstName);
            await this.page.getByRole('textbox', { name: /^Last Name/ }).fill(customer.lastName);
            await this.page.getByRole('textbox', { name: /^Email\s?\*?$/ }).fill(customer.email);
        }
        await this.page.getByRole('textbox', { name: /^Password\s?\*?$/ }).fill(customer.password);
        await this.page.getByRole('textbox', { name: /^Confirm Password/ }).fill(customer.password);
    }

    async submit(): Promise<void> {
        await this.page.getByRole('button', { name: 'Create an Account' }).click();
    }

    consent(code: string): ConsentBox {
        return ConsentBox.onForm(this.page, 'registration', code);
    }

    /** What the customer reads once the account exists. */
    get registered(): Locator {
        return this.page.getByText('Thank you for registering').first();
    }
}
