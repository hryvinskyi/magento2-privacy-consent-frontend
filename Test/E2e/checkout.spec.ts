/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { randomUUID } from 'node:crypto';
import {
    ADMIN_TAG,
    Admin,
    evidence,
    expect,
    signTestOrderPlacements,
    TEST_ORDER_TAG,
} from '@hryvinskyi/magento2-e2e';
import { ConsentAdmin } from './consent-admin';
import type { CreatedConsent } from './consent-admin';
import { errorNotice } from './consent-box';
import { test } from './consent-test';

// An order placed through the browser and an admin session are both kept by a trace.
test.use({ trace: 'off' });

// The tests below are one flow in three parts, each needing its own safety tag: the consent is set up in the admin,
// the order is placed in the storefront, and the journal is read in the admin.
test.describe.configure({ mode: 'serial' });

const SHOP_FLOW_BUDGET_MS = 90_000;

const guest = {
    email: `e2e-checkout-${randomUUID().slice(0, 8)}@example.test`,
    firstName: 'Consent',
    lastName: 'Checkout',
    street: '1 Test Street',
    city: 'Beverly Hills',
    region: 'California',
    postcode: '90210',
    country: 'United States',
    phone: '5555550100',
};

let consent: CreatedConsent | undefined;
let orderNumber: string | undefined;

const consentOfTheFlow = (): CreatedConsent => {
    if (consent === undefined) {
        throw new Error('The checkout consent was not set up.');
    }

    return consent;
};

// The consent stays active across the three tests, so it is switched off here, whichever of them failed. The
// hook asks for the worker's admin session, which stays signed in for the whole file.
test.afterAll(async ({ browser, adminSession, environment }) => {
    const adminUrl = environment.adminUrl();

    if (consent === undefined || adminUrl === undefined) {
        return;
    }
    const context = await browser.newContext({ storageState: await adminSession.storageState() });

    try {
        await new ConsentAdmin(new Admin(await context.newPage(), adminUrl)).deactivate(consent);
    } finally {
        await context.close();
    }
});

test('a required checkout consent is set up in the admin', { tag: ADMIN_TAG }, async ({ admin }) => {
    consent = await new ConsentAdmin(admin).createRequired('checkout');
});

test('checkout stops Place Order without the required consent box, the shop refuses it too, and an order is placed with the box ticked', {
    tag: TEST_ORDER_TAG,
}, async ({ page, checkout, testOrders }) => {
    test.setTimeout(SHOP_FLOW_BUDGET_MS);

    const required = consentOfTheFlow();
    const box = checkout.consent(required.code);
    const refusal = `Please accept: ${required.title}.`;
    const placementPosts: string[] = [];

    await checkout.addProduct('sinbad-fitness-tank.html');
    await checkout.shipTo(guest);
    const cart = await checkout.maskedCartId();

    testOrders.carts.record(cart);
    page.on('request', request => {
        if (request.method() === 'POST' && request.url().includes('/payment-information')) {
            placementPosts.push(request.url());
        }
    });

    await test.step('the page stops Place Order while the box is unticked', async () => {
        await expect(box.checkbox).toBeVisible();
        await expect(box.checkbox).not.toBeChecked();
        await checkout.placeOrder();

        await expect(box.requiredMessage).toBeVisible();
        await expect(box.requiredMessage).toHaveText(refusal);
        expect(placementPosts, 'the order was not sent').toEqual([]);
        await evidence('Checkout stops Place Order with the consent box unticked', page);
    });

    await test.step('the shop refuses an order that reaches it without the box', async () => {
        await checkout.leaveConsentsToTheServer();
        const refused = await signTestOrderPlacements(
            page,
            testOrders.placementTerms(cart),
            /\/checkout\/onepage\/success/,
        );

        try {
            await checkout.placeOrder();

            await expect(errorNotice(page, refusal)).toBeVisible();
            await expect(refused.placedOrder()).rejects.toThrow(/refused the test order placement \(4\d\d\)/);
            await evidence('The shop names the consent the order lacks', page);
        } finally {
            refused.stopWatching();
        }
        await checkout.checkConsentsInTheBrowser();
    });

    await test.step('the box ticked, the order is placed', async () => {
        await box.checkbox.check();
        await expect(box.requiredMessage).toBeHidden();

        const placements = await signTestOrderPlacements(
            page,
            testOrders.placementTerms(cart),
            /\/checkout\/onepage\/success/,
        );

        try {
            await checkout.placeOrder();
            await placements.placedOrder();
        } finally {
            placements.stopWatching();
        }
        orderNumber = await checkout.orderNumber();
    });
});

test('the journal shows the given consent of the checkout, named by the order', { tag: ADMIN_TAG }, async ({ journal }) => {
    const required = consentOfTheFlow();

    if (orderNumber === undefined) {
        throw new Error('The order was not placed.');
    }

    await journal.showEmail(guest.email);
    const row = await journal.rowOf(guest.email);

    await expect(row.cells).toContainText('Given');
    await expect(row.cells).toContainText(required.code);
    await expect(row.cells).toContainText(required.title);
    await expect(row.cells).toContainText('Checkout (place order)');
    await expect(row.cells).toContainText(orderNumber);
    await expect(row.customerLink()).toHaveCount(0);
    await evidence('The journal row of the checkout', row.cells);
});
