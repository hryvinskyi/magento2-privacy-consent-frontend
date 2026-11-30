/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { randomUUID } from 'node:crypto';
import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin } from '@hryvinskyi/magento2-e2e';

/** The codes of the forms these tests put a consent on. */
export type FormCode = 'registration' | 'contact' | 'newsletter' | 'review' | 'checkout';

/** The name the admin's store selector gives the project's default store view. */
const DEFAULT_STORE_VIEW_NAME = 'English';

/** A required consent a test put on one form, with what the storefront and the journal show of it. */
export interface CreatedConsent {
    readonly id: number;
    readonly code: string;
    /** The title the refusal names: `Please accept: <title>.` */
    readonly title: string;
    readonly text: string;
    readonly form: FormCode;
    readonly storeViewId: string;
    /** The admin address the consent was saved to, which saves it again. */
    readonly saveUrl: string;
}

/**
 * The admin's consent screens, used to set up the consents a storefront test works with and to switch them off again.
 *
 * A consent is created through the request the admin's form posts, with the session's form key: the form's own Code
 * field is the subject of its own test, so a setup that typed into it would fail with it. A consent that a journal
 * record names cannot be deleted, so the clean-up deactivates it.
 */
export class ConsentAdmin {
    private readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /** Creates an active, required consent with a code and title no other run shares, shown on one form of the default store view. */
    async createRequired(form: FormCode): Promise<CreatedConsent> {
        const suffix = randomUUID().slice(0, 8);
        const consent = {
            code: `e2e_${form}_${suffix}`,
            title: `E2E ${form} consent ${suffix}`,
            text: `I agree to the e2e ${form} terms ${suffix}.`,
            form,
        };

        await this.openNewConsentForm();
        const storeViewId = await this.defaultStoreViewId();
        const saveUrl = await this.saveUrl();
        const answer = await this.save(saveUrl, {
            ...consent,
            is_required: '1',
            is_active: '1',
            storeViewId,
            back: 'continue',
        });
        const id = /\/consent_id\/(\d+)/.exec(answer.url)?.[1];

        if (id === undefined) {
            throw new Error(`The admin did not save the consent ${consent.code}: ${answer.problem}`);
        }

        return { id: Number(id), ...consent, storeViewId, saveUrl };
    }

    /** Switches a consent off, keeping everything else it says; the journal keeps its records. */
    async deactivate(consent: CreatedConsent): Promise<void> {
        await this.admin.openMenuItem('menu-hryvinskyi-privacyconsentadminui-consents');
        await this.admin.settled();
        const answer = await this.save(consent.saveUrl, {
            consent_id: String(consent.id),
            code: consent.code,
            title: consent.title,
            text: consent.text,
            form: consent.form,
            is_required: '1',
            is_active: '0',
            storeViewId: consent.storeViewId,
        });

        if (answer.problem !== '') {
            throw new Error(`The admin did not deactivate the consent ${consent.code}: ${answer.problem}`);
        }
    }

    /** Opens the form a person reaches with the grid's Add New Consent button. */
    async openNewConsentForm(): Promise<void> {
        await this.admin.openMenuItem('menu-hryvinskyi-privacyconsentadminui-consents');
        await this.admin.settled();
        await this.admin.page.getByRole('button', { name: 'Add New Consent' }).click();
        await expect(this.admin.page.locator('select[name="store_ids"]')).toBeVisible();
        await this.admin.settled();
    }

    /** The id the open form's store view selector gives the default store view. */
    async defaultStoreViewId(): Promise<string> {
        const option = this.admin.page.locator('select[name="store_ids"] option').filter({ hasText: DEFAULT_STORE_VIEW_NAME });
        const value = await option.first().getAttribute('value');

        if (value === null || value === '') {
            throw new Error(`The consent form offers no store view named ${DEFAULT_STORE_VIEW_NAME}.`);
        }

        return value;
    }

    /** The address the open consent form posts to, as the form's data source holds it. */
    async saveUrl(): Promise<string> {
        const url: unknown = await this.admin.page.evaluate(() => new Promise<unknown>(resolve => {
            const load: unknown = Reflect.get(window, 'require');

            if (typeof load !== 'function') {
                resolve(undefined);

                return;
            }
            load(['uiRegistry'], (registry: { get(name: string): { submit_url?: unknown } | undefined }) => {
                resolve(registry.get('hryvinskyi_privacy_consent_form.consent_form_data_source')?.submit_url);
            });
        }));

        if (typeof url !== 'string' || url === '') {
            throw new Error('The consent form holds no address to save to.');
        }

        return url;
    }

    /** Posts the consent the way the form does. */
    private async save(
        saveUrl: string,
        fields: Readonly<Record<'code' | 'title' | 'text' | 'form' | 'is_required' | 'is_active' | 'storeViewId', string>
            & Partial<Record<'consent_id' | 'back', string>>>,
    ): Promise<{ readonly url: string; readonly problem: string }> {
        const body = new URLSearchParams({
            form_key: await this.admin.formKey(),
            code: fields.code,
            title: fields.title,
            text: fields.text,
            is_required: fields.is_required,
            is_active: fields.is_active,
            sort_order: '0',
        });

        body.append('store_ids[]', fields.storeViewId);
        body.append('form_codes[]', fields.form);
        for (const [name, value] of Object.entries({ consent_id: fields.consent_id, back: fields.back })) {
            if (value !== undefined) {
                body.append(name, value);
            }
        }

        const response = await this.admin.page.request.post(saveUrl, {
            data: body.toString(),
            headers: { 'content-type': 'application/x-www-form-urlencoded' },
        });
        const page = await response.text();
        const problem = /data-ui-id="message-error"[^>]*>\s*([^<]+?)\s*</.exec(page)?.[1] ?? '';

        return { url: response.url(), problem: response.ok() ? problem : `HTTP ${String(response.status())}` };
    }
}
