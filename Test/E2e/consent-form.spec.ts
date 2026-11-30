/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { randomUUID } from 'node:crypto';
import { ADMIN_TAG, evidence, expect } from '@hryvinskyi/magento2-e2e';
import { ConsentForm } from './admin-pages';
import { ConsentAdmin } from './consent-admin';
import { test } from './consent-test';

// The admin fixture keeps a session cookie, which a trace would record.
test.use({ trace: 'off' });

test('an admin types the code of a new consent into the form and saves it', { tag: ADMIN_TAG }, async ({ admin }) => {
    const suffix = randomUUID().slice(0, 8);
    const consents = new ConsentAdmin(admin);
    const form = new ConsentForm(admin);
    const input = {
        code: `e2e_form_${suffix}`,
        title: `E2E consent form ${suffix}`,
        text: `I agree to the e2e review terms ${suffix}.`,
        form: 'review',
    } as const;

    await consents.openNewConsentForm();
    const storeViewId = await consents.defaultStoreViewId();
    const saveUrl = await consents.saveUrl();

    await expect(admin.page.locator('input[name="code"]'), 'a new consent has a code field to type into').toBeEditable();
    await form.fill({ ...input, storeViewId });
    await form.save();

    await expect(admin.messages('success')).toContainText('You saved the consent.');
    const id = /^privacyconsent\/consent\/edit\/consent_id\/(\d+)$/.exec(admin.route())?.[1];

    expect(id, 'the admin stays on the saved consent').toBeDefined();
    await expect(admin.page.locator('input[name="code"]')).toHaveValue(input.code);
    await evidence('The saved consent in the admin form', admin.page);

    await consents.deactivate({ id: Number(id), ...input, storeViewId, saveUrl });
});
