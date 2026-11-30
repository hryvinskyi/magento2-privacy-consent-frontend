/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Page, Storefront } from '@hryvinskyi/magento2-e2e';
import { ConsentBox } from './consent-box';

/** A shipping address, which a guest's order also bills to. */
export interface GuestAddress {
    readonly email: string;
    readonly firstName: string;
    readonly lastName: string;
    readonly street: string;
    readonly city: string;
    readonly region: string;
    readonly postcode: string;
    readonly country: string;
    readonly phone: string;
}

/** The module that holds the checkout's Place Order consent check, and the page property its rule waits in while it is lifted. */
const CONSENT_VALIDATOR_MODULE = 'Hryvinskyi_PrivacyConsentFrontend/js/model/consents-validator';
const STASHED_VALIDATE = 'e2eConsentValidate';

const isRecord = (value: unknown): value is Record<string, unknown> =>
    typeof value === 'object' && value !== null && !Array.isArray(value);

/** The storefront's checkout, walked as a guest with one product, the flat-rate shipping and the one payment method the shop offers. */
export class GuestCheckout {
    readonly page: Page;
    private readonly storefront: Storefront;

    constructor(storefront: Storefront) {
        this.storefront = storefront;
        this.page = storefront.page;
    }

    /** Puts one unit of the in-stock simple product at the path into the cart. */
    async addProduct(productPath: string): Promise<void> {
        await this.storefront.open(productPath);
        const name = await this.page.getByRole('heading', { level: 1 }).innerText();

        await this.page.getByRole('button', { name: 'Add to Cart' }).click();
        await expect(this.page.getByText(`You added ${name.trim()} to your shopping cart.`)).toBeVisible();
    }

    /** Opens the checkout and fills the shipping step as the given guest, then continues to payment. */
    async shipTo(address: GuestAddress): Promise<void> {
        await this.storefront.open('checkout/');
        await this.page.getByRole('textbox', { name: /^Email Address/ }).first().fill(address.email);
        await this.page.getByRole('textbox', { name: /^First Name/ }).fill(address.firstName);
        await this.page.getByRole('textbox', { name: /^Last Name/ }).fill(address.lastName);
        await this.page.getByRole('textbox', { name: /^Street Address: Line 1/ }).fill(address.street);
        await this.page.getByRole('textbox', { name: /^City/ }).fill(address.city);
        await this.page.getByRole('combobox', { name: /^Country/ }).selectOption({ label: address.country });
        await this.page.getByRole('combobox', { name: /^State\/Province/ }).selectOption({ label: address.region });
        await this.page.getByRole('textbox', { name: /^Zip\/Postal Code/ }).fill(address.postcode);
        await this.page.getByRole('textbox', { name: /^Phone Number/ }).fill(address.phone);

        await this.page.getByRole('radio', { name: /Fixed/ }).check();
        await this.page.getByRole('button', { name: 'Next' }).click();
        await expect(this.page.getByText('Check / Money order')).toBeVisible();
    }

    /** The masked id of the guest's cart, as the checkout page holds it. */
    async maskedCartId(): Promise<string> {
        const config: unknown = await this.page.evaluate(() => Reflect.get(window, 'checkoutConfig'));
        const quote = isRecord(config) ? config.quoteData : undefined;
        const id = isRecord(quote) ? quote.entity_id : undefined;

        if (typeof id !== 'string' || id === '') {
            throw new Error(`The checkout page holds no masked cart id for the guest: ${JSON.stringify(id)}`);
        }

        return id;
    }

    /** The box of a checkout consent, in the payment step. */
    consent(code: string): ConsentBox {
        return ConsentBox.atCheckout(this.page, code);
    }

    /**
     * Makes the page's own consent check let every order through, so that a click sends the request and the
     * shop decides: the way a request that never ran the page's script reaches the shop.
     */
    async leaveConsentsToTheServer(): Promise<void> {
        await this.page.evaluate(
            ([validatorModule, stash]) => new Promise<void>((resolve, reject) => {
                const load: unknown = Reflect.get(window, 'require');

                if (typeof load !== 'function') {
                    reject(new Error('The checkout page has no module loader.'));

                    return;
                }
                load([validatorModule], (check: { validate: unknown }) => {
                    if (!Reflect.has(window, stash)) {
                        Reflect.set(window, stash, check.validate);
                        check.validate = () => true;
                    }
                    resolve();
                });
            }),
            [CONSENT_VALIDATOR_MODULE, STASHED_VALIDATE] as const,
        );
    }

    /** Gives the page's own consent check back its rule. */
    async checkConsentsInTheBrowser(): Promise<void> {
        await this.page.evaluate(
            ([validatorModule, stash]) => new Promise<void>((resolve, reject) => {
                const load: unknown = Reflect.get(window, 'require');

                if (typeof load !== 'function') {
                    reject(new Error('The checkout page has no module loader.'));

                    return;
                }
                load([validatorModule], (check: { validate: unknown }) => {
                    if (Reflect.has(window, stash)) {
                        check.validate = Reflect.get(window, stash);
                        Reflect.deleteProperty(window, stash);
                    }
                    resolve();
                });
            }),
            [CONSENT_VALIDATOR_MODULE, STASHED_VALIDATE] as const,
        );
    }

    /** Presses Place Order; the shop offers one payment method, which is already chosen. */
    async placeOrder(): Promise<void> {
        await this.page.getByRole('button', { name: 'Place Order' }).click();
    }

    /** The order number the confirmation page names. */
    async orderNumber(): Promise<string> {
        const confirmation = this.page.getByText(/Your order # is:/);

        await expect(confirmation).toBeVisible();
        const match = /Your order # is:\s*(\S+?)\.?$/.exec((await confirmation.innerText()).trim());
        const number = match?.[1];

        if (number === undefined) {
            throw new Error(`The confirmation page does not name an order number: ${await confirmation.innerText()}`);
        }

        return number;
    }
}
