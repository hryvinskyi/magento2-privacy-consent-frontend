/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin, Locator } from '@hryvinskyi/magento2-e2e';

/** The grid rows of the page's open listing. */
const ROWS = '.admin__data-grid-wrap tbody tr';

/** The row the listing shows for one e-mail address. */
export class JournalRow {
    readonly cells: Locator;

    constructor(cells: Locator) {
        this.cells = cells;
    }

    /** The link to the customer the record names, when it names one. */
    customerLink(): Locator {
        return this.cells.locator('a[href*="customer/index/edit"]');
    }
}

/** Stores > Customers > Consent Journal. */
export class ConsentJournal {
    private readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /** Opens the journal through the menu and narrows it to the records of one e-mail address. */
    async showEmail(email: string): Promise<void> {
        await this.admin.openMenuItem('menu-hryvinskyi-privacyconsentadminui-journal');
        await this.admin.settled();
        await this.admin.page.locator('button[data-action="grid-filter-expand"]:visible').click();
        await this.admin.page.locator('.admin__data-grid-filters input[name="email"]').fill(email);
        await this.admin.page.getByRole('button', { name: 'Apply Filters' }).click();
        await this.admin.settled();
        await expect(this.admin.page.locator('.admin__current-filters-list').first()).toContainText(email);
    }

    /** The records of the listing, one for each row. */
    rows(): Locator {
        return this.admin.page.locator(ROWS);
    }

    /** The row of the e-mail address; the test fails when the listing has none. */
    async rowOf(email: string): Promise<JournalRow> {
        const row = this.rows().filter({ hasText: email });

        await expect(row, `the journal lists a record of ${email}`).toHaveCount(1);

        return new JournalRow(row);
    }
}

/** The "Consents" tab of a customer's page. */
export class CustomerConsentsTab {
    private readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /** Opens the customer's page from the link of the journal row and then the tab. */
    async open(customerLink: Locator): Promise<void> {
        await this.admin.follow(customerLink);
        await this.admin.settled();
        await this.admin.page.locator('#tab_hryvinskyi_privacy_consent').click();
        await this.admin.settled();
    }

    /** The records the tab lists. */
    rows(): Locator {
        return this.admin.page.locator(ROWS);
    }
}

/** What a person types and chooses in the consent form. */
export interface ConsentFormInput {
    readonly code: string;
    readonly title: string;
    readonly text: string;
    /** The value of the store view the consent is shown in. */
    readonly storeViewId: string;
    /** The code of the form the consent is shown on. */
    readonly form: string;
}

/** The admin's New Consent form, worked the way a person works it. */
export class ConsentForm {
    private readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /** Types and chooses the input, field by field. */
    async fill(input: ConsentFormInput): Promise<void> {
        const page = this.admin.page;

        await page.locator('input[name="code"]').fill(input.code);
        await page.locator('input[name="title"]').fill(input.title);
        await page.locator('textarea[name="text"]').fill(input.text);
        await page.locator('select[name="store_ids"]').selectOption({ value: input.storeViewId });
        await page.locator('select[name="form_codes"]').selectOption({ value: input.form });
    }

    /** Presses Save, which keeps the admin on the saved consent's form. */
    async save(): Promise<void> {
        await this.admin.page.getByRole('button', { name: 'Save', exact: true }).click();
        await this.admin.settled();
    }
}
