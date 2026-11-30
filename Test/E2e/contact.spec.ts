/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { randomUUID } from 'node:crypto';
import { ADMIN_TAG, evidence, expect } from '@hryvinskyi/magento2-e2e';
import { errorNotice } from './consent-box';
import { test } from './consent-test';

// The admin fixture keeps a session cookie, which a trace would record.
test.use({ trace: 'off' });

test('a contact message is refused without the required consent box, sent with it, and the journal shows it', {
    tag: ADMIN_TAG,
}, async ({ page, consents, contact, journal }) => {
    const consent = await consents.requiredOn('contact');
    const message = {
        name: 'Consent Contact',
        email: `e2e-contact-${randomUUID().slice(0, 8)}@example.test`,
        comment: 'A message the contact form sends only with the consent ticked.',
    };
    const box = contact.consent(consent.code);
    const posts: string[] = [];

    page.on('request', request => {
        if (request.method() === 'POST' && request.url().includes('/contact/index/post')) {
            posts.push(request.url());
        }
    });

    await test.step('the page stops the submit while the box is unticked', async () => {
        await contact.open();
        await contact.fill(message);
        await contact.submit();

        await expect(box.requiredMessage).toBeVisible();
        await expect(box.checkbox).toBeFocused();
        expect(posts, 'the form was not sent').toEqual([]);
        await evidence('The contact form stops a submit with the consent box unticked', page);
    });

    await test.step('the shop refuses the submit that reaches it without the box', async () => {
        await box.leaveToTheServer();
        await contact.submit();

        await expect(errorNotice(page, `Please accept: ${consent.title}.`)).toBeVisible();
        expect(posts, 'the form reached the shop').toHaveLength(1);
        await expect(contact.sent).toHaveCount(0);
        await evidence('The shop names the consent the message lacks', page);
    });

    await test.step('the box ticked, the message is sent', async () => {
        await box.checkbox.check();
        await contact.submit();

        await expect(contact.sent).toBeVisible();
    });

    await test.step('the journal shows the given consent of the e-mail address', async () => {
        await journal.showEmail(message.email);
        const row = await journal.rowOf(message.email);

        await expect(row.cells).toContainText('Given');
        await expect(row.cells).toContainText(consent.code);
        await expect(row.cells).toContainText(consent.title);
        await expect(row.cells).toContainText('Contact us');
        await expect(row.customerLink()).toHaveCount(0);
        await evidence('The journal row of the contact message', row.cells);
    });
});
