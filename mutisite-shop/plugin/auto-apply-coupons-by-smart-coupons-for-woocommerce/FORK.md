# Local maintenance branch — 1.2.0-local.1

Upstream: StoreApps Auto Apply Coupons for WooCommerce 1.1.0, GPLv2 or later.
Official source: https://downloads.wordpress.org/plugin/auto-apply-coupons-by-smart-coupons-for-woocommerce.1.1.0.zip
Original SHA-256: a88a6479748eadeddcfc2121fa5cf7233fbb5f9fbf82b2acaa95e722d403a447
The original archive remains in runtime/packages. Upstream copyright and license apply. Local changes: Mutisite Shop, 2026-11-19.

## Local changes

- Original WooCommerce settings tab now selects multiple published percentage coupons. Native Coupon fields remain authoritative for limits, amounts, dates and restrictions.
- Deterministic highest-minimum-spend tier selection, one automatic tier at a time; automatic removal, downgrade, manual coupon priority and legacy session conversion.
- Native totals hook handles classic, AJAX and Store API cart/checkout. Network WooCommerce is detected without a MU compatibility bridge.
- Per-site migration from the previous coupon checkbox; only selected coupons participate. Old metadata is retained read-only for rollback, never consulted after migration version 1.
- Offer cards, regional shipping copy and cache-expiry handling moved from mutisite-promotions. Existing theme functions and policy shortcodes have compatibility aliases inside this plugin, with no external dependency.
- Coupon AJAX search requires manage_woocommerce plus edit access and a valid nonce. Settings saves require capability, nonce and validated IDs. SelectWoo uses its default text escaping.
- The old automatic engine takes priority while still active; new engine and settings writes pause until it is deactivated, preventing two engines running together.
- Update URI identifies a locally maintained release; automatic updates are disabled for this plugin. Do not install the official single-coupon ZIP over this directory. Merge upstream fixes deliberately and retest.
- Removed the upstream automatic migration/deactivation into premium Smart Coupons. Premium coexistence is intentionally unsupported; avoid activating both engines.

## Settings

WooCommerce → Settings → Auto Apply Coupons. Search and select the public percentage coupons. Highest qualifying minimum-spend tier wins; equal thresholds use descending coupon ID to preserve previous behavior. Clear every selection to disable. Manual coupons are preserved when their exclusivity conflicts with the automatic coupon. Existing non-exclusive manual coupons can combine only when native coupon rules permit it.

Candidate list: per-site `sa_aacscwc_auto_apply_coupons` (integer ID array; old scalar is readable/migrated). Session source: `sa_aacscwc_auto_codes`. Migration marker: `sa_aacscwc_migration_version`. Historical rename/cleanup codes: `sa_aacscwc_legacy_codes`. Cron: `sa_aacscwc_offers_expired`.

New APIs: `sa_aacscwc_offer_cards()`, `sa_aacscwc_offer_note()`, `sa_aacscwc_free_shipping_copy()`, `[sa_aacscwc_offers]`, `[sa_aacscwc_shipping_offer]`. Existing `mutisite_*` display function/shortcode aliases remain for deployed theme and policy content.

No uninstall handler deletes native coupons, order data or historical metadata. Remove legacy metadata only as a separate, backed-up maintenance action.

Validation and release record: docs/AUTO-APPLY-COUPONS-REPLACEMENT.md and DEPLOYMENT.md. Disposable local regression: scripts-ai/container/check-auto-apply-local.php; never run the local fixture scripts on production.
