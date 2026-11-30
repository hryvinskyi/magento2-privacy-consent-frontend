/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The place-order action, sending the consent boxes ticked for the payment method with the order; it otherwise
 * behaves as the action it wraps and returns what that action returns
 */
define([
    'mage/utils/wrapper',
    'Hryvinskyi_PrivacyConsentFrontend/js/model/consents-assigner'
], function (wrapper, assignConsents) {
    'use strict';

    return function (placeOrderAction) {
        return wrapper.wrap(placeOrderAction, function (originalAction, paymentData, messageContainer) {
            assignConsents(paymentData);

            return originalAction(paymentData, messageContainer);
        });
    };
});
