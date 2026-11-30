/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { test as base } from '@hryvinskyi/magento2-e2e';
import { ConsentAdmin } from './consent-admin';
import type { CreatedConsent, FormCode } from './consent-admin';
import { ConsentJournal, CustomerConsentsTab } from './admin-pages';
import { ContactPage } from './contact-page';
import { FooterNewsletter } from './footer-newsletter';
import { GuestCheckout } from './guest-checkout';
import { SignUpPage } from './sign-up-page';

/**
 * The required consents one test works with. Each is switched off when the test ends, so the store's forms are free
 * of it again, whatever the test's result; a consent a journal record names cannot be deleted.
 */
export class TestConsents {
    private readonly admin: ConsentAdmin;
    private readonly created: CreatedConsent[] = [];

    constructor(admin: ConsentAdmin) {
        this.admin = admin;
    }

    /** A required consent on one form of the default store view. */
    async requiredOn(form: FormCode): Promise<CreatedConsent> {
        const consent = await this.admin.createRequired(form);

        this.created.push(consent);

        return consent;
    }

    /** Switches off every consent the test created. */
    async switchOff(): Promise<void> {
        const failures: string[] = [];

        for (const consent of this.created) {
            try {
                await this.admin.deactivate(consent);
            } catch (error) {
                failures.push(error instanceof Error ? error.message : String(error));
            }
        }
        if (failures.length > 0) {
            throw new Error(failures.join('\n'));
        }
    }
}

interface ConsentFixtures {
    /** Required consents set up through the admin, switched off when the test ends. */
    consents: TestConsents;
    /** The admin's Consent Journal. */
    journal: ConsentJournal;
    /** The Consents tab of a customer's page in the admin. */
    customerTab: CustomerConsentsTab;
    /** The "Create New Customer Account" form. */
    signUp: SignUpPage;
    /** The "Contact Us" form. */
    contact: ContactPage;
    /** The footer's newsletter form. */
    newsletter: FooterNewsletter;
    /** The checkout, walked as a guest. */
    checkout: GuestCheckout;
}

/** The package's `test`, with the admin screens of the consents and the storefront forms that carry them. */
export const test = base.extend<ConsentFixtures>({
    consents: async ({ admin }, use) => {
        const consents = new TestConsents(new ConsentAdmin(admin));

        await use(consents);
        await consents.switchOff();
    },
    journal: async ({ admin }, use) => {
        await use(new ConsentJournal(admin));
    },
    customerTab: async ({ admin }, use) => {
        await use(new CustomerConsentsTab(admin));
    },
    signUp: async ({ storefront }, use) => {
        await use(new SignUpPage(storefront));
    },
    contact: async ({ storefront }, use) => {
        await use(new ContactPage(storefront));
    },
    newsletter: async ({ storefront }, use) => {
        await use(new FooterNewsletter(storefront));
    },
    checkout: async ({ storefront }, use) => {
        await use(new GuestCheckout(storefront));
    },
});
