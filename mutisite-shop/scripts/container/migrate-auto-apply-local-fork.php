<?php
/** Controlled release step: run after old plugin deactivation, with only the new engine active. */
require_once __DIR__ . '/auto-apply-release-bootstrap.php';
if(!function_exists('sa_aacscwc_migrate_promotions')||sa_aacscwc_old_engine_active()){throw new RuntimeException('Only the local fork may be active during migration.');}
foreach(get_sites(['number'=>0])as$site){switch_to_blog($site->blog_id);try{sa_aacscwc_migrate_promotions();wp_clear_scheduled_hook('mutisite_offers_expired');sa_aacscwc_offers_changed();echo wp_json_encode(['site'=>(int)$site->blog_id,'ids'=>sa_aacscwc_configured_coupon_ids(),'cards'=>sa_aacscwc_offer_cards()]).PHP_EOL;}finally{restore_current_blog();}}
sa_aacscwc_reschedule_offer_expiry();
if(class_exists(\MutisiteShop\PageCache\Page_Cache::class)){\MutisiteShop\PageCache\Page_Cache::instance()->purge(true,'Auto Apply Coupons local fork migration');}
