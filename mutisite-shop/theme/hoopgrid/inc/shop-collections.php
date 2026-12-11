<?php
/**
 * Curated indexable Shop Collections & Buying Guides (portrait-risk-free: edition, cut & audience only).
 * Integrates with SEO Control's featured_urls, shop title/description, BreadcrumbList, and FAQPage JSON-LD.
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Curated single-facet shop collections eligible for SEO indexing & Sitemap inclusion.
 * Organized by query parameter key (hg_edition, hg_cut, hg_audience) -> term slug.
 *
 * @return array<string, array<string, array<string, mixed>>>
 */
function hoopgrid_featured_collection_catalog(): array {
    return [
        'hg_cut' => [
            'swingman' => [
                'h1'          => __('NBA Swingman Basketball Jerseys', 'hoopgrid'),
                'title'       => __('NBA Swingman Basketball Jerseys', 'hoopgrid'),
                'description' => __('Shop NBA Swingman basketball jerseys across all 30 teams at HoopVero. Breathable double-knit mesh, tailored athletic fit, and custom name-and-number options.', 'hoopgrid'),
                'intro'       => __('Double-knit breathable mesh with heat-applied twill lettering and numbers in an athletic tailored cut.', 'hoopgrid'),
                'guide_title' => __('Choosing an NBA Swingman Jersey', 'hoopgrid'),
                'guide_desc'  => __('Swingman jerseys sit at the sweet spot between game-day structure and everyday comfort. Built with midweight double-knit mesh and crisp twill graphics, they hold their shape whether worn solo on court or layered over a tee.', 'hoopgrid'),
                'tips'        => [
                    [__('Compare Swingman vs. Fast Break fit', 'hoopgrid'), __('Swingman uses a slightly more structured athletic drape than Fast Break. If you plan to layer over a hoodie, size up one step or verify chest width in the Size Guide.', 'hoopgrid')],
                    [__('Filter by edition and colorway', 'hoopgrid'), __('Use the sidebar to combine Swingman with Icon, Association, Statement, City Edition, or Hardwood Classics to narrow down your exact uniform style.', 'hoopgrid')],
                    [__('Check back-view details', 'hoopgrid'), __('Hover any jersey card or open the product gallery to compare back lettering, number outlines, and side-panel trim before selecting your size.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('How does a Swingman jersey fit compared to a standard tee?', 'hoopgrid'), __('Swingman jerseys feature a tailored athletic cut with slightly longer body length. Measure a favorite top flat across the chest and compare it with our Size Guide chart.', 'hoopgrid')],
                    [__('Are custom name-and-number options available in Swingman?', 'hoopgrid'), __('Yes. Filter by Custom Jerseys or open any customizable Swingman listing to preview your own uppercase name and number (0–99) live on the back before checkout.', 'hoopgrid')],
                    [__('How should I wash a Swingman mesh jersey?', 'hoopgrid'), __('Turn the jersey inside out, machine wash cold on a gentle cycle with similar colors, and hang dry to protect the applied twill lettering and numbers.', 'hoopgrid')],
                ],
            ],
            'fast-break' => [
                'h1'          => __('NBA Fast Break Basketball Jerseys', 'hoopgrid'),
                'title'       => __('NBA Fast Break Basketball Jerseys', 'hoopgrid'),
                'description' => __('Shop lightweight NBA Fast Break jerseys at HoopVero. Soft FanFit polyester drape across all 30 teams in Icon, Association, Statement, and City Edition styles.', 'hoopgrid'),
                'intro'       => __('Lightweight, soft polyester fabric in a streamlined everyday FanFit cut designed for all-day comfort.', 'hoopgrid'),
                'guide_title' => __('What to Know About Fast Break Jerseys', 'hoopgrid'),
                'guide_desc'  => __('Fast Break jerseys prioritize lightweight breathability and effortless everyday wear. Their flexible fabric and streamlined shoulder profile make them a go-to option for warm weather, watch parties, and casual layering.', 'hoopgrid'),
                'tips'        => [
                    [__('Pick your preferred weight', 'hoopgrid'), __('Choose Fast Break if you want a softer, lighter feel than traditional midweight mesh. It folds compactly for travel and dries quickly after washing.', 'hoopgrid')],
                    [__('Verify audience sizing first', 'hoopgrid'), __('Select Men, Women, Youth, or Kids in the sidebar before choosing a size letter so measurements match the wearer.', 'hoopgrid')],
                    [__('Match team colors by edition', 'hoopgrid'), __('Pair Fast Break with Icon Edition for primary team colors, Association for crisp white, or City Edition for seasonal local graphics.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('What is the difference between Fast Break and Swingman?', 'hoopgrid'), __('Fast Break uses a lighter, softer polyester drape for relaxed everyday comfort, while Swingman uses slightly heavier double-knit mesh with more structured athletic tailoring.', 'hoopgrid')],
                    [__('Do Fast Break jerseys run true to size?', 'hoopgrid'), __('Most shoppers take their usual top size for a relaxed everyday fit. Check chest width and body length on the product page Size Calculator for the closest match.', 'hoopgrid')],
                    [__('Can I return or exchange if the fit feels off?', 'hoopgrid'), __('Unworn standard jerseys in original condition are eligible for returns or size exchanges within 30 days of delivery.', 'hoopgrid')],
                ],
            ],
            'replica' => [
                'h1'          => __('NBA Replica Basketball Jerseys', 'hoopgrid'),
                'title'       => __('NBA Replica Basketball Jerseys', 'hoopgrid'),
                'description' => __('Explore NBA Replica basketball jerseys at HoopVero. Classic fan-ready team colors and breathable everyday fabrics across iconic basketball styles.', 'hoopgrid'),
                'intro'       => __('Easy-wearing fan jerseys featuring classic team colorways and lightweight everyday construction.', 'hoopgrid'),
                'guide_title' => __('Choosing an NBA Replica Jersey', 'hoopgrid'),
                'guide_desc'  => __('Replica jerseys offer a straightforward, accessible way to rep your team colors with wider shoulder straps and comfortable everyday fabric. Compare chest measurements across cuts to pick the silhouette you prefer.', 'hoopgrid'),
                'tips'        => [
                    [__('Compare shoulder and neckline shape', 'hoopgrid'), __('Open the front and back photos to check strap width, trim style, and lettering layout before choosing your size.', 'hoopgrid')],
                    [__('Check size chart by audience', 'hoopgrid'), __('Filter by Men, Women, or Youth first, then match chest and length numbers against a jersey or tee you already wear.', 'hoopgrid')],
                    [__('Explore related cuts', 'hoopgrid'), __('If you want a wider selection for a specific team or edition, compare Swingman and Fast Break options in the sidebar.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('How does a Replica cut compare with Swingman?', 'hoopgrid'), __('Replica jerseys generally have a relaxed, wider-shoulder fan silhouette, whereas Swingman offers a more tailored double-knit athletic cut.', 'hoopgrid')],
                    [__('How do I care for a Replica jersey?', 'hoopgrid'), __('Wash cold inside out on a gentle cycle and air dry to keep team graphics and colors sharp.', 'hoopgrid')],
                ],
            ],
        ],
        'hg_edition' => [
            'city-edition' => [
                'h1'          => __('NBA City Edition Jerseys', 'hoopgrid'),
                'title'       => __('NBA City Edition Jerseys', 'hoopgrid'),
                'description' => __('Shop seasonal NBA City Edition basketball jerseys at HoopVero. Local-heritage colorways, skyline motifs, and alternate designs across all 30 franchises.', 'hoopgrid'),
                'intro'       => __('Seasonal alternate uniforms celebrating each franchise’s city culture, local typography, and distinct color stories.', 'hoopgrid'),
                'guide_title' => __('What Makes a Jersey City Edition?', 'hoopgrid'),
                'guide_desc'  => __('City Edition jerseys change from season to season, drawing inspiration from local landmarks, city nicknames, music, and franchise history. Because designs evolve every year, filtering by team and colorway is the quickest way to pinpoint a specific release.', 'hoopgrid'),
                'tips'        => [
                    [__('Start with team and colorway', 'hoopgrid'), __('Pick your franchise in Categories, then narrow by base color or season to compare front wordmarks and side-panel details.', 'hoopgrid')],
                    [__('Inspect both front and back views', 'hoopgrid'), __('Two City Edition seasons can share a dark base color while using completely different chest scripts, trim, and number styles.', 'hoopgrid')],
                    [__('Confirm cut and audience', 'hoopgrid'), __('Choose Swingman or Fast Break and select Men, Women, or Youth so the measurements match how you plan to wear it.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('How is City Edition different from Icon Edition?', 'hoopgrid'), __('Icon Edition represents each team’s signature primary-color uniform, while City Edition introduces creative seasonal designs inspired by local city culture and heritage.', 'hoopgrid')],
                    [__('Can I personalize a City Edition jersey?', 'hoopgrid'), __('Yes—look for Custom listings within City Edition to enter your own name and number with live back-of-jersey preview before adding to cart.', 'hoopgrid')],
                    [__('Why do the same team’s City Edition jerseys look different?', 'hoopgrid'), __('Franchises refresh their City Edition theme across seasons, so checking the product photos and season tag ensures you get the exact edition you want.', 'hoopgrid')],
                ],
            ],
            'hardwood-classics' => [
                'h1'          => __('NBA Hardwood Classics Jerseys', 'hoopgrid'),
                'title'       => __('NBA Hardwood Classics Jerseys', 'hoopgrid'),
                'description' => __('Shop retro NBA Hardwood Classics basketball jerseys at HoopVero. Archival wordmarks, vintage pinstripes, and throwback team colorways from iconic eras.', 'hoopgrid'),
                'intro'       => __('Archival throwback uniforms reviving vintage team scripts, classic pinstripes, and memorable basketball eras.', 'hoopgrid'),
                'guide_title' => __('Finding the Right Hardwood Classics Era', 'hoopgrid'),
                'guide_desc'  => __('Hardwood Classics bring back iconic 1980s, 1990s, and 2000s uniform designs—from bold pinstripes and oversized chest scripts to historic franchise color palettes. Compare collar trim, side stripes, and cut measurements before ordering.', 'hoopgrid'),
                'tips'        => [
                    [__('Filter by team or colorway', 'hoopgrid'), __('Use Categories to select your franchise or filter by Colorway (such as Purple, Teal, Black, or Red) to spot classic throwback palettes quickly.', 'hoopgrid')],
                    [__('Check the uniform era details', 'hoopgrid'), __('Compare front wordmarks, collar striping, and number outlines across listings to identify the exact throwback look you have in mind.', 'hoopgrid')],
                    [__('Size by the modern cut', 'hoopgrid'), __('Retro styling defines the visual look, while the listed cut (Swingman, Fast Break, or Replica) and our Size Guide determine the exact fit.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('What is the difference between Hardwood Classics and Classic Edition?', 'hoopgrid'), __('Hardwood Classics focuses on archival throwback uniforms and historic franchise eras, while Classic Edition refers to modern on-court revivals of earlier team looks.', 'hoopgrid')],
                    [__('Do Hardwood Classics jerseys fit like modern jerseys?', 'hoopgrid'), __('Fit follows the product’s listed cut and audience. Use our interactive Size Calculator on any product page to compare chest width and length.', 'hoopgrid')],
                    [__('Are youth and women’s Hardwood Classics available?', 'hoopgrid'), __('Use the Audience filter in the sidebar to see currently available Men’s, Women’s, Youth, and Unisex throwback listings.', 'hoopgrid')],
                ],
            ],
            'icon-edition' => [
                'h1'          => __('NBA Icon Edition Jerseys', 'hoopgrid'),
                'title'       => __('NBA Icon Edition Jerseys', 'hoopgrid'),
                'description' => __('Shop primary-color NBA Icon Edition jerseys across all 30 teams at HoopVero. Signature franchise uniforms in Swingman, Fast Break, and custom styles.', 'hoopgrid'),
                'intro'       => __('Each franchise’s signature primary-color uniform—the most recognizable look across all 30 teams.', 'hoopgrid'),
                'guide_title' => __('Why Start with Icon Edition?', 'hoopgrid'),
                'guide_desc'  => __('Icon Edition showcases every team’s unmistakable primary colors. It is the most popular starting point for a first jersey, a gift, or a clean everyday game-day uniform.', 'hoopgrid'),
                'tips'        => [
                    [__('Select your team first', 'hoopgrid'), __('Pick your franchise in Categories to compare primary-color Icon listings across seasons, cuts, and custom options.', 'hoopgrid')],
                    [__('Choose Swingman or Fast Break', 'hoopgrid'), __('Select Swingman for structured double-knit mesh or Fast Break for a lighter, relaxed everyday drape.', 'hoopgrid')],
                    [__('Verify audience before size', 'hoopgrid'), __('Filter by Men, Women, Youth, or Kids so the available size options match the person wearing the jersey.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('How does Icon Edition compare with Association Edition?', 'hoopgrid'), __('Icon Edition uses the team’s primary color as the base, while Association Edition uses a crisp white base with team-colored lettering and trim.', 'hoopgrid')],
                    [__('Can I customize an Icon Edition jersey?', 'hoopgrid'), __('Yes. Many franchises offer customizable Icon Edition styles where you can enter your own name and number and preview the back live.', 'hoopgrid')],
                ],
            ],
            'statement-edition' => [
                'h1'          => __('NBA Statement Edition Jerseys', 'hoopgrid'),
                'title'       => __('NBA Statement Edition Jerseys', 'hoopgrid'),
                'description' => __('Shop bold NBA Statement Edition basketball jerseys at HoopVero. High-contrast alternate colorways across all 30 teams in Swingman, Fast Break, and custom cuts.', 'hoopgrid'),
                'intro'       => __('High-contrast alternate uniforms built around bold secondary colors, dark bases, and standout chest lettering.', 'hoopgrid'),
                'guide_title' => __('Comparing Statement Edition Designs', 'hoopgrid'),
                'guide_desc'  => __('Statement Edition uniforms bring an aggressive alternate look—often featuring black, charcoal, or bold secondary team colors with crisp contrast trim. They pair easily with everyday streetwear as well as game-day outfits.', 'hoopgrid'),
                'tips'        => [
                    [__('Filter by colorway for streetwear pairing', 'hoopgrid'), __('Combine Statement Edition with Black, Red, Blue, or Purple in the Colorway filter to find bold alternate looks fast.', 'hoopgrid')],
                    [__('Check collar and side-panel contrast', 'hoopgrid'), __('Open the gallery to compare front and back trim details across different seasons of your team’s Statement uniform.', 'hoopgrid')],
                    [__('Check size for layering', 'hoopgrid'), __('If you plan to wear a dark Statement jersey over a hoodie or long-sleeve tee, compare chest width in the Size Guide.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('How is Statement Edition different from City Edition?', 'hoopgrid'), __('Statement Edition is a team’s core bold alternate uniform worn across multiple seasons, whereas City Edition changes themes annually to spotlight local culture.', 'hoopgrid')],
                    [__('Are Statement Edition jerseys available in custom styles?', 'hoopgrid'), __('Yes, filter by Custom Jerseys or check your team’s Statement listings for live name-and-number personalization.', 'hoopgrid')],
                ],
            ],
            'association-edition' => [
                'h1'          => __('NBA Association Edition Jerseys', 'hoopgrid'),
                'title'       => __('NBA Association Edition Jerseys', 'hoopgrid'),
                'description' => __('Shop crisp white NBA Association Edition jerseys at HoopVero. Clean white uniforms with signature team lettering and trim across all 30 franchises.', 'hoopgrid'),
                'intro'       => __('Clean white-base uniforms accented with each franchise’s signature chest wordmark, number outlines, and collar trim.', 'hoopgrid'),
                'guide_title' => __('Shopping Association Edition Jerseys', 'hoopgrid'),
                'guide_desc'  => __('Association Edition is the classic white basketball uniform family shared across the league. Every franchise brings its identity through the chest script, number shadows, and side striping.', 'hoopgrid'),
                'tips'        => [
                    [__('Compare trim and lettering details', 'hoopgrid'), __('Inspect front and back product photos to compare collar colors, number outlines, and side-panel accents across seasons.', 'hoopgrid')],
                    [__('Plan your base layer', 'hoopgrid'), __('White mesh looks sharp over a matching white tee or worn solo. Check measurements if you prefer extra room for layering.', 'hoopgrid')],
                    [__('Follow gentle cold-wash care', 'hoopgrid'), __('Wash white jerseys inside out with similar light colors in cold water and air dry to keep trim bright.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('Is every white NBA jersey an Association Edition?', 'hoopgrid'), __('Not always—white bases also appear in City Edition and Classic Edition. Filtering by Association Edition shows the core white uniform lineup.', 'hoopgrid')],
                    [__('Can I order a custom Association Edition jersey?', 'hoopgrid'), __('Yes, check customizable Association listings for your team to preview custom name and number placement live.', 'hoopgrid')],
                ],
            ],
            'classic-edition' => [
                'h1'          => __('NBA Classic Edition Jerseys', 'hoopgrid'),
                'title'       => __('NBA Classic Edition Jerseys', 'hoopgrid'),
                'description' => __('Shop NBA Classic Edition jerseys at HoopVero. Heritage team uniforms reviving iconic vintage scripts, anniversary colorways, and throwback trim.', 'hoopgrid'),
                'intro'       => __('Heritage team uniforms bringing historic colorways, vintage wordmarks, and anniversary throwbacks back to the court.', 'hoopgrid'),
                'guide_title' => __('Exploring Classic Edition Uniforms', 'hoopgrid'),
                'guide_desc'  => __('Classic Edition revives beloved historical team uniforms for modern rotations—combining nostalgic chest scripts and vintage palettes with current breathable jersey cuts.', 'hoopgrid'),
                'tips'        => [
                    [__('Check the uniform era and trim', 'hoopgrid'), __('Filter by team to see which historic wordmarks and anniversary colorways are available.', 'hoopgrid')],
                    [__('Confirm the listed cut', 'hoopgrid'), __('Use the Cut filter and Size Guide to verify whether you prefer Swingman’s tailored mesh or Fast Break’s lighter drape.', 'hoopgrid')],
                    [__('Pair with Hardwood Classics', 'hoopgrid'), __('If you are browsing for vintage basketball aesthetics, also explore our Hardwood Classics and Retro collections.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('How is Classic Edition different from Hardwood Classics?', 'hoopgrid'), __('Classic Edition revives historic team designs for modern seasons, while Hardwood Classics covers a broader archive of vintage throwback eras.', 'hoopgrid')],
                    [__('Do Classic Edition jerseys use modern sizing?', 'hoopgrid'), __('Yes, sizing follows the current product’s listed cut and audience measurements.', 'hoopgrid')],
                ],
            ],
            'retro' => [
                'h1'          => __('Retro NBA Basketball Jerseys', 'hoopgrid'),
                'title'       => __('Retro NBA Basketball Jerseys', 'hoopgrid'),
                'description' => __('Shop vintage-inspired Retro NBA basketball jerseys at HoopVero. Throwback mesh styles, classic team scripts, and nostalgic color palettes.', 'hoopgrid'),
                'intro'       => __('Vintage-inspired basketball jerseys featuring old-school color palettes, bold graphics, and nostalgic trim.', 'hoopgrid'),
                'guide_title' => __('Picking a Retro Basketball Jersey', 'hoopgrid'),
                'guide_desc'  => __('Our Retro collection gathers vintage-styled basketball jerseys with throwback lettering, retro color blocking, and classic court silhouettes—ideal for collectors and everyday streetwear.', 'hoopgrid'),
                'tips'        => [
                    [__('Browse by colorway or team', 'hoopgrid'), __('Use the Colorway filter to explore retro Purple, Teal, Gold, or Classic Red palettes across franchises.', 'hoopgrid')],
                    [__('Check both front and back photos', 'hoopgrid'), __('Inspect chest scripts, collar ribs, and back numbering before selecting your size.', 'hoopgrid')],
                    [__('Compare with Hardwood Classics', 'hoopgrid'), __('Check Hardwood Classics as well if you are looking for additional archival throwback styles.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('How do Retro jerseys fit?', 'hoopgrid'), __('Check the listed cut and chest measurements on the product page. For a looser 90s streetwear drape, consider sizing up one step.', 'hoopgrid')],
                    [__('Are Retro jerseys covered by the quality guarantee?', 'hoopgrid'), __('Yes, every jersey at HoopVero is backed by our 365-day limited quality guarantee against defects in fabric, stitching, or graphics.', 'hoopgrid')],
                ],
            ],
            'earned-edition' => [
                'h1'          => __('NBA Earned Edition Jerseys', 'hoopgrid'),
                'title'       => __('NBA Earned Edition Jerseys', 'hoopgrid'),
                'description' => __('Shop playoff-inspired NBA Earned Edition jerseys at HoopVero. Distinctive alternate colorways and postseason uniform designs across qualifying teams.', 'hoopgrid'),
                'intro'       => __('Playoff-inspired alternate uniforms featuring distinctive color twists on familiar team identities.', 'hoopgrid'),
                'guide_title' => __('About Earned Edition Uniforms', 'hoopgrid'),
                'guide_desc'  => __('Earned Edition uniforms celebrate postseason-qualifying franchises with creative alternate palettes and remixed lettering. Filter by team to inspect available colorways and sizes.', 'hoopgrid'),
                'tips'        => [
                    [__('Filter by team first', 'hoopgrid'), __('Select your franchise in Categories to see the available Earned Edition releases.', 'hoopgrid')],
                    [__('Compare alternate colorways', 'hoopgrid'), __('Check the product gallery to distinguish Earned Edition palettes from Statement and City Edition alternates.', 'hoopgrid')],
                    [__('Verify size availability', 'hoopgrid'), __('Check the product page Size Calculator to confirm measurements before ordering.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('Is Earned Edition the same as Statement Edition?', 'hoopgrid'), __('No, they are separate alternate editions with distinct colorways and trim details.', 'hoopgrid')],
                    [__('Why do some teams have fewer Earned Edition listings?', 'hoopgrid'), __('Earned Edition releases were originally created for playoff-qualifying franchises in specific seasons.', 'hoopgrid')],
                ],
            ],
            'fashion' => [
                'h1'          => __('NBA Fashion Basketball Jerseys', 'hoopgrid'),
                'title'       => __('NBA Fashion Basketball Jerseys', 'hoopgrid'),
                'description' => __('Shop streetwear-ready NBA Fashion basketball jerseys at HoopVero. Graphic alternates, unique color palettes, and relaxed off-court silhouettes.', 'hoopgrid'),
                'intro'       => __('Off-court graphic basketball jerseys with bold palettes and streetwear-friendly silhouettes.', 'hoopgrid'),
                'guide_title' => __('Styling a Fashion Basketball Jersey', 'hoopgrid'),
                'guide_desc'  => __('Fashion jerseys put visual impact and everyday styling first—from bold graphic prints to non-traditional colorways that pair cleanly with hoodies, tees, and sneakers.', 'hoopgrid'),
                'tips'        => [
                    [__('Start with your outfit palette', 'hoopgrid'), __('Use the Colorway filter to match Black, White, or standout accent colors with your wardrobe.', 'hoopgrid')],
                    [__('Inspect front and back graphics', 'hoopgrid'), __('Open the gallery to check chest lettering, back artwork, and neckline finish.', 'hoopgrid')],
                    [__('Leave room for layering', 'hoopgrid'), __('If wearing over a hoodie, compare chest width and body length against a loose top you already own.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('Do Fashion jerseys have a standard fit?', 'hoopgrid'), __('Fit varies by silhouette. Check the product’s listed cut and Size Guide measurements for the most accurate fit.', 'hoopgrid')],
                    [__('Where can I find standard team colors?', 'hoopgrid'), __('Browse Icon Edition for primary team colors or Association Edition for crisp white uniforms.', 'hoopgrid')],
                ],
            ],
            'jordan-edition' => [
                'h1'          => __('Jumpman & Jordan Edition Basketball Jerseys', 'hoopgrid'),
                'title'       => __('Jumpman & Jordan Edition Basketball Jerseys', 'hoopgrid'),
                'description' => __('Shop Jordan Edition NBA basketball jerseys at HoopVero. Distinctive Jumpman-accented team uniforms in Swingman and Fast Break cuts.', 'hoopgrid'),
                'intro'       => __('Team uniforms accented with Jumpman detailing and bold alternate colorways.', 'hoopgrid'),
                'guide_title' => __('Checking Jordan Edition Details', 'hoopgrid'),
                'guide_desc'  => __('Jordan Edition listings highlight uniforms carrying Jumpman chest detailing alongside team colorways and trim. Compare the gallery photos, cut, and audience measurements before choosing your size.', 'hoopgrid'),
                'tips'        => [
                    [__('Inspect upper-chest and back photos', 'hoopgrid'), __('Open the gallery to check trim details, lettering, and back numbering.', 'hoopgrid')],
                    [__('Filter by team and cut', 'hoopgrid'), __('Narrow by franchise and Swingman vs. Fast Break cut to find your preferred fabric feel.', 'hoopgrid')],
                    [__('Match measurements to your fit', 'hoopgrid'), __('Use the Size Guide for the exact audience and cut listed on the product page.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('Does Jordan Edition change jersey sizing?', 'hoopgrid'), __('Sizing follows the jersey’s listed cut and audience. Compare chest and length measurements on the product page.', 'hoopgrid')],
                    [__('Can Statement Edition jerseys also carry Jumpman detailing?', 'hoopgrid'), __('Yes, many Statement Edition designs feature Jumpman accents—check each listing’s gallery photos to confirm.', 'hoopgrid')],
                ],
            ],
        ],
        'hg_audience' => [
            'men' => [
                'h1'          => __("Men's NBA Basketball Jerseys", 'hoopgrid'),
                'title'       => __("Men's NBA Basketball Jerseys", 'hoopgrid'),
                'description' => __("Shop Men's NBA basketball jerseys across all 30 teams at HoopVero. Swingman, Fast Break, City Edition, Hardwood Classics, and custom jerseys in full adult sizing.", 'hoopgrid'),
                'intro'       => __('Full adult sizing across all 30 franchises—including Swingman, Fast Break, throwbacks, and custom name-and-number jerseys.', 'hoopgrid'),
                'guide_title' => __("Choosing the Right Men's Jersey Fit", 'hoopgrid'),
                'guide_desc'  => __("Men's NBA jerseys are tailored for an athletic court-ready profile with extra torso length. Whether you wear yours solo on court or layered over a tee or hoodie, checking chest width against our Size Guide guarantees a clean fit.", 'hoopgrid'),
                'tips'        => [
                    [__('Measure chest width flat', 'hoopgrid'), __('Lay a favorite jersey or t-shirt flat, measure armpit-to-armpit, and match that number to our Men’s Size Guide.', 'hoopgrid')],
                    [__('Pick your preferred cut', 'hoopgrid'), __('Choose Swingman for structured double-knit mesh or Fast Break for a lighter, softer everyday drape.', 'hoopgrid')],
                    [__('Account for hoodie layering', 'hoopgrid'), __('If you plan to layer over a midweight hoodie, going one size up provides comfortable shoulder and armhole room.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__("What sizes are available in Men's jerseys?", 'hoopgrid'), __('Most listings span S through 3XL (with extended sizes on select styles). Check the size selector on each product page for exact availability.', 'hoopgrid')],
                    [__('Do Men’s Swingman and Fast Break sizes match?', 'hoopgrid'), __('Chest widths are similar, though Swingman feels slightly more structured while Fast Break drapes lighter. Use the product page Size Calculator for a tailored recommendation.', 'hoopgrid')],
                    [__('Are volume discounts applied automatically?', 'hoopgrid'), __('Yes—qualifying multi-jersey orders receive automatic cart discounts with no promo code needed.', 'hoopgrid')],
                ],
            ],
            'women' => [
                'h1'          => __("Women's NBA Basketball Jerseys", 'hoopgrid'),
                'title'       => __("Women's NBA Basketball Jerseys", 'hoopgrid'),
                'description' => __("Shop tailored Women's NBA basketball jerseys at HoopVero. Team Icon, Association, Statement, City Edition, and throwback designs across NBA franchises.", 'hoopgrid'),
                'intro'       => __('Tailored women’s proportions with contoured armholes and a clean hip-length drape across team and throwback editions.', 'hoopgrid'),
                'guide_title' => __("Finding Your Women's Jersey Fit", 'hoopgrid'),
                'guide_desc'  => __("Women's NBA jerseys feature a more contoured waist, narrower shoulders, and shorter body length than standard Men's or Unisex cuts—giving a flattering, comfortable silhouette without excess fabric.", 'hoopgrid'),
                'tips'        => [
                    [__('Compare Women’s vs. Unisex fit', 'hoopgrid'), __('Choose Women’s for a tailored everyday shape; browse Unisex or Men’s if you prefer an oversized streetwear fit.', 'hoopgrid')],
                    [__('Check chest and length measurements', 'hoopgrid'), __('Compare your measurements with the Women’s section of our Size Guide before ordering.', 'hoopgrid')],
                    [__('Filter by colorway or edition', 'hoopgrid'), __('Use the sidebar to browse white Association, primary Icon, or seasonal City Edition designs.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__("How does a Women's jersey differ from a Unisex jersey?", 'hoopgrid'), __("Women's cuts have narrower shoulders, contoured sides, and a shorter hem, whereas Unisex cuts follow a straighter, boxier basketball silhouette.", 'hoopgrid')],
                    [__('Can I exchange sizes if needed?', 'hoopgrid'), __('Yes, unworn standard jerseys can be returned or exchanged within 30 days of delivery.', 'hoopgrid')],
                ],
            ],
            'youth' => [
                'h1'          => __('Youth NBA Basketball Jerseys', 'hoopgrid'),
                'title'       => __('Youth NBA Basketball Jerseys', 'hoopgrid'),
                'description' => __('Shop Youth NBA basketball jerseys at HoopVero. Breathable mesh team uniforms, City Edition, and throwback styles sized for young basketball fans.', 'hoopgrid'),
                'intro'       => __('Breathable game-day and everyday basketball jerseys proportioned for young fans and junior players.', 'hoopgrid'),
                'guide_title' => __('Picking the Right Youth Jersey Size', 'hoopgrid'),
                'guide_desc'  => __('Youth jerseys use proportions built specifically for growing players and young fans—with balanced armhole openings and comfortable length for school, practice, or game day.', 'hoopgrid'),
                'tips'        => [
                    [__('Size with room to grow', 'hoopgrid'), __('If a young fan is between sizes or plans to layer over a t-shirt, choosing the next size up adds extra seasons of wear.', 'hoopgrid')],
                    [__('Check Youth vs. Kids sizing', 'hoopgrid'), __('Youth generally fits older children and pre-teens (S–XL), while Kids covers smaller junior sizes.', 'hoopgrid')],
                    [__('Use the Size Guide measurements', 'hoopgrid'), __('Measure a t-shirt they currently wear flat across the chest and compare it with our Youth chart.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__('What age range does Youth sizing cover?', 'hoopgrid'), __('Youth S through XL typically spans ages 8 to 16 depending on height and build. Chest width and length in our Size Guide give the most reliable match.', 'hoopgrid')],
                    [__('Are Youth jerseys easy to machine wash?', 'hoopgrid'), __('Yes—turn inside out, wash cold on a gentle cycle, and hang dry to keep team graphics looking fresh.', 'hoopgrid')],
                    [__('Can I personalize a Youth jersey?', 'hoopgrid'), __('Check customizable listings in Youth sizing to add a custom uppercase name and number with live preview.', 'hoopgrid')],
                ],
            ],
            'kids' => [
                'h1'          => __("Kids' NBA Basketball Jerseys", 'hoopgrid'),
                'title'       => __("Kids' NBA Basketball Jerseys", 'hoopgrid'),
                'description' => __("Shop Kids' NBA basketball jerseys at HoopVero. Soft, easy-care team jerseys in classic franchise colors built for younger basketball fans.", 'hoopgrid'),
                'intro'       => __('Soft, lightweight, easy-care team jerseys sized specifically for younger basketball fans.', 'hoopgrid'),
                'guide_title' => __("Choosing a Kids' Basketball Jersey", 'hoopgrid'),
                'guide_desc'  => __("Kids' jerseys feature lightweight fabrics and comfortable proportions designed for active play and easy everyday care. Compare chest width and length against a current top for the best fit.", 'hoopgrid'),
                'tips'        => [
                    [__('Leave comfort room for play', 'hoopgrid'), __('A slightly roomy fit makes it easy to slip over a t-shirt and leaves room for growth.', 'hoopgrid')],
                    [__('Compare with Youth sizing', 'hoopgrid'), __('If the child is at the top of the Kids chart, check Youth S for a longer fit.', 'hoopgrid')],
                    [__('Easy-care washing', 'hoopgrid'), __('Wash cold inside out and air dry to preserve lettering and bright team colors.', 'hoopgrid')],
                ],
                'faqs'        => [
                    [__("What is the difference between Kids' and Youth jerseys?", 'hoopgrid'), __("Kids' sizing is tailored for younger children, while Youth sizing steps up for older kids and pre-teens.", 'hoopgrid')],
                    [__('Are Kids’ jerseys eligible for returns?', 'hoopgrid'), __('Yes, unworn standard jerseys in original condition can be returned or exchanged within 30 days of delivery.', 'hoopgrid')],
                ],
            ],
            'unisex' => [
                'h1'          => __('Unisex NBA Basketball Jerseys', 'hoopgrid'),
                'title'       => __('Unisex NBA Basketball Jerseys', 'hoopgrid'),
                'description' => __('Shop Unisex NBA basketball jerseys at HoopVero. Classic straight-cut team uniforms, throwback editions, and live-preview custom name-and-number styles.', 'hoopgrid'),
                'intro'       => __('Classic straight-cut basketball silhouettes suited for any fan—spanning team editions, throwbacks, and custom styles.', 'hoopgrid'),
                'guide_title' => __('Sizing a Unisex Basketball Jersey', 'hoopgrid'),
                'guide_desc'  => __('Unisex jerseys use a straight, classic basketball cut that works effortlessly solo or layered over tees and hoodies. Because sizing follows standard adult chest widths, checking our Size Guide takes out all guesswork.', 'hoopgrid'),
                'tips'        => [
                    [__('Match chest width, not just size letters', 'hoopgrid'), __('Measure a favorite top flat across the chest and compare it with our Unisex/Adult Size Guide.', 'hoopgrid')],
                    [__('Choose your drape', 'hoopgrid'), __('Take your regular size for a classic relaxed basketball look, or size down one step if you prefer a closer fit.', 'hoopgrid')],
                    [__('Explore custom Unisex styles', 'hoopgrid'), sprintf(__('Many of our %s customizable team jerseys use Unisex sizing with live back-of-jersey preview.', 'hoopgrid'), function_exists('hoopgrid_get_catalog_counts') ? hoopgrid_get_catalog_counts()['custom_label'] : '300+')],
                ],
                'faqs'        => [
                    [__('How does Unisex sizing compare with Men’s sizing?', 'hoopgrid'), __('Unisex jerseys generally share the straight torso and chest measurements of standard Men’s basketball cuts.', 'hoopgrid')],
                    [__('Can women wear Unisex jerseys?', 'hoopgrid'), __('Yes—many women choose Unisex for a relaxed or oversized streetwear look, often sizing down one step from their usual Women’s size.', 'hoopgrid')],
                ],
            ],
        ],
    ];
}

/**
 * Return the list of normalized Featured Collection URLs for the current site.
 *
 * @return string[]
 */
function hoopgrid_featured_collection_urls(): array {
    $shop_url = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
    if ($shop_url === '') {
        return [];
    }
    $raw = [];
    foreach (hoopgrid_featured_collection_catalog() as $param => $items) {
        foreach (array_keys($items) as $slug) {
            $raw[] = add_query_arg([$param => [$slug]], $shop_url);
        }
    }
    if (class_exists('\SitemapControl\Featured_URLs') && class_exists('\SitemapControl\Settings')) {
        return \SitemapControl\Featured_URLs::normalize($raw, \SitemapControl\Settings::get())['urls'];
    }
    return $raw;
}

/**
 * Resolve a single-facet featured collection entry from a query array (e.g. $_GET).
 * Returns empty array if multiple facets, unsupported facets, sorting, or invalid values are present.
 *
 * @param array<string, mixed> $query
 * @return array<string, mixed>
 */
function hoopgrid_match_shop_collection(array $query): array {
    $catalog = hoopgrid_featured_collection_catalog();
    $relevant = [];
    foreach ($query as $k => $v) {
        $key = (string) $k;
        if (preg_match('/^(?:orderby|hg_[a-z0-9_-]+|min_price|max_price|rating_filter|filter_stock_status|filter_[a-z0-9_-]+|query_type_[a-z0-9_-]+)$/', $key)) {
            $relevant[$key] = $v;
        }
    }
    if (count($relevant) !== 1 || array_key_exists('orderby', $relevant)) {
        return [];
    }

    $param = (string) array_key_first($relevant);
    if (!isset($catalog[$param])) {
        return [];
    }

    $raw_vals = $relevant[$param];
    $vals     = is_array($raw_vals) ? $raw_vals : [$raw_vals];
    $vals     = array_values(array_unique(array_filter(array_map(static fn($x): string => sanitize_title((string) $x), $vals))));
    if (count($vals) !== 1) {
        return [];
    }

    $slug = $vals[0];
    if (!isset($catalog[$param][$slug])) {
        return [];
    }

    return $catalog[$param][$slug] + [
        'param' => $param,
        'slug'  => $slug,
    ];
}

/**
 * Get the active featured collection on the current /shop/ request (empty on search/paged/multi-facet).
 *
 * @return array<string, mixed>
 */
function hoopgrid_current_shop_collection(bool $allow_paged = false): array {
    if (!function_exists('is_shop') || !is_shop() || is_search()) {
        return [];
    }
    if (!$allow_paged && is_paged()) {
        return [];
    }
    $query = is_array($_GET) ? wp_unslash($_GET) : [];
    return hoopgrid_match_shop_collection($query);
}

/**
 * Dynamic H1 heading for the WooCommerce Shop / Collection archive.
 */
function hoopgrid_shop_heading(): string {
    $collection = hoopgrid_current_shop_collection(true);
    if (!empty($collection['h1'])) {
        return (string) $collection['h1'];
    }
    return function_exists('woocommerce_page_title') ? (string) woocommerce_page_title(false) : __('Shop', 'hoopgrid');
}

/**
 * Render the editorial Buying Guide & FAQ block below the product grid on featured collection pages.
 */
function hoopgrid_render_shop_collection_guide(): void {
    $collection = hoopgrid_current_shop_collection(false);
    if (empty($collection) || empty($collection['guide_title'])) {
        return;
    }

    $size_page = get_page_by_path('size-guide');
    $size_url  = ($size_page && $size_page->post_status === 'publish') ? get_permalink($size_page) : home_url('/size-guide/');
    $shop_url  = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
    ?>
    <section class="hg-collection-guide" aria-labelledby="hg-collection-guide-heading">
        <div class="hg-collection-guide__head">
            <span class="hg-eyebrow"><?php esc_html_e('BUYING GUIDE', 'hoopgrid'); ?></span>
            <h2 id="hg-collection-guide-heading"><?php echo esc_html((string) $collection['guide_title']); ?></h2>
            <?php if (!empty($collection['guide_desc'])) : ?>
                <p class="hg-collection-guide__desc"><?php echo esc_html((string) $collection['guide_desc']); ?></p>
            <?php endif; ?>
        </div>

        <div class="hg-collection-guide__grid">
            <?php if (!empty($collection['tips']) && is_array($collection['tips'])) : ?>
                <div class="hg-collection-guide__col">
                    <h3><?php esc_html_e('How to Choose', 'hoopgrid'); ?></h3>
                    <ol class="hg-collection-guide__tips">
                        <?php foreach ($collection['tips'] as $tip) : ?>
                            <li>
                                <strong><?php echo esc_html((string) $tip[0]); ?></strong>
                                <p><?php echo esc_html((string) $tip[1]); ?></p>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            <?php endif; ?>

            <?php if (!empty($collection['faqs']) && is_array($collection['faqs'])) : ?>
                <div class="hg-collection-guide__col">
                    <h3><?php esc_html_e('Frequently Asked Questions', 'hoopgrid'); ?></h3>
                    <div class="hg-collection-guide__faqs">
                        <?php foreach ($collection['faqs'] as $faq) : ?>
                            <details class="hg-faq-item">
                                <summary><?php echo esc_html((string) $faq[0]); ?></summary>
                                <p><?php echo esc_html((string) $faq[1]); ?></p>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="hg-collection-guide__links">
            <a class="hg-text-link" href="<?php echo esc_url($size_url); ?>"><?php esc_html_e('View Size Guide →', 'hoopgrid'); ?></a>
            <a class="hg-text-link" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Browse All NBA Jerseys →', 'hoopgrid'); ?></a>
        </div>
    </section>
    <?php
}
