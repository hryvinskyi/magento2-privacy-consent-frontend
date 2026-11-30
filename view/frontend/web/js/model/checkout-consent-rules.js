/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The rules the checkout applies to its consent boxes before Place Order: the consents of the page's configuration,
 * which payment method's block the boxes belong to, which boxes an order posts, and which required boxes stop it. No DOM, no Knockout: plain values in, plain values
 * out. The server checks the same rule again; this is feedback before the request.
 */
define([], function () {
    'use strict';

    /**
     * @typedef {Object} CheckoutConsent
     * @property {string} code
     * @property {number} versionId Id of the version the page shows
     * @property {boolean} required
     * @property {string} label Checkbox text, safe HTML printed by the server
     * @property {string} message Translated message asking for the consent
     */

    /**
     * Whether a configuration entry is a consent
     *
     * @param {*} entry
     * @returns {boolean}
     */
    function isConsent(entry) {
        return entry !== null && typeof entry === 'object' &&
            typeof entry.code === 'string' && entry.code !== '' &&
            typeof entry.versionId === 'number' &&
            typeof entry.required === 'boolean' &&
            typeof entry.label === 'string' &&
            typeof entry.message === 'string';
    }

    /**
     * Whether a code is among the ticked ones
     *
     * @param {Array<string>} tickedCodes
     * @param {string} code
     * @returns {boolean}
     */
    function isTicked(tickedCodes, code) {
        return tickedCodes.indexOf(code) !== -1;
    }

    return {
        /**
         * The consents of the page's configuration; an entry that is not a consent is dropped
         *
         * @param {*} config
         * @returns {Array<CheckoutConsent>}
         */
        fromConfig: function (config) {
            if (!Array.isArray(config)) {
                return [];
            }

            return config.filter(isConsent).map(function (entry) {
                return Object.freeze({
                    code: entry.code,
                    versionId: entry.versionId,
                    required: entry.required,
                    label: entry.label,
                    message: entry.message
                });
            });
        },

        /**
         * What an order posts: each ticked consent once, in the order of the page, with the version the page showed
         *
         * @param {Array<CheckoutConsent>} consents
         * @param {Array<string>} tickedCodes
         * @returns {Array<{code: string, version_id: number}>}
         */
        posted: function (consents, tickedCodes) {
            return consents.filter(function (consent) {
                return isTicked(tickedCodes, consent.code);
            }).map(function (consent) {
                return {code: consent.code, version_id: consent.versionId};
            });
        },

        /**
         * The payment method whose block renders the boxes: the method of the nearest payment method renderer among
         * the view models around them, nearest first. A renderer is told by the payment method item it renders
         * ({method: <code>}); how many view models stand between it and the boxes depends on the templates that
         * render the region, so none is counted. Boxes outside every renderer belong to no method ('').
         *
         * @param {*} ancestors The view models around the boxes, nearest first
         * @returns {string}
         */
        paymentMethodOf: function (ancestors) {
            var i, item;

            if (!Array.isArray(ancestors)) {
                return '';
            }

            for (i = 0; i < ancestors.length; i++) {
                item = ancestors[i] !== null && typeof ancestors[i] === 'object' ? ancestors[i].item : null;

                if (item !== null && typeof item === 'object' && typeof item.method === 'string' &&
                    item.method !== ''
                ) {
                    return item.method;
                }
            }

            return '';
        },

        /**
         * The codes of the required consents left unticked, in the order of the page
         *
         * @param {Array<CheckoutConsent>} consents
         * @param {Array<string>} tickedCodes
         * @returns {Array<string>}
         */
        missingRequired: function (consents, tickedCodes) {
            return consents.filter(function (consent) {
                return consent.required && !isTicked(tickedCodes, consent.code);
            }).map(function (consent) {
                return consent.code;
            });
        }
    };
});
