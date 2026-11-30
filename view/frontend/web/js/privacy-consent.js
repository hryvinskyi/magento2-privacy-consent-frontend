/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Client-side check of required consent boxes, a convenience in front of the server's check. When a form is
 * submitted with a [data-privacy-consent-required] box unticked, the submit is stopped in the document's capture
 * phase, before any handler of the form hears it (a handler that disables the submit button on a valid submit would
 * otherwise leave it disabled), the box's message is shown and the first such box takes the focus. The form's
 * controls are read through form.elements, which holds boxes joined to the form by their form attribute. Ticking a
 * box hides its message. The listeners are bound once per document, whenever the script runs.
 */
(function (d) {
    'use strict';

    var BOUND = 'data-privacy-consent-bound',
        REQUIRED = 'data-privacy-consent-required';

    function isRequiredBox(control) {
        return Boolean(control) && control.type === 'checkbox' && typeof control.hasAttribute === 'function'
            && control.hasAttribute(REQUIRED);
    }

    function showMessage(box, shown) {
        var id = box.getAttribute('aria-describedby'),
            message = id ? d.getElementById(id) : null;

        if (message) {
            message.hidden = !shown;
        }
    }

    function onSubmit(event) {
        var form = event.target,
            firstUnticked = null;

        if (!form || !form.elements) {
            return;
        }
        [].forEach.call(form.elements, function (control) {
            if (!isRequiredBox(control)) {
                return;
            }
            showMessage(control, !control.checked);
            if (!control.checked && firstUnticked === null) {
                firstUnticked = control;
            }
        });
        if (firstUnticked !== null) {
            event.preventDefault();
            event.stopPropagation();
            firstUnticked.focus();
        }
    }

    function onChange(event) {
        var box = event.target;

        if (isRequiredBox(box) && box.checked) {
            showMessage(box, false);
        }
    }

    function bind() {
        var root = d.documentElement;

        if (root.hasAttribute(BOUND)) {
            return;
        }
        root.setAttribute(BOUND, '');
        d.addEventListener('submit', onSubmit, true);
        d.addEventListener('change', onChange, true);
    }

    if (d.readyState === 'loading') {
        d.addEventListener('DOMContentLoaded', bind, {once: true});
    } else {
        bind();
    }
}(document));
