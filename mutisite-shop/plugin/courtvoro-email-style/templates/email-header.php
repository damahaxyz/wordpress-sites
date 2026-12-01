<?php
/** Classic email shell. Based on WooCommerce email-header.php @version 10.7.0; business templates remain upstream. */
defined('ABSPATH') || exit;
$store_name = $store_name ?? get_bloginfo('name', 'display');
$logo = \CourtVoro\EmailStyle\Branding::logo();
$logo_link = apply_filters('woocommerce_email_header_image_url', home_url('/'));
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=<?php bloginfo('charset'); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="color-scheme" content="light dark" />
    <meta name="supported-color-schemes" content="light dark" />
    <title><?php echo esc_html($store_name); ?></title>
</head>
<body style="margin:0; padding:0;" class="cve-email">
<table id="outer_wrapper" width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation"><tr><td align="center" class="cve-outer-cell">
<!--[if mso]><table width="640" cellpadding="0" cellspacing="0" role="presentation"><tr><td><![endif]-->
<div id="wrapper" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
<table id="inner_wrapper" width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr><td id="template_header_image" align="left">
    <?php if ($logo_link) : ?><a href="<?php echo esc_url($logo_link); ?>" style="display:inline-block; text-decoration:none;"><?php endif; ?>
    <img src="<?php echo esc_url($logo); ?>" width="224" height="54" alt="<?php echo esc_attr($store_name); ?>" style="display:block; width:224px; max-width:100%; height:auto;" />
    <?php if ($logo_link) : ?></a><?php endif; ?>
</td></tr>
<tr><td>
<table id="template_container" width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr><td>
<table id="template_header" width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation"><tr><td id="header_wrapper">
    <p class="cve-eyebrow"><?php echo esc_html($store_name); ?></p>
    <h1><?php echo esc_html($email_heading); ?></h1>
</td></tr></table>
</td></tr>
<tr><td>
<table id="template_body" width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation"><tr><td id="body_content">
<table width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation"><tr><td id="body_content_inner_cell">
<div id="body_content_inner">
