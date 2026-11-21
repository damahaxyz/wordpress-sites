<?php
/** Publish native, editable size tables using the captured reference data. */
if (get_stylesheet() !== 'courtvoro') { WP_CLI::error('CourtVoro theme must be active.'); }
if (wp_get_environment_type() === 'production' && (get_current_blog_id() !== 1 || untrailingslashit(home_url()) !== 'https://www.courtvoro.com')) { WP_CLI::error('Production CourtVoro site only.'); }
$page = get_page_by_path('size-guide');
if ($page && !get_post_meta($page->ID,'_courtvoro_size_guide_managed',true) && get_post_meta($page->ID,'_hoopvibe_footer_page',true) !== 'size-guide') { WP_CLI::error('Unexpected existing page; kept it unchanged.'); }
$data = json_decode(file_get_contents(get_theme_file_path('data/size-guide.json')),true,512,JSON_THROW_ON_ERROR);
if (count($data['tables']) !== 7 || array_sum(array_map(static fn($t)=>count($t['rows']),$data['tables'])) !== 44) { WP_CLI::error('Unexpected source table counts.'); }
$page_url = static function(string $slug): string { $p=get_page_by_path($slug);return $p && $p->post_status==='publish' ? get_permalink($p) : home_url('/'.$slug.'/'); };
$render_table = static function(int $index,string $title) use ($data): string {
    $table=$data['tables'][$index];
    $unit=static function(string $header): string {return preg_match('/\((cm|kg)\)/',$header) ? 'cm' : (preg_match('/\((in|lbs)\)/',$header) ? 'in' : '');};
    $attr=static fn(string $u): string=>$u ? ' data-size-unit-cell="'.$u.'"' : '';
    $html='<div class="cv-size-table-scroll" role="region" aria-label="'.esc_attr($title).' size chart, scroll horizontally if needed" tabindex="0"><table class="cv-size-table"><caption>'.esc_html($title).' · Body measurements</caption><thead><tr>';
    foreach($table['headers'] as $header){
        $label=str_replace(['Size Label','Age Scale'],['Size','Age'],$header);
        $html.='<th scope="col"'.$attr($unit($header)).'>'.esc_html($label).'</th>';
    }
    $html.='</tr></thead><tbody>';
    foreach($table['rows'] as $row){
        if(count($row)!==count($table['headers'])){WP_CLI::error('Source table column mismatch.');}
        $html.='<tr>';
        foreach($row as $i=>$value){$tag=$i===0?'th':'td';$html.='<'.$tag.($i===0?' scope="row"':'').$attr($unit($table['headers'][$i])).'>'.esc_html($value).'</'.$tag.'>';}
        $html.='</tr>';
    }
    return $html.'</tbody></table></div>';
};
$groups=[
 'men'=>['label'=>'Men','title'=>"Men’s jerseys & tops",'description'=>'Compare your chest and waist measurements, then check the jersey’s fit and product-specific size information.','tables'=>[4=>"Men’s jerseys & tops"]],
 'women'=>['label'=>'Women','title'=>"Women’s jerseys & tops",'description'=>'Use your bust and waist measurements. US, UK and EU labels are shown alongside the measurement ranges.','tables'=>[3=>"Women’s jerseys & tops"]],
 'youth'=>['label'=>'Youth','title'=>'Youth sizing','description'=>'Age is a starting point. Use height, chest and waist measurements to choose between youth sizes.','tables'=>[2=>'Youth · approximately 7–16 years']],
 'kids'=>['label'=>'Kids','title'=>'Kids sizing','description'=>'Compare height, chest and waist rather than relying on age alone. Leave room for a comfortable fit.','tables'=>[1=>'Kids · 2–12 years']],
 'baby'=>['label'=>'Baby','title'=>'Baby & toddler sizing','description'=>'Use height and weight together. Age ranges are approximate and do not replace your child’s measurements.','tables'=>[0=>'Baby · 0–24 months']],
 'shorts'=>['label'=>'Shorts','title'=>'Shorts sizing','description'=>'Measure around your natural waist and compare the appropriate chart below.','tables'=>[5=>"Men’s shorts",6=>"Women’s shorts"]],
];
ob_start();
?>
<!-- wp:html -->
<header class="cv-size-heading">
 <div><p class="hv-kicker">COURTVORO FIT GUIDE</p><h1>Size guide</h1><p>Find your game-day fit. Compare body measurements across adult and junior sizes, with metric and imperial units in one place.</p></div>
 <div class="cv-size-intro-note"><span>START WITH YOUR MEASUREMENTS</span><p>A size letter is only the starting point. Check the individual jersey’s size chart and fit details before choosing.</p></div>
