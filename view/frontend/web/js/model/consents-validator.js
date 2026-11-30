/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Place Order validator of the checkout consents: Place Order is stopped while a required box of the selected
 * payment method's block is unticked, and that box shows its message
 */
define([
    'Magento_Checkout/js/model/quote',
    'Hryvinskyi_PrivacyConsentFrontend/js/model/checkout-consents'
], function (quote, checkoutConsents) {
    'use strict';

    return {
        /**
         * @param {boolean} hideError Check without showing a message
         * @returns {boolean}
         */
        validate: function (hideError) {
            var payment = quote.paymentMethod();

            return checkoutConsents.validate(payment && payment.method ? payment.method : '', Boolean(hideError));
        }
    };
});
