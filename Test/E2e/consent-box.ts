/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import type { Locator, Page } from '@hryvinskyi/magento2-e2e';

/** The attribute the page's script reads to stop a submit while a required box is unticked. */
const REQUIRED_MARK = 'data-privacy-consent-required';

/** One consent's checkbox on a storefront form, and the message the page script shows when it is left unticked. */
export class ConsentBox {
    readonly checkbox: Locator;
    /** The message the page shows beside the box when a required box is left unticked. */
    readonly requiredMessage: Locator;

    private constructor(checkbox: Locator, requiredMessage: Locator) {
        this.checkbox = checkbox;
        this.requiredMessage = requiredMessage;
    }

    /** The box of a consent on a form of the page; a page may hold the same consent on two forms. */
    static onForm(page: Page, form: string, code: string): ConsentBox {
        const id = `privacy-consent-${form}-${code}`;

        return new ConsentBox(page.locator(`#${id}`), page.locator(`#${id}-error`));
    }

    /** The box of a consent in the checkout's payment step, whichever payment method's block prints it. */
    static atCheckout(page: Page, code: string): ConsentBox {
        return new ConsentBox(
            page.locator(`input[id^="privacy-consent-checkout-"][id$="-${code}"]`),
            page.locator(`[id^="privacy-consent-checkout-"][id$="-${code}-error"]`),
        );
    }

    /**
     * Takes the box out of the page script's reach, so that a submit with the box unticked is sent and the server
     * decides: the way a request that never ran the script reaches the shop.
     */
    async leaveToTheServer(): Promise<void> {
        await this.checkbox.evaluate((box, mark) => {
            box.removeAttribute(mark);
        }, REQUIRED_MARK);
    }
}

/** An error message of the storefront's messages area that holds the text. */
export function errorNotice(page: Page, text: string): Locator {
    return page.locator('.message-error').filter({ hasText: text }).first();
}