</header>
<section class="cv-size-charts" aria-labelledby="cv-size-chart-title" data-size-guide>
 <div class="cv-size-chart-top"><h2 id="cv-size-chart-title">Find your size</h2><div class="cv-size-units" aria-label="Measurement units" hidden><button type="button" data-size-unit="cm" aria-pressed="true">cm / kg</button><button type="button" data-size-unit="in" aria-pressed="false">in / lb</button></div></div>
 <nav class="cv-size-tabs" aria-label="Choose a size chart"><?php foreach($groups as $key=>$group): ?><a id="cv-size-tab-<?php echo esc_attr($key); ?>" href="#cv-size-<?php echo esc_attr($key); ?>"><?php echo esc_html($group['label']); ?></a><?php endforeach; ?></nav>
 <p class="cv-size-table-note">Body measurements, not flat garment measurements. On small screens, swipe within a chart to see every column.</p>
 <?php foreach($groups as $key=>$group): ?>
 <section id="cv-size-<?php echo esc_attr($key); ?>" class="cv-size-panel" aria-labelledby="cv-size-panel-title-<?php echo esc_attr($key); ?>">
  <header><h3 id="cv-size-panel-title-<?php echo esc_attr($key); ?>"><?php echo esc_html($group['title']); ?></h3><p><?php echo esc_html($group['description']); ?></p></header>
  <?php foreach($group['tables'] as $index=>$title){ echo $render_table($index,$title); } ?>
 </section>
 <?php endforeach; ?>
 <p class="cv-size-footnote">XXL may also be labelled 2XL. For 3XL and above, or a style with its own sizing, use the measurements on the product page or ask us for help.</p>
</section>
<section class="cv-size-measure" aria-labelledby="cv-size-measure-title">
 <header><p class="hv-kicker">MEASURE ONCE. CHOOSE WITH CONFIDENCE.</p><h2 id="cv-size-measure-title">How to measure</h2><p>Use a soft tape measure over light clothing. Stand naturally and keep the tape level without pulling it tight.</p></header>
 <div class="cv-size-measure-grid">
  <article><span aria-hidden="true">01</span><h3>Chest / bust</h3><p>Measure around the fullest part of your chest or bust, keeping the tape under your arms and level across your back.</p></article>
  <article><span aria-hidden="true">02</span><h3>Waist</h3><p>Measure around your natural waist, usually the narrowest part of your torso. Relax and breathe normally.</p></article>
  <article><span aria-hidden="true">03</span><h3>Height & weight</h3><p>For junior sizes, measure height without shoes. For baby sizes, compare a recent weight measurement with the height range as well.</p></article>
 </div>
</section>
<section class="cv-size-help" aria-labelledby="cv-size-help-title">
 <div><p class="hv-kicker">A FEW FIT NOTES</p><h2 id="cv-size-help-title">Make room for your style.</h2><ul><li>Between sizes? Compare the next size up for a roomier fit or layering.</li><li>Player, fan, throwback and custom jersey cuts can differ. Product-specific measurements take priority over this general guide.</li><li>A flat chest width measures one side of a garment. Doubling it gives the garment’s circumference, which is different from your body measurement.</li></ul></div>
 <aside><h3>Need a hand choosing?</h3><p>Send us the product link, your chest or bust measurement and the fit you prefer. We can help you compare the available sizes.</p><a class="hv-button" href="<?php echo esc_url($page_url('contact-us')); ?>">Ask about sizing <span aria-hidden="true">→</span></a><a class="hv-text-link" href="<?php echo esc_url($page_url('returns-refunds')); ?>">Read our returns policy →</a></aside>
</section>
<!-- /wp:html -->
<?php
$html=ob_get_clean();
$id=wp_insert_post(wp_slash(['ID'=>$page?$page->ID:0,'post_type'=>'page','post_name'=>'size-guide','post_title'=>'Size Guide','post_status'=>'publish','post_content'=>$html]),true);
if(is_wp_error($id)){WP_CLI::error($id->get_error_message());}
update_post_meta($id,'_wp_page_template','page-templates/size-guide.php');
update_post_meta($id,'_courtvoro_size_guide_managed','0.2.19');
delete_post_meta($id,'_hoopvibe_footer_page');
WP_CLI::success('Size Guide published: '.get_permalink($id).' (7 charts, 44 rows; page '.$id.')');
