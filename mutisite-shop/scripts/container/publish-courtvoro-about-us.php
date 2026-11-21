<?php
/** Publish the editable About Us page to the current CourtVoro site. */
if (!function_exists('courtvoro_about_url') || get_stylesheet() !== 'courtvoro') { WP_CLI::error('CourtVoro theme must be active.'); }
if (wp_get_environment_type() === 'production' && (get_current_blog_id() !== 1 || untrailingslashit(home_url()) !== 'https://www.courtvoro.com')) { WP_CLI::error('Production CourtVoro site only.'); }
$page = get_page_by_path('aboutus');
if ($page && trim($page->post_content) && !get_post_meta($page->ID, '_courtvoro_about_managed', true)) { WP_CLI::error('Existing unmanaged About Us content found; kept it unchanged.'); }
$html = file_get_contents(get_theme_file_path('content/about-us.html'));
$category_url = static function(string $slug): string {
    $term = get_term_by('slug', $slug, 'product_cat');
    $url = $term ? get_term_link($term) : null;
    return $url && !is_wp_error($url) ? $url : wc_get_page_permalink('shop');
};
$page_url = static function(string $slug): string {
    $page = get_page_by_path($slug);
    return $page && $page->post_status === 'publish' ? get_permalink($page) : home_url('/' . $slug . '/');
};
$values = [
    'shop_url' => wc_get_page_permalink('shop'), 'size_url' => $page_url('size-guide'),
    'returns_url' => $page_url('returns-refunds'), 'custom_url' => $category_url('custom-jerseys'), 'ncaa_url' => $category_url('ncaa'),
    'shipping_url' => $page_url('shipping-delivery'), 'contact_url' => $page_url('contact-us'),
    'interior_image' => get_theme_file_uri('assets/about-courtvoro-interior.webp'),
    'details_image' => get_theme_file_uri('assets/about-courtvoro-details.webp'),
    'jerseys_image' => get_theme_file_uri('assets/about-courtvoro-jerseys.webp'),
];
foreach ($values as $key => $value) { $html = str_replace('{{' . $key . '}}', esc_url($value), $html); }
if (str_contains($html, '{{')) { WP_CLI::error('Unresolved page content placeholder.'); }
$id = wp_insert_post(wp_slash(['ID'=>$page ? $page->ID : 0,'post_type'=>'page','post_name'=>'aboutus','post_title'=>'About Us','post_status'=>'publish','post_content'=>$html]),true);
if (is_wp_error($id)) { WP_CLI::error($id->get_error_message()); }
update_post_meta($id,'_wp_page_template','page-templates/about-us.php');
update_post_meta($id,'_courtvoro_about_managed',true);
update_post_meta($id,'_courtvoro_about_version','0.2.18');
WP_CLI::success('Published About Us: ' . get_permalink($id) . ' (page ' . $id . ')');
