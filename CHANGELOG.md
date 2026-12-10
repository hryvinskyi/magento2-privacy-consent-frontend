# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-12-10

### Changed
- The client address journaled with ticked boxes, a placed order's consents, a withdrawal on the consents page and a storefront unsubscribe is the store's visitor address from `hryvinskyi/magento2-client-address` (`ClientAddressInterface::current()`), no longer Magento's remote address. A store that names the header its proxy sets (**Stores** > **Configuration** > **General** > **Web** > **Visitor Address**) records that header's address; a store that names none records what Magento resolves, as before.
- Requires `hryvinskyi/magento2-client-address` ^1.1.

## [1.0.1] - 2026-12-09

### Added
- Composer suggests `hryvinskyi/magento2-customer-sign-in-privacy-consent` and
  `hryvinskyi/magento2-privacy-consent-gdpr-frontend`.

## [1.0.0] - 2026-11-30

### Added
- Consent checkboxes in storefront forms. The markup is the same for every visitor, so pages stay cacheable. The text's `{{link}}…{{/link}}` span links to the consent's CMS page. An optional script stops a submit while a required box is unticked.
- A server check that refuses a submission without a required consent before the form's action runs. The visitor returns to the form with what they entered. The ticked boxes come back ticked on pages that cannot be cached, for 300 seconds, and only for the forms that return to such a page.
- The registration, contact and product review forms show their consents. The ticked boxes are journaled once the account exists, the message was sent or the review was saved.
- The footer newsletter form and the newsletter page of the customer account show their consents. The footer boxes sit beside the footer form and join it by its id, so they are submitted without JavaScript, and only while the newsletter is on. The account page asks only when the submission would subscribe the customer. Ticked consents are journaled once the subscription is saved.
- The `newsletter_unsubscribe` withdrawal action unsubscribes a customer who withdraws a consent. Every unsubscribe (account page, e-mail link, admin, API) is journaled as the withdrawal of the consents that list the action and were last given by the subscriber.
- The checkout shows the consents of the checkout form in every payment method's block above **Place Order**, none ticked, and stops **Place Order** while a required box of the selected method is unticked. The ticked boxes travel with the order in the payment's `privacy_consents` extension attribute. An order without a required consent is refused before it is placed, for signed-in customers and guests. A placed order's consents are journaled with the order's increment id.
- The customer's consents page (`privacyconsent/consents`, linked in the account navigation). It lists each consent the store view shows with the customer's state, the version, form and date of the latest record, and a **Withdraw** button for an optional consent they gave. A withdrawal is journaled, runs the consent's withdrawal actions and returns the customer to the page they came from when it belongs to the store. The block is self-contained, so a bridge can place it on another account page.
