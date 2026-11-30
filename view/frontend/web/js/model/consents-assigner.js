/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Puts the consent boxes ticked in the block of the payment method an order is placed with into the payment's
 * "privacy_consents" extension attribute, each as its consent code and the id of the version the page showed.
 * A page that shows no consent leaves the payment as it is.
 */
define([
    'Hryvinskyi_PrivacyConsentFrontend/js/model/checkout-consents'
], function (checkoutConsents) {
    'use strict';

    /**
     * @param {Object} paymentData The payment the place-order action sends
     */
    return function (paymentData) {
        var posted;

        if (!paymentData || checkoutConsents.shown().length === 0) {
            return;
        }

        posted = checkoutConsents.postedFor(typeof paymentData.method === 'string' ? paymentData.method : '');
        paymentData['extension_attributes'] = paymentData['extension_attributes'] || {};
        paymentData['extension_attributes']['privacy_consents'] = posted;
    };
});
