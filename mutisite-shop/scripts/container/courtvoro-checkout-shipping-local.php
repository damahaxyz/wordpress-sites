<?php
if(wp_get_environment_type()!=='local'||!($fixture=get_option('cv_checkout_fixture'))){WP_CLI::error('Local fixture required.');}
if(!$fixture['zone']){$zone=new WC_Shipping_Zone();$zone->set_zone_name('Temporary checkout QA shipping');$zone->set_zone_order(0);$zone->save();$fixture['zone']=$zone->get_id();update_option('cv_checkout_fixture',$fixture,false);$method=$zone->add_shipping_method('free_shipping');$fixture['shipping_key']='woocommerce_free_shipping_'.$method.'_settings';update_option('cv_checkout_fixture',$fixture,false);update_option($fixture['shipping_key'],['enabled'=>'yes','title'=>'Free Shipping','requires'=>'min_amount','min_amount'=>'29.90','ignore_discounts'=>'no']);}
echo "Local free shipping enabled for fixture.\n";
