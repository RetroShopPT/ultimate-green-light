# Ultimate Green Light

A small stock notice for **selected** WooCommerce products. Customers see a green dot and “Now in stock – ready to ship!” above the short description. The indicator is informational: it never changes stock, reserves items, edits orders or promises a delivery date.

## Installation and use

1. With WooCommerce active and PHP 7.4+, install the folder as `wp-content/plugins/ultimate-green-light/` or upload the installable release ZIP. Activate the plugin.
2. Edit a product and tick **Product data → General → Show Ultimate Green Light**. Save and view the product. No products are opted in on a new store.
3. Under **WooCommerce → Ultimate Green Light** you can pause the notice globally without losing product choices. To roll back, deactivate it; no catalogue data is removed.

## Availability rules

For a physical simple product or a selected variation, the product must be purchasable and in stock, not on backorder. Tracked inventories need at least one unreserved unit in the actual stock pool, including parent-managed variations. For untracked products the WooCommerce manual stock status is used. Variable products start with no badge; the badge follows the selected variation. Virtual, grouped and external products do not receive a ready-to-ship notice.

Uses the classic WooCommerce single-product summary hook. A theme or block-only template that omits this hook requires separate integration. Invalidate full-page caches when stock changes. It does not change the appearance of WooCommerce's own stock message.

## Version 1.2.0

- A fixed-size CSS dot replaces the emoji: it needs no emoji font, external image or late WordPress emoji substitution.
- No hard-coded catalogue IDs. Existing explicit product opt-ins and opt-outs are retained. Only the original store's historical pilot has a read-only SKU/slug fallback.

Run the isolated rule tests with `php tests/rules.php`. They do not connect to a shop. Test your theme and variable-product UI on staging before upgrading.
