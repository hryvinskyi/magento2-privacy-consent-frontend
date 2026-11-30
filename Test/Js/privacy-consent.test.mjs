/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Behavioural tests for the client-side check of required consent boxes, run as the browser runs it: the classic
 * script is executed in a fresh context holding a fake document, and the listeners it binds are called with fake
 * submit and change events. Plain Node, no dependencies:
 * node --test app/code/Hryvinskyi/PrivacyConsentFrontend/Test/Js/privacy-consent.test.mjs
 */
import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';

const script = new vm.Script(
    readFileSync(new URL('../../view/frontend/web/js/privacy-consent.js', import.meta.url), 'utf8'),
    {filename: 'privacy-consent.js'}
);

/**
 * An element that keeps its attributes the way the DOM does
 *
 * @param {Object<string, string>} attributes
 * @param {Object} properties
 */
function element(attributes, properties = {}) {
    const values = new Map(Object.entries(attributes));

    return Object.assign({
        hasAttribute: (name) => values.has(name),
        getAttribute: (name) => (values.has(name) ? values.get(name) : null),
        setAttribute: (name, value) => values.set(name, String(value))
    }, properties);
}

/**
 * A browser context whose document holds the given message elements by id
 *
 * @param {{readyState?: string, messages?: Object<string, Object>}} options
 */
function browser({readyState = 'complete', messages = {}} = {}) {
    const listeners = [];
    const focused = [];
    const document = {
        readyState,
        documentElement: element({}),
        getElementById: (id) => messages[id] ?? null,
        addEventListener: (type, listener, options) => listeners.push({type, listener, options})
    };
    const context = vm.createContext({document});

    return {
        listeners,
        focused,
        run: () => script.runInContext(context),
        listenersOf: (type) => listeners.filter((entry) => entry.type === type),
        /**
         * A checkbox as the template prints it
         *
         * @param {string} id
         * @param {boolean} required
         * @param {boolean} checked
         */
        box: (id, required, checked) => element(
            required ? {'data-privacy-consent-required': '1', 'aria-describedby': id + '-error'} : {},
            {id, type: 'checkbox', checked, focus: () => focused.push(id)}
        )
    };
}

/**
 * A submit event of a form holding the given controls, recording what the listener did to it
 *
 * @param {Array<Object>} controls
 */
function submitOf(controls) {
    const event = {
        target: {elements: controls},
        prevented: false,
        stopped: false,
        preventDefault() {
            this.prevented = true;
        },
        stopPropagation() {
            this.stopped = true;
        }
    };

    return event;
}

test('an unticked required box stops the submit before the form hears it, shows its message and takes the focus', () => {
    const messages = {'a-error': {hidden: true}, 'b-error': {hidden: true}};
    const page = browser({messages});
    page.run();
    const event = submitOf([page.box('o', false, false), page.box('a', true, false), page.box('b', true, false)]);

    const [submit] = page.listenersOf('submit');
    submit.listener(event);

    assert.equal(submit.options, true, 'The listener runs in the capture phase of the document.');
    assert.equal(event.prevented, true);
    assert.equal(event.stopped, true);
    assert.deepEqual([messages['a-error'].hidden, messages['b-error'].hidden], [false, false]);
    assert.deepEqual(page.focused, ['a']);
});

test('a submit whose required boxes are ticked goes on untouched and hides their messages', () => {
    const messages = {'a-error': {hidden: false}};
    const page = browser({messages});
    page.run();
    const event = submitOf([page.box('a', true, true), page.box('o', false, false)]);

    page.listenersOf('submit')[0].listener(event);

    assert.equal(event.prevented, false);
    assert.equal(event.stopped, false);
    assert.equal(messages['a-error'].hidden, true);
    assert.deepEqual(page.focused, []);
});

test('ticking a required box hides its message', () => {
    const messages = {'a-error': {hidden: false}};
    const page = browser({messages});
    page.run();

    page.listenersOf('change')[0].listener({target: page.box('a', true, true)});

    assert.equal(messages['a-error'].hidden, true);
});

test('running the script again binds no second listener', () => {
    const page = browser();

    page.run();
    page.run();

    assert.equal(page.listenersOf('submit').length, 1);
});

test('a script run while the document is still loading binds its listeners once the document has loaded', () => {
    const page = browser({readyState: 'loading'});

    page.run();

    assert.equal(page.listenersOf('submit').length, 0);
    const [loaded] = page.listenersOf('DOMContentLoaded');
    assert.equal(loaded.options.once, true);
    loaded.listener();
    assert.equal(page.listenersOf('submit').length, 1);
});
