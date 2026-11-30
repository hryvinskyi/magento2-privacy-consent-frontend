/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The consent boxes of the checkout, rendered in every payment method's block above its Place Order button. Each
 * block has its own boxes, none ticked when the page loads; Place Order is stopped while a required box of the
 * selected method's block is unticked. The consents, their wording and the version each shows come from the page's
 * configuration.
 */
define([
    'uiComponent',
    'Magento_Checkout/js/model/payment/additional-validators',
    'Hryvinskyi_PrivacyConsentFrontend/js/model/checkout-consent-rules',
    'Hryvinskyi_PrivacyConsentFrontend/js/model/checkout-consents',
    'Hryvinskyi_PrivacyConsentFrontend/js/model/consents-validator'
], function (Component, additionalValidators, rules, checkoutConsents, consentsValidator) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Hryvinskyi_PrivacyConsentFrontend/checkout/consents',
            consents: []
        },

        /**
         * @returns {Object}
         */
        initialize: function () {
            this._super();
            this.consents = rules.fromConfig(this.consents);
            checkoutConsents.show(this.consents);
            additionalValidators.registerValidator(consentsValidator);

            return this;
        },

        /**
         * The boxes of the payment method whose block renders this component
         *
         * @param {Array<Object>} ancestors The view models around this rendering of the component, nearest first
         * @returns {{method: string, selection: Object}}
         */
        forMethod: function (ancestors) {
            var method = rules.paymentMethodOf(ancestors);

            return {method: method, selection: checkoutConsents.selectionFor(method)};
        },

        /**
         * @param {string} method
         * @param {string} code
         * @returns {string} Id of a box, unique on the page
         */
        boxId: function (method, code) {
            return 'privacy-consent-checkout-' + method + '-' + code;
        },

        /**
         * @param {string} method
         * @param {string} code
         * @returns {string} Name of a box, distinct for each payment method
         */
        boxName: function (method, code) {
            return 'privacy_consent[' + method + '][' + code + ']';
        }
    });
});
