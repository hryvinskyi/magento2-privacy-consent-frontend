/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { randomUUID } from 'node:crypto';
import { ADMIN_TAG, evidence, expect } from '@hryvinskyi/magento2-e2e';
import { errorNotice } from './consent-box';
import { test } from './consent-test';
import type { NewCustomer } from './sign-up-page';

// The admin fixture keeps a session cookie, which a trace would record.
test.use({ trace: 'off' });

const customerOf = (label: string): NewCustomer => ({
    firstName: 'Consent',
    lastName: label,
    email: `e2e-reg-${label.toLowerCase()}-${randomUUID().slice(0, 8)}@example.test`,
    password: 'E2e-Consent-12345',
});

test('a registration is refused without the required consent box, accepted with it, and the journal and the customer page show it', {
    tag: ADMIN_TAG,
}, async ({ page, consents, signUp, journal, customerTab }) => {
    const consent = await consents.requiredOn('registration');
    const customer = customerOf('First');
    const other = customerOf('Second');
    const box = signUp.consent(consent.code);
    const posts: string[] = [];

    page.on('request', request => {
        if (request.method() === 'POST' && request.url().includes('/customer/account/createpost')) {
            posts.push(request.url());
        }
    });

    await test.step('the page stops the submit while the box is unticked', async () => {
        await signUp.open();
        await signUp.fill(customer);
        await signUp.submit();

        await expect(box.requiredMessage).toBeVisible();
        await expect(box.checkbox).toBeFocused();
        expect(posts, 'the form was not sent').toEqual([]);
        await evidence('The registration form stops a submit with the consent box unticked', page);
    });

    await test.step('the shop refuses the submit that reaches it without the box', async () => {
        await box.leaveToTheServer();
        await signUp.submit();

        await expect(errorNotice(page, `Please accept: ${consent.title}.`)).toBeVisible();
        expect(posts, 'the form reached the shop').toHaveLength(1);
        await expect(signUp.registered).toHaveCount(0);
        await evidence('The shop names the consent the registration lacks', page);
    });

    await test.step('the box ticked, the account is created', async () => {
        await signUp.fill(customer, { identity: false });
        await box.checkbox.check();
        await signUp.submit();

        await expect(signUp.registered).toBeVisible();
    });

    await test.step('a second customer registers with the box ticked', async () => {
        await signUp.signOut();
        await signUp.open();
        await signUp.fill(other);
        await box.checkbox.check();
        await signUp.submit();

        await expect(signUp.registered).toBeVisible();
    });

    await test.step('the journal shows the customer\'s given consent', async () => {
        await journal.showEmail(customer.email);
        const row = await journal.rowOf(customer.email);

        await expect(row.cells).toContainText('Given');
        await expect(row.cells).toContainText(consent.code);
        await expect(row.cells).toContainText(consent.title);
        await expect(row.cells).toContainText('Customer registration');
        await expect(row.customerLink()).toBeVisible();
        await evidence('The journal row of the registration', row.cells);
    });

    await test.step('the customer page lists that customer\'s record and no other', async () => {
        await journal.showEmail(other.email);
        await journal.rowOf(other.email);

        await journal.showEmail(customer.email);
        await customerTab.open((await journal.rowOf(customer.email)).customerLink());

        await expect(customerTab.rows()).toHaveCount(1);
        await expect(customerTab.rows()).toContainText(customer.email);
        await expect(customerTab.rows()).toContainText(consent.title);
        await expect(customerTab.rows()).not.toContainText(other.email);
    });
});
