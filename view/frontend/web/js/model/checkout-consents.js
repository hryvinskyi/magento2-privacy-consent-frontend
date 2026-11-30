/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The checkout's consent boxes: the consents the page shows, and for each payment method the boxes ticked in its
 * block. Every payment method's block renders the same consents, so each method keeps its own ticks, and an order
 * posts the ticks of the method it is placed with. The consents component fills it; the place-order mixin and the
 * Place Order validator read it.
 */
define([
    'ko',
    'Hryvinskyi_PrivacyConsentFrontend/js/model/checkout-consent-rules'
], function (ko, rules) {
    'use strict';

    var consents = [],
        selections = Object.create(null);

    /**
     * The boxes of one payment method's block, made on first use; none is ticked
     *
     * @param {string} method Payment method code
     * @returns {{ticked: Function, asked: Function, missing: Function, isMissing: Function}}
     */
    function selectionFor(method) {
        var selection;

        if (!selections[method]) {
            selection = {
                ticked: ko.observableArray([]),
                asked: ko.observable(false)
            };
            selection.missing = ko.pureComputed(function () {
                return selection.asked() ? rules.missingRequired(consents, selection.ticked()) : [];
            });
            selection.isMissing = function (code) {
                return selection.missing().indexOf(code) !== -1;
            };
            selections[method] = selection;
        }

        return selections[method];
    }

    return {
        /**
         * Take the consents the page shows
         *
         * @param {Array<Object>} shown Consents parsed from the page's configuration
         */
        show: function (shown) {
            consents = shown;
        },

        /**
         * @returns {Array<Object>} The consents the page shows
         */
        shown: function () {
            return consents;
        },

        selectionFor: selectionFor,

        /**
         * What an order placed with a payment method posts
         *
         * @param {string} method
         * @returns {Array<{code: string, version_id: number}>}
         */
        postedFor: function (method) {
            return rules.posted(consents, selectionFor(method).ticked());
        },

        /**
         * Whether every required box of a payment method's block is ticked; when one is not and the person is to be
         * told, its message is shown until it is ticked
         *
         * @param {string} method
         * @param {boolean} quietly Check without showing a message
         * @returns {boolean}
         */
        validate: function (method, quietly) {
            var selection = selectionFor(method),
                accepted = rules.missingRequired(consents, selection.ticked()).length === 0;

            if (!quietly) {
                selection.asked(true);
            }

            return accepted;
        }
    };
});
