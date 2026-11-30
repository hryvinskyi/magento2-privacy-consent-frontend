/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The rules the checkout applies to its consent boxes before Place Order: which boxes the order posts, and which
 * required boxes stop it. The module is loaded the way RequireJS loads it, through a define() shim in a fresh
 * context. Plain Node, no dependencies:
 * node --test app/code/Hryvinskyi/PrivacyConsentFrontend/Test/Js/checkout-consent-rules.test.mjs
 */
import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';

const source = readFileSync(
    new URL('../../view/frontend/web/js/model/checkout-consent-rules.js', import.meta.url),
    'utf8'
);

/**
 * The module's exports, as its AMD factory returns them
 */
function load() {
    let factory = null;
    const context = vm.createContext({
        define: (dependencies, definition) => {
            assert.equal(dependencies.length, 0, 'The rules depend on no other module.');
            factory = definition;
        }
    });
    vm.runInContext(source, context, {filename: 'checkout-consent-rules.js'});
    assert.equal(typeof factory, 'function', 'The module defines itself through define().');

    return factory();
}

const rules = load();

const privacy = {code: 'privacy', versionId: 12, required: true, label: 'I agree.', message: 'Please accept: Privacy.'};
const offers = {code: 'offers', versionId: 15, required: false, label: 'Offers.', message: 'Please accept: Offers.'};
const terms = {code: 'terms', versionId: 18, required: true, label: 'Terms.', message: 'Please accept: Terms.'};

test('the consents of the page config are kept as configured, and an entry that is not a consent is dropped', () => {
    const rows = {
        'a list of consents': [[privacy, offers], [privacy, offers]],
        'not a list': [{privacy}, []],
        'an entry without a code': [[{...privacy, code: ''}, offers], [offers]],
        'an entry whose version is not a number': [[{...privacy, versionId: '12'}, offers], [offers]],
        'an entry that is not an object': [[null, 'privacy', offers], [offers]]
    };

    for (const [row, [config, expected]] of Object.entries(rows)) {
        assert.deepEqual(
            JSON.parse(JSON.stringify(rules.fromConfig(config))),
            expected,
            row
        );
    }
});

test('an order posts each ticked consent once, in the order of the page, with the version the page showed', () => {
    assert.deepEqual(
        JSON.parse(JSON.stringify(rules.posted([privacy, offers, terms], ['terms', 'unknown', 'privacy', 'privacy']))),
        [{code: 'privacy', version_id: 12}, {code: 'terms', version_id: 18}]
    );
});

test('the boxes belong to the payment method of the nearest renderer around them, however deep they are rendered', () => {
    const renderer = (method) => ({item: {title: 'A payment method', method}});
    const container = {elems: []};
    const list = {isPlaceOrderActionAllowed: true};
    const rows = {
        'the region container sits between the boxes and the renderer': [[container, renderer('checkmo'), list], 'checkmo'],
        'a template wraps the region once more': [[{}, container, renderer('banktransfer'), list], 'banktransfer'],
        'no renderer around the boxes': [[container, list], '']
    };

    for (const [row, [ancestors, expected]] of Object.entries(rows)) {
        assert.equal(rules.paymentMethodOf(ancestors), expected, row);
    }
});

test('a required consent left unticked stops the order; an optional one does not', () => {
    assert.deepEqual(
        JSON.parse(JSON.stringify(rules.missingRequired([privacy, offers, terms], ['terms']))),
        ['privacy']
    );
    assert.deepEqual(
        JSON.parse(JSON.stringify(rules.missingRequired([privacy, offers, terms], ['privacy', 'terms']))),
        []
    );
});
