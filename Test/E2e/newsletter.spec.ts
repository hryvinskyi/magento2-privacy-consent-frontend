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

test('a footer newsletter subscription is refused without the required consent box, accepted with it, and the journal shows it', {
    tag: ADMIN_TAG,
}, async ({ page, consents, newsletter, journal }) => {
    const consent = await consents.requiredOn('newsletter');
    const email = `e2e-news-${randomUUID().slice(0, 8)}@example.test`;
    const box = newsletter.consent(consent.code);
    const posts: string[] = [];

    page.on('request', request => {
        if (request.method() === 'POST' && request.url().includes('/newsletter/subscriber/new')) {
            posts.push(request.url());
        }
    });

    await test.step('the page stops the footer form while the box is unticked', async () => {
        await newsletter.open();
        await newsletter.fill(email);
        await newsletter.subscribe();

        await expect(box.requiredMessage).toBeVisible();
        await expect(box.checkbox).toBeFocused();
        expect(posts, 'the form was not sent').toEqual([]);
        await evidence('The footer newsletter form stops a submit with the consent box unticked', page);
    });

    await test.step('the shop refuses the submit that reaches it without the box', async () => {
        await box.leaveToTheServer();
        await newsletter.subscribe();

        await expect(errorNotice(page, `Please accept: ${consent.title}.`)).toBeVisible();
        expect(posts, 'the form reached the shop').toHaveLength(1);
        await expect(newsletter.subscribed).toHaveCount(0);
    });

    await test.step('the box ticked, the address is subscribed with the footer form', async () => {
        await newsletter.fill(email);
        await box.checkbox.check();
        await newsletter.subscribe();

        await expect(newsletter.subscribed).toBeVisible();
    });

    await test.step('the journal shows the given consent of the e-mail address', async () => {
        await journal.showEmail(email);
        const row = await journal.rowOf(email);

        await expect(row.cells).toContainText('Given');
        await expect(row.cells).toContainText(consent.code);
        await expect(row.cells).toContainText(consent.title);
        await expect(row.cells).toContainText('Newsletter subscription (footer)');
        await evidence('The journal row of the footer subscription', row.cells);
    });
});
