<?php
/**
 * Template Name: HoopGrid Full-Width Editorial
 *
 * Used by rich brand pages such as About Us and Size Guide.
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>
<div class="hg-editorial-wrap">
    <?php
    while (have_posts()) :
        the_post();
        the_content();
    endwhile;
    ?>
</div>
<?php
get_footer();
