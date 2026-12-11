<?php
/**
 * Editorial Buying Guides & FAQs for Core Category & Featured Filter Archives.
 *
 * Renders below the product grid (page 1 only, non-search, canonical views only)
 * so shoppers see products above the fold while gaining practical sizing, cut,
 * and care guidance tailored to each team, league, or featured filter hub.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Curated buying guides keyed by category slug or composite featured key.
 *
 * Keys:
 * - 'shop'                   -> Main /shop/ archive
 * - 'cat:<slug>'             -> Unfiltered product_cat term archive
 * - 'shop:<key>:<slug>'      -> Whitelisted single-filter Shop view
 * - 'cat:<cat>:<key>:<slug>' -> Whitelisted single-filter Category view
 *
 * @return array<string, array{eyebrow:string, heading:string, paragraphs:string[], tips:string[], faqs:array<int, array{q:string, a:string}>}>
 */
function js_get_editorial_guides_registry(): array {
    static $registry = null;
    if ($registry !== null) {
        return $registry;
    }

    $registry = [
        'shop' => [
            'eyebrow'    => 'JerseySmiths Buying Guide',
            'heading'    => 'Choosing the Right 2026 World Cup & Club Soccer Jersey',
            'paragraphs' => [
                'Whether you are gearing up for the 2026 World Cup across North America or following the 25/26 and 26/27 European club seasons, picking the right shirt comes down to three details: cut, edition, and sizing. Fan Version (Stadium) shirts use a regular everyday silhouette with stitched or woven crests built for weekly wear and layering. Player Version (Authentic) shirts mirror on-pitch matchwear with an athletic slim taper, heat-sealed badges, and lightweight breathable mesh panels.',
                'Use the sidebar filters above to narrow by national team, European league, sleeve length, audience (men’s, women’s, and youth full sets), or pre-printed star player names. Every in-stock jersey dispatches within 1–3 business days with tracked duty-paid worldwide delivery.',
            ],
            'tips' => [
                'Order true to size for Fan Version stadium cuts; size up one size in Player Version authentic cuts for extra room across the chest.',
                'Wash printed player shirts and heat-applied badges inside out in cold water and air dry to keep lettering crisp all season.',
            ],
            'faqs' => [
                [
                    'q' => 'What is the main difference between Fan Version and Player Version jerseys?',
                    'a' => 'Fan Version shirts have a relaxed, true-to-size cut with embroidered or woven crests suited for daily wear. Player Version shirts use ultralight ventilated match fabric, heat-applied crests, and a closer athletic taper.',
                ],
                [
                    'q' => 'Can I add my own name and number to a jersey?',
                    'a' => 'Yes. Browse our Custom Jerseys collection to personalize selected national team and club shirts with your chosen name and number. Custom-printed orders are prepared in 2–5 business days.',
                ],
                [
                    'q' => 'How long does worldwide delivery take and are duties included?',
                    'a' => 'In-stock orders ship in 1–3 business days and typically arrive in 7–15 calendar days worldwide with duties and taxes included.',
                ],
            ],
        ],

        'cat:world-cup-2026' => [
            'eyebrow'    => 'Tournament Kit Guide',
            'heading'    => '2026 World Cup National Team Jerseys: Editions, Cuts & Sizing',
            'paragraphs' => [
                'The 2026 World Cup brings 48 nations to the United States, Mexico, and Canada, ushering in a fresh cycle of national team home, away, and pre-match shirts. Across traditional contenders like Argentina, England, Brazil, France, Spain, Germany, and Portugal—alongside hosts USA, Mexico, and Canada—brands have paired heritage crests with modern tonal jacquards and lightweight performance weaves.',
                'Each national team collection spans men’s, women’s, and kids’ full kits in both Stadium (Fan) and Authentic (Player) constructions, including ready-printed tournament stars and blank jerseys for everyday wear.',
            ],
            'tips' => [
                'Tournament authentic shirts run slimmer through the waist and shoulders—check chest inches on each size card before adding to cart.',
                'Building a matchday watch-party order? Multi-shirt tier discounts apply automatically in the cart, and orders over the free-shipping threshold ship free worldwide.',
            ],
            'faqs' => [
                [
                    'q' => 'Are 2026 World Cup jerseys available in kids’ and women’s fits?',
                    'a' => 'Yes. Most major national teams include contoured women’s cuts as well as kids’ top-and-shorts mini kits in age-graded sizes from 3–4Y through 15–16Y.',
                ],
                [
                    'q' => 'Do World Cup player-printed shirts need special wash care?',
                    'a' => 'Yes. Turn the shirt inside out, wash cold on a gentle cycle without fabric softener, and hang dry to protect heat-pressed numbers and tournament details.',
                ],
            ],
        ],

        'cat:clubs' => [
            'eyebrow'    => 'Club Football Guide',
            'heading'    => '25/26 & 26/27 Club Soccer Jerseys Across Top Global Leagues',
            'paragraphs' => [
                'Our club catalog brings together current-season home, away, third, and special-edition kits from the Premier League, La Liga, Bundesliga, Serie A, Ligue 1, and MLS. Beyond standard short-sleeve stadium shirts, you will find long-sleeve winter match shirts, authentic player-issue tops, and matching pre-match training wear.',
                'Because European club fits can vary slightly between manufacturers, every variable jersey displays exact chest or bust specs right on the size selector cards so you can compare S through 3XL at a glance.',
            ],
            'tips' => [
                'Filter by League or Club on the left, then slice by Home, Away, Third, or Player Version in one click.',
                'Pair a match shirt with a club training jersey or tracksuit to unlock higher automatic cart tier savings.',
            ],
            'faqs' => [
                [
                    'q' => 'Which leagues are covered in the Clubs collection?',
                    'a' => 'We stock flagship teams from England’s Premier League, Spain’s La Liga, Germany’s Bundesliga, Italy’s Serie A, France’s Ligue 1, and MLS & the Americas.',
                ],
                [
                    'q' => 'Do club jerseys come with league or player prints?',
                    'a' => 'Many club listings come pre-printed with headline squad stars, while blank editions and customizable templates let you choose clean backs or custom lettering.',
                ],
            ],
        ],

        'cat:kids-youth' => [
            'eyebrow'    => 'Youth Sizing & Fit Guide',
            'heading'    => 'Kids & Youth Soccer Kits: Age Sizes, Mini Sets & Care',
            'paragraphs' => [
                'Our Kids & Youth collection focuses on complete matchday sets (jersey plus matching shorts) and junior shirts from 2026 World Cup national teams and major European clubs. Sizing runs by age and height—from toddler 1–4Y sets up to junior 13–14Y and 15–16Y shirts—so growing players can wear their favorite club or star number comfortably on the pitch or at school.',
                'Youth kits use soft, breathable polyester that holds up to active play and frequent washing without feeling heavy or restrictive.',
            ],
            'tips' => [
                'If your child is between age brackets or wears an undershirt in cooler weather, sizing up one age tier gives an extra season of wear.',
                'Compare height in centimeters on our Size Guide page—height is usually a more reliable predictor than age alone.',
            ],
            'faqs' => [
                [
                    'q' => 'Do kids’ soccer kits include both the shirt and shorts?',
                    'a' => 'Most youth mini kits include the matching top and shorts, while select older youth styles are shirt-only. Check the product title and specifications table on each listing.',
                ],
                [
                    'q' => 'How should I choose between 13–14Y, 15–16Y, and Adult XS/S?',
                    'a' => '15–16Y typically corresponds to a 34–36 inch chest and 165–172 cm height—very close to an Adult Small stadium fit, with a slightly shorter torso.',
                ],
            ],
        ],

        'cat:custom-jerseys' => [
            'eyebrow'    => 'Personalization Atelier',
            'heading'    => 'Custom Name & Number Soccer Jerseys: How Printing Works',
            'paragraphs' => [
                'Make any matchday shirt unmistakably yours with custom back printing. On eligible Custom Jerseys, simply pick your size and enter your preferred surname (or nickname) and squad number directly on the product page before adding to cart. Our workshop applies crisp heat-bonded lettering aligned to the shirt’s typography style.',
                'Custom kits are popular for birthday gifts, five-a-side squads, and tournament watch parties—and squad orders can stack with our team bulk voucher for larger group discounts.',
            ],
            'tips' => [
                'Double-check spelling, capitalization, and jersey size before checkout—custom-printed shirts are made to order.',
                'Allow 2–5 business days for careful pressing and inspection prior to tracked worldwide dispatch.',
            ],
            'faqs' => [
                [
                    'q' => 'Can custom-printed jerseys be returned or exchanged?',
                    'a' => 'Because custom name and number shirts are printed specifically to your order, they are not eligible for change-of-mind returns. Any printing error, defect, or wrong item is covered by free replacement or full refund under our 365-day quality guarantee.',
                ],
                [
                    'q' => 'How long does a customized jersey take to ship?',
                    'a' => 'Custom printing adds 2–5 business days of preparation before standard 7–15 calendar day tracked worldwide delivery.',
                ],
            ],
        ],

        'cat:training-tracksuits' => [
            'eyebrow'    => 'Training & Sideline Wear',
            'heading'    => 'Soccer Training Shirts, Half-Zips & Tracksuits',
            'paragraphs' => [
                'Built for warm-ups, gym sessions, and cool-weather travel, our Training & Tracksuits range brings together lightweight pre-match jerseys, quarter-zip drill tops, anthem jackets, and full club and national team tracksuit sets. Fabrics prioritize moisture management and stretch recovery so you can move freely without bulk.',
                'Many training tops feature streamlined athletic cuts that layer cleanly over a base layer or under a rain shell during autumn and winter sessions.',
            ],
            'tips' => [
                'Quarter-zip drill tops and slim training pants sit closer to the body than stadium jerseys—size up if you prefer a looser streetwear silhouette.',
                'Zip jackets and half-zips closed before cold washing to prevent zipper teeth from snagging mesh panels.',
            ],
            'faqs' => [
                [
                    'q' => 'Are training tops cut tighter than regular fan jerseys?',
                    'a' => 'Training drill tops and strike shirts generally have a slightly trimmer athletic fit than stadium fan shirts so sleeves and hems stay put during movement.',
                ],
                [
                    'q' => 'Do tracksuits include both jacket and pants?',
                    'a' => 'Full tracksuit listings include both the top and matching tapered pants; individual training shirts and jackets are clearly labeled in the title and specifications.',
                ],
            ],
        ],

        // --- Top Leagues ---
        'cat:premier-league' => [
            'eyebrow'    => 'England Top Flight',
            'heading'    => 'Premier League Soccer Jerseys: Home, Away & Third Kits',
            'paragraphs' => [
                'From Anfield and Old Trafford to North and West London, our Premier League archive covers Liverpool, Arsenal, Manchester City, Manchester United, Chelsea, Tottenham Hotspur, and Newcastle United across 25/26 and 26/27 match editions. You can filter instantly between everyday Stadium shirts, slim Authentic Player Version tops, long-sleeve editions, and youth full sets.',
                'Whether you want a clean club crest or a squad star printed on the back, each listing includes clear chest measurements on the size selector so sizing across brands stays straightforward.',
            ],
            'tips' => [
                'Compare Stadium vs Authentic fit carefully across Nike, Adidas, and Puma Premier League templates—authentic cuts taper more noticeably at the waist.',
            ],
            'faqs' => [
                [
                    'q' => 'Which Premier League clubs are available right now?',
                    'a' => 'We carry Liverpool, Arsenal, Manchester City, Manchester United, Chelsea, Tottenham Hotspur, and Newcastle United across adult and youth sizes.',
                ],
                [
                    'q' => 'Are long-sleeve Premier League shirts stocked?',
                    'a' => 'Yes. Click the Long Sleeve quick pill above to view all available long-sleeve Premier League home, away, and third shirts.',
                ],
            ],
        ],

        'cat:la-liga' => [
            'eyebrow'    => 'Spanish Football',
            'heading'    => 'La Liga Jerseys: Real Madrid, Barcelona & Atlético Madrid',
            'paragraphs' => [
                'Explore Spain’s headline club shirts spanning Real Madrid’s classic white home strips, Barcelona’s iconic Blaugrana stripes, and Atlético Madrid’s red-and-white Rojiblancos kits. The range covers both 25/26 and 26/27 cycles, including pre-printed stars like Kylian Mbappé, Vinícius Jr., Jude Bellingham, Lamine Yamal, and Pedri.',
                'Choose Fan Version for relaxed supporter comfort or Player Version for lightweight matchday ventilation and heat-sealed club crests.',
            ],
            'tips' => [
                'Looking for a specific El Clásico star? Use the Player filter in the sidebar to compare home, away, and third prints side by side.',
            ],
            'faqs' => [
                [
                    'q' => 'Do La Liga shirts come in women’s and kids’ sizes?',
                    'a' => 'Yes. Real Madrid and Barcelona collections include men’s, women’s contoured cuts, and kids’ full top-and-shorts kits.',
                ],
                [
                    'q' => 'How should I wash shirts with La Liga back prints?',
                    'a' => 'Machine wash cold inside out with mild detergent and hang dry to protect heat-pressed player names, numbers, and sponsor logos.',
                ],
            ],
        ],

        'cat:bundesliga' => [
            'eyebrow'    => 'German Football',
            'heading'    => 'Bundesliga Soccer Jerseys: Bayern Munich & Borussia Dortmund',
            'paragraphs' => [
                'Our Bundesliga hub highlights Germany’s two biggest football icons—Bayern Munich’s red home and special-edition shirts alongside Borussia Dortmund’s unmistakable yellow-and-black matchwear. Popular player prints include Harry Kane and Jamal Musiala, complemented by youth kits and pre-match training tops.',
                'Both clubs balance bold color blocking with crisp collar detailing that transitions easily from stadium stands to everyday street wear.',
            ],
            'tips' => [
                'Bayern and Dortmund authentic match cuts run athletic; size up one size if you plan to wear a hoodie or thermal underneath in winter.',
            ],
            'faqs' => [
                [
                    'q' => 'Are Bayern Munich and Borussia Dortmund available in kids’ sizes?',
                    'a' => 'Yes. Both clubs offer junior shirts and youth kits—use the Kids & Youth quick filter to narrow directly to age-based sizing.',
                ],
                [
                    'q' => 'What cut works best for everyday casual wear?',
                    'a' => 'Fan Version (Stadium Cut) provides a classic regular fit with durable stitched details ideal for everyday rotation.',
                ],
            ],
        ],

        'cat:serie-a' => [
            'eyebrow'    => 'Italian Football',
            'heading'    => 'Serie A Soccer Jerseys: AC Milan, Inter Milan & Juventus',
            'paragraphs' => [
                'Italian club kits are renowned worldwide for sharp tailoring and timeless stripes. Browse AC Milan’s Rossoneri red-and-black, Inter Milan’s Nerazzurri blue-and-black, and Juventus’s classic Bianconeri palettes across current-season home, away, and third releases.',
                'With sleek collar trims and refined accent graphics, Serie A jerseys are among the most versatile football shirts for both matchdays and off-pitch styling.',
            ],
            'tips' => [
                'Check chest inches on each size card when comparing Puma (AC Milan), Nike (Inter), and Adidas (Juventus) cuts.',
            ],
            'faqs' => [
                [
                    'q' => 'Which Serie A clubs are featured in this collection?',
                    'a' => 'AC Milan, Inter Milan, and Juventus are stocked across men’s, women’s, youth, and player-version editions.',
                ],
                [
                    'q' => 'Are third and away Serie A shirts available?',
                    'a' => 'Yes. Use the Home, Away, and Third / Fourth quick pills above to compare alternate colorways.',
                ],
            ],
        ],

        'cat:ligue-1' => [
            'eyebrow'    => 'French Club Football',
            'heading'    => 'Ligue 1 Jerseys: Paris Saint-Germain & Olympique de Marseille',
            'paragraphs' => [
                'From Paris Saint-Germain’s fashion-forward Jordan and Nike match shirts to Olympique de Marseille’s clean white-and-sky-blue home kits, our Ligue 1 collection blends pitch performance with bold streetwear appeal. Browse home, away, fourth, and Strike training editions across adult and youth sizes.',
                'Every jersey includes clear version badges so you can tell Stadium Fan cuts from Authentic Player cuts before clicking in.',
            ],
            'tips' => [
                'PSG Strike training shirts and Player Version match tops run slightly slimmer than Fan Version stadium shirts.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you stock PSG training tops as well as match shirts?',
                    'a' => 'Yes. Alongside home, away, and alternate PSG match kits, we carry PSG Strike training shirts and youth sets.',
                ],
                [
                    'q' => 'Are Marseille kits available in adult and youth fits?',
                    'a' => 'Yes. Use the Audience filter on the left to browse men’s, women’s, and kids’ Olympique de Marseille options.',
                ],
            ],
        ],

        'cat:mls-and-americas' => [
            'eyebrow'    => 'North American Club Soccer',
            'heading'    => 'MLS & Americas Jerseys: Inter Miami, LAFC & LA Galaxy',
            'paragraphs' => [
                'Follow North America’s fastest-growing league with Inter Miami CF’s signature pink and dark alternate strips, LAFC’s black-and-gold matchwear, and LA Galaxy’s classic Los Angeles palettes. Highlights include Lionel Messi No. 10 editions across men’s, women’s, and kids’ mini kits.',
                'MLS kits are lightweight and breathable—ideal for summer matchdays and warm-weather training sessions.',
            ],
            'tips' => [
                'Inter Miami pink home shirts are our most popular gift pick for youth players—check the Kids & Youth pill to find full shirt-and-shorts sets.',
            ],
            'faqs' => [
                [
                    'q' => 'Are Lionel Messi Inter Miami jerseys stocked in kids’ sizes?',
                    'a' => 'Yes. We carry Messi Inter Miami shirts in men’s, women’s, and kids’ sizes across home and away colorways.',
                ],
                [
                    'q' => 'How quickly do MLS jerseys ship to the US and Canada?',
                    'a' => 'In-stock MLS kits dispatch in 1–3 business days with tracked duty-paid delivery typically arriving within 7–15 calendar days.',
                ],
            ],
        ],

        // --- Top 12 2026 World Cup National Teams ---
        'cat:england' => [
            'eyebrow'    => '2026 World Cup Contender',
            'heading'    => 'England 2026 World Cup Jerseys: Home, Away & Star Prints',
            'paragraphs' => [
                'Support the Three Lions on the road to 2026 with crisp white England home shirts, bold away colorways, and Authentic Aero-Fit player editions. Our England lineup covers Harry Kane #9 and Jude Bellingham prints alongside blank supporter shirts in men’s, women’s, and youth full kits.',
                'Classic navy and red collar accents meet lightweight breathable weaves engineered for both summer tournament matches and casual matchday wear.',
            ],
            'tips' => [
                'England Authentic Aero-Fit player jerseys have a tailored athletic silhouette—size up 1 size if you prefer a relaxed pub or stadium fit.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you carry England shirts with Kane 9 and Bellingham prints?',
                    'a' => 'Yes. You can shop pre-printed Harry Kane and Jude Bellingham England shirts as well as blank and custom-printable options.',
                ],
                [
                    'q' => 'Is there a fit difference between England Fan and Authentic Aero-Fit shirts?',
                    'a' => 'Yes. Authentic Aero-Fit shirts are lighter with a closer athletic taper and heat-applied Three Lions crest, while Fan Version shirts offer a standard true-to-size cut.',
                ],
            ],
        ],

        'cat:argentina' => [
            'eyebrow'    => 'Defending World Champions',
            'heading'    => 'Argentina 2026 World Cup Jerseys: Three-Star Home, Away & Messi #10',
            'paragraphs' => [
                'Celebrate La Albiceleste with three-star Argentina home sky-blue-and-white stripes and sleek dark away shirts built for the 2026 World Cup defense. Available with Lionel Messi #10 prints or clean backs across Fan Version, Player Version, long-sleeve, women’s, and kids’ full kits.',
                'Gold champion detailing and breathable three-stripe construction make Argentina kits standout collector pieces as well as everyday matchwear.',
            ],
            'tips' => [
                'For Messi #10 shirts and three-star heat-applied details, always wash inside out in cold water and avoid tumble drying.',
            ],
            'faqs' => [
                [
                    'q' => 'Do the 2026 Argentina shirts feature three stars above the crest?',
                    'a' => 'Yes. Current-cycle Argentina national team jerseys carry the three-star crest celebrating their World Cup titles.',
                ],
                [
                    'q' => 'Can I order Argentina Messi #10 jerseys in both adult and kids’ sizes?',
                    'a' => 'Yes. Men’s S–3XL, women’s cuts, and youth mini sets are all available—use the Audience filter on the left to pick your fit.',
                ],
            ],
        ],

        'cat:brazil' => [
            'eyebrow'    => 'Five-Time World Champions',
            'heading'    => 'Brazil 2026 World Cup Jerseys: Yellow Home, Blue Away & Vini Jr. #7',
            'paragraphs' => [
                'Bring Seleção flair to 2026 with Brazil’s iconic canary-yellow home shirt and dynamic blue away designs topped by the five-star CBF crest. Our Brazil edit includes Vinícius Jr. #7 editions, women’s contoured cuts, kids’ kits, and lightweight Player Version match tops.',
                'Vibrant yellow, green, and coastal-blue trims give Brazil shirts unmistakable presence whether you are watching at home or playing pickup.',
            ],
            'tips' => [
                'Wash bright yellow Brazil shirts separately or with light colors on the first few cold washes to keep the fabric vibrant.',
            ],
            'faqs' => [
                [
                    'q' => 'Are Brazil women’s and youth jerseys available?',
                    'a' => 'Yes. Filter by Women’s or Kids & Youth above to find contoured women’s cuts and junior Brazil match kits.',
                ],
                [
                    'q' => 'Which Brazil player prints are stocked?',
                    'a' => 'Vinícius Jr. #7 is featured across home and away releases, alongside blank and custom-printable Brazil jerseys.',
                ],
            ],
        ],

        'cat:france' => [
            'eyebrow'    => 'Two-Star European Powerhouse',
            'heading'    => 'France 2026 World Cup Jerseys: Les Bleus Home, Away & Mbappé #10',
            'paragraphs' => [
                'Step out in Les Bleus’ signature royal blue home shirts and crisp white pinstriped away strips featuring the iconic two-star Gallic rooster crest. Shop Kylian Mbappé #10 editions, slim Player Version tops, long-sleeve shirts, and youth kits built for the 2026 tournament.',
                'Clean French tricolor collar trims keep France jerseys sharp enough for everyday casual styling as well as 90-minute matchdays.',
            ],
            'tips' => [
                'Compare chest inches on each product’s size cards—France Player Version shirts fit noticeably closer than Stadium Fan editions.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you stock France Mbappé #10 jerseys?',
                    'a' => 'Yes. Kylian Mbappé #10 France jerseys are available across adult and youth sizes, alongside clean unprinted editions.',
                ],
                [
                    'q' => 'Are France away and long-sleeve shirts included?',
                    'a' => 'Yes. Use the Away and Long Sleeve quick filters at the top of this collection to see every alternate France colorway.',
                ],
            ],
        ],

        'cat:spain' => [
            'eyebrow'    => 'European Champions',
            'heading'    => 'Spain 2026 World Cup Jerseys: La Roja Home, Away, Yamal & Pedri',
            'paragraphs' => [
                'Fresh off European glory, La Roja heads into 2026 in vibrant crimson home shirts trimmed with warm gold alongside clean away kits. Our Spain collection highlights breakout stars Lamine Yamal and Pedri across men’s, women’s, kids’, and authentic match-cut shirts.',
                'Breathable knit zones and bold Spanish red-and-yellow detailing make these kits a favorite for summer tournament wear.',
            ],
            'tips' => [
                'Spain youth sets with Lamine Yamal prints move quickly—check age-based height measurements in our Size Guide before ordering.',
            ],
            'faqs' => [
                [
                    'q' => 'Can I find Lamine Yamal and Pedri Spain jerseys here?',
                    'a' => 'Yes. Both Lamine Yamal and Pedri prints are available in the Spain collection, or you can filter directly from the Players menu.',
                ],
                [
                    'q' => 'Should I size up for Spain Player Version jerseys?',
                    'a' => 'Yes. Player Version match shirts have an athletic slim cut, so ordering one size up gives a more relaxed everyday fit.',
                ],
            ],
        ],

        'cat:germany' => [
            'eyebrow'    => 'Four-Time World Champions',
            'heading'    => 'Germany 2026 World Cup Jerseys: DFB Home, Away, Musiala & Wirtz',
            'paragraphs' => [
                'Germany’s 2026 cycle pairs crisp white DFB home shirts with bold tricolor shoulder accents and deep navy or emerald alternate kits. Browse four-star shirts featuring Jamal Musiala and Florian Wirtz, plus long-sleeve match jerseys and youth sets.',
                'Whether you prefer the structured everyday drape of a Fan Version shirt or the featherweight feel of an Authentic match jersey, every size card shows exact chest specs.',
            ],
            'tips' => [
                'Germany long-sleeve home and away shirts are ideal for autumn and winter play—layer cleanly over a lightweight thermal top.',
            ],
            'faqs' => [
                [
                    'q' => 'Which Germany player prints are most popular?',
                    'a' => 'Jamal Musiala and Florian Wirtz are our top Germany prints, alongside blank and custom-printable DFB jerseys.',
                ],
                [
                    'q' => 'Are Germany kits available in long sleeve?',
                    'a' => 'Yes. Click the Long Sleeve quick pill above to view available long-sleeve Germany national team shirts.',
                ],
            ],
        ],

        'cat:portugal' => [
            'eyebrow'    => '2026 World Cup Contender',
            'heading'    => 'Portugal 2026 World Cup Jerseys: Home, Away & Ronaldo #7',
            'paragraphs' => [
                'Represent A Seleção in Portugal’s deep crimson-and-emerald home strips and patterned away shirts crafted for 2026. Cristiano Ronaldo #7 editions lead the lineup across Fan Version, Player Version, women’s, and kids’ full kits.',
                'Rich red-and-green trims and crisp woven or heat-applied federation crests give Portugal kits standout presence from the stands to the street.',
            ],
            'tips' => [
                'For Ronaldo #7 printed shirts, wash inside out in cold water and air dry to keep the back lettering sharp.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you stock Portugal Ronaldo #7 jerseys in kids’ sizes?',
                    'a' => 'Yes. Ronaldo #7 Portugal shirts and mini kits are available across kids’, women’s, and men’s sizing.',
                ],
                [
                    'q' => 'What is the delivery timeline for Portugal shirts?',
                    'a' => 'In-stock Portugal jerseys ship in 1–3 business days with 7–15 calendar day tracked worldwide delivery.',
                ],
            ],
        ],

        'cat:italy' => [
            'eyebrow'    => 'Four-Time World Champions',
            'heading'    => 'Italy 2026 World Cup Jerseys: Azzurri Home, Away & Training Kits',
            'paragraphs' => [
                'Few shirts in football rival the elegance of Italy’s Gli Azzurri blue. Our Italy catalog features royal-blue home jerseys, crisp white tricolor-accented away shirts, and sleek four-star federation crests in Stadium and Authentic cuts.',
                'Clean Italian tailoring and subtle tonal textures make Azzurri kits effortless to wear on matchday or paired with denim off the pitch.',
            ],
            'tips' => [
                'Italy Fan Version shirts fit true to size; choose one size larger if selecting a Player Version athletic match cut.',
            ],
            'faqs' => [
                [
                    'q' => 'Are Italy away and kids’ kits stocked?',
                    'a' => 'Yes. Use the Home, Away, and Kids & Youth quick pills above to compare all available Azzurri editions.',
                ],
                [
                    'q' => 'How do I pick the right size for an Italy jersey?',
                    'a' => 'Check the chest inch measurements shown directly on each size card, or open our full Size & Fit Guide for centimeter conversions.',
                ],
            ],
        ],

        'cat:usa' => [
            'eyebrow'    => '2026 Co-Host Nation',
            'heading'    => 'USA 2026 World Cup Jerseys: USMNT & USWNT Home & Away Kits',
            'paragraphs' => [
                'With the 2026 World Cup landing on home soil, USA jerseys are set to be the centerpiece of North American matchdays. Shop Stars & Stripes home white editions and bold navy-and-red away shirts in men’s, women’s, and youth sizes.',
                'Engineered with breathable knit panels for warm summer stadium weather, our USA range includes both everyday Fan cuts and slim Player Version match tops.',
            ],
            'tips' => [
                'Ordering for a watch party or family? Automatic multi-item discounts apply in the cart with no coupon code needed.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you carry USA jerseys for women and kids?',
                    'a' => 'Yes. Filter by Women’s or Kids & Youth above to find contoured women’s shirts and youth USA sets.',
                ],
                [
                    'q' => 'Can I customize a USA 2026 jersey with my own name?',
                    'a' => 'Selected USA shirts support custom name and number printing—look for the Custom Printable badge on product cards.',
                ],
            ],
        ],

        'cat:mexico' => [
            'eyebrow'    => '2026 Co-Host Nation',
            'heading'    => 'Mexico 2026 World Cup Jerseys: El Tri Home, Away & Special Editions',
            'paragraphs' => [
                'Celebrate El Tri’s historic return as World Cup co-host with Mexico’s vibrant heritage-inspired home and away shirts. Known for intricate cultural patterns, bold green-white-red accents, and striking alternate designs, Mexico jerseys are perennial collector favorites.',
                'Available in relaxed Fan cuts, slim Player cuts, and youth sizes with tracked worldwide shipping.',
            ],
            'tips' => [
                'Wash patterned Mexico jerseys cold inside out to keep intricate sublimation and crest trims crisp.',
            ],
            'faqs' => [
                [
                    'q' => 'Are Mexico 2026 jerseys available in Player Version?',
                    'a' => 'Yes. Click the Player Version quick pill above to view authentic match-cut Mexico shirts.',
                ],
                [
                    'q' => 'Are duties and taxes included on shipments to the US and Mexico?',
                    'a' => 'Yes. All orders ship tracked worldwide with duties and taxes included.',
                ],
            ],
        ],

        'cat:japan' => [
            'eyebrow'    => 'Samurai Blue 2026',
            'heading'    => 'Japan 2026 World Cup Jerseys: Samurai Blue Home & Away Kits',
            'paragraphs' => [
                'Japan’s Samurai Blue shirts consistently rank among the most sought-after designs in world football, blending deep indigo-blue palettes with artistic graphic motifs and crisp white away strips. Shop men’s, women’s, and youth Japan jerseys in Stadium and Authentic cuts.',
                'Lightweight breathable polyester keeps Samurai Blue shirts comfortable for summer tournaments, training, and streetwear styling alike.',
            ],
            'tips' => [
                'Check chest measurements on each size card—our Japan listings follow standard international S–3XL sizing rather than smaller domestic Asian sizing.',
            ],
            'faqs' => [
                [
                    'q' => 'Do your Japan jerseys use international or Asian sizing?',
                    'a' => 'All adult Japan jerseys display exact chest inch measurements on the size selector cards so you can pick your true fit with confidence.',
                ],
                [
                    'q' => 'Are Japan away and youth kits stocked?',
                    'a' => 'Yes. Use the quick filter pills above to switch between Home, Away, and Kids & Youth editions.',
                ],
            ],
        ],

        'cat:netherlands' => [
            'eyebrow'    => 'Oranje 2026',
            'heading'    => 'Netherlands 2026 World Cup Jerseys: Oranje Home & Away Kits',
            'paragraphs' => [
                'Few colors stand out in a stadium like Dutch Oranje. Explore Netherlands 2026 home orange jerseys and deep navy away strips featuring the Royal Dutch Lion crest across Fan Version, Player Version, and youth sizes.',
                'Vibrant orange knits paired with navy trim deliver unmistakable matchday energy whether you are cheering in the stands or playing five-a-side.',
            ],
            'tips' => [
                'Order true to size for Fan Version Oranje shirts; go one size up in Player Version for a looser casual fit.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you carry Netherlands away jerseys as well as orange home shirts?',
                    'a' => 'Yes. Both Oranje home and navy away editions are available—use the Home / Away pills above to compare.',
                ],
                [
                    'q' => 'How quickly do Netherlands jerseys ship?',
                    'a' => 'In-stock kits ship within 1–3 business days with tracked 7–15 day worldwide delivery.',
                ],
            ],
        ],

        // --- Top 12 Global Powerhouse Clubs ---
        'cat:real-madrid' => [
            'eyebrow'    => '15-Time European Champions',
            'heading'    => 'Real Madrid Jerseys: White Home, Away, Third & Star Prints',
            'paragraphs' => [
                'Shop Los Blancos’ iconic crisp white home jerseys alongside dark away and alternate editions for the 25/26 and 26/27 seasons. Our Real Madrid catalog features Kylian Mbappé, Vinícius Jr., and Jude Bellingham prints as well as blank and custom-printable shirts across men’s, women’s, and kids’ sizes.',
                'Every listing clearly separates Stadium Fan cuts from Authentic Player cuts so you can pick between everyday comfort and slim matchday performance.',
            ],
            'tips' => [
                'Keep white Real Madrid home shirts bright by washing cold inside out with whites only and air drying away from direct sunlight.',
            ],
            'faqs' => [
                [
                    'q' => 'Which Real Madrid player jerseys are available?',
                    'a' => 'We stock Kylian Mbappé, Vinícius Jr., and Jude Bellingham prints alongside clean unprinted and customizable Real Madrid shirts.',
                ],
                [
                    'q' => 'Are Real Madrid long-sleeve and kids’ kits in stock?',
                    'a' => 'Yes. Use the Long Sleeve and Kids & Youth quick pills above to filter directly.',
                ],
            ],
        ],

        'cat:barcelona' => [
            'eyebrow'    => 'Blaugrana Collection',
            'heading'    => 'FC Barcelona Jerseys: Blaugrana Home, Away, Yamal & Pedri',
            'paragraphs' => [
                'Celebrate Barça’s deep blue and garnet heritage with current-season home stripes, bold away kits, and special-edition shirts. Highlighted by Lamine Yamal and Pedri prints, our Barcelona lineup spans Stadium Fan shirts, slim Player Version tops, women’s cuts, and youth mini sets.',
                'Lightweight moisture-wicking fabric and vivid Blaugrana color blocking make these shirts stand out on and off the pitch.',
            ],
            'tips' => [
                'Barcelona Player Version tops use a contoured athletic fit—check chest inches on each size card or size up for a relaxed silhouette.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you carry Lamine Yamal Barcelona shirts in kids’ and adult sizes?',
                    'a' => 'Yes. Lamine Yamal Barcelona jerseys are stocked across adult S–3XL and youth age-based sizes.',
                ],
                [
                    'q' => 'What is the difference between Barcelona Fan and Player Version shirts?',
                    'a' => 'Fan Version features an everyday regular fit and stitched crest; Player Version uses lighter ventilated match fabric, heat-sealed badge, and a slimmer athletic taper.',
                ],
            ],
        ],

        'cat:liverpool' => [
            'eyebrow'    => 'Anfield Matchwear',
            'heading'    => 'Liverpool FC Jerseys: Red Home, Away, Third & Youth Kits',
            'paragraphs' => [
                'Bring Anfield red to every fixture with Liverpool’s 25/26 and 26/27 home, away, and third shirts. From classic deep red stadium kits to crisp light away palettes and youth sets, every jersey pairs breathable comfort with sharp Liver Bird crest detailing.',
                'Compare Stadium Fan cuts and Authentic Player cuts using the quick filter pills above to match how you like your shirt to drape.',
            ],
            'tips' => [
                'Wash red Liverpool kits inside out in cold water with darks to preserve color richness and sponsor prints.',
            ],
            'faqs' => [
                [
                    'q' => 'Are Liverpool kits available in women’s and kids’ sizes?',
                    'a' => 'Yes. Filter by Women’s or Kids & Youth above to find contoured women’s cuts and junior Liverpool kits.',
                ],
                [
                    'q' => 'Can I order a Liverpool jersey with custom name and number printing?',
                    'a' => 'Yes. Look for the Custom Printable badge on eligible Liverpool listings to add your own back print.',
                ],
            ],
        ],

        'cat:manchester-united' => [
            'eyebrow'    => 'Old Trafford Heritage',
            'heading'    => 'Manchester United Jerseys: Red Home, Away & Third Editions',
            'paragraphs' => [
                'Explore Manchester United’s unmistakable red home strips alongside classic white, black, and dark navy away and third releases. Built for supporters of every age, our Red Devils edit covers men’s, women’s, kids’ full kits, long-sleeve shirts, and training wear.',
                'Each product card displays available version and cut badges upfront so you can compare Stadium and Authentic options effortlessly.',
            ],
            'tips' => [
                'Manchester United long-sleeve shirts pair cleanly with casual outerwear during cooler autumn and winter matchdays.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you stock Manchester United away and third jerseys?',
                    'a' => 'Yes. Use the Home, Away, and Third / Fourth quick pills above to view every current colorway.',
                ],
                [
                    'q' => 'How do Manchester United Fan Version sizes run?',
                    'a' => 'Fan Version shirts fit true to standard international sizing; check chest inch specs directly on each size card.',
                ],
            ],
        ],

        'cat:manchester-city' => [
            'eyebrow'    => 'Sky Blue Matchwear',
            'heading'    => 'Manchester City Jerseys: Sky Blue Home, Away & Haaland #9',
            'paragraphs' => [
                'Step into sky blue with Manchester City’s current-season home, away, and third shirts—highlighted by Erling Haaland #9 editions and Kevin De Bruyne prints. Available in Fan Version stadium cuts, slim Player Version tops, women’s fits, and youth kits.',
                'Signature sky blue paired with white and navy trims gives City kits a clean, modern look on the pitch and in the stands.',
            ],
            'tips' => [
                'Player Version Puma-style match cuts sit noticeably trimmer across the chest and torso—size up one size for an everyday relaxed fit.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you carry Erling Haaland #9 Manchester City jerseys?',
                    'a' => 'Yes. Haaland #9 prints are available across adult and youth Man City kits, alongside clean unprinted editions.',
                ],
                [
                    'q' => 'Are kids’ Manchester City sets full top-and-shorts kits?',
                    'a' => 'Most youth mini sets include both shirt and matching shorts—check each listing’s title and specifications block to confirm.',
                ],
            ],
        ],

        'cat:arsenal' => [
            'eyebrow'    => 'North London Classics',
            'heading'    => 'Arsenal FC Jerseys: Red-and-White Home, Away & Third Kits',
            'paragraphs' => [
                'Arsenal’s iconic red body with white sleeves anchors a collection known for some of the sharpest away and third colorways in English football. Browse 25/26 and 26/27 Arsenal home, away, third, long-sleeve, and youth kits in both Stadium and Authentic cuts.',
                'Whether you want a timeless red-and-white home shirt or a bold alternate strip, every variable listing includes exact chest sizing right on the buttons.',
            ],
            'tips' => [
                'Arsenal away and third editions often feature contrast trims and patterned knits—wash cold inside out to preserve bright accent colors.',
            ],
            'faqs' => [
                [
                    'q' => 'Are Arsenal shirts available in long sleeve and women’s fits?',
                    'a' => 'Yes. Use the Long Sleeve and Women’s quick pills above to filter directly to those cuts.',
                ],
                [
                    'q' => 'What is the return policy if I pick the wrong size?',
                    'a' => 'Non-customized jerseys are covered by our 30-day return & exchange window and 365-day quality guarantee.',
                ],
            ],
        ],

        'cat:chelsea' => [
            'eyebrow'    => 'Stamford Bridge Blue',
            'heading'    => 'Chelsea FC Jerseys: Royal Blue Home, Away & Third Editions',
            'paragraphs' => [
                'Represent West London in Chelsea’s vibrant royal-blue home kits, crisp away shirts, and eye-catching third releases. Our Chelsea collection spans men’s, women’s, kids’ kits, and Authentic Player Version match shirts engineered for breathable comfort.',
                'Clean blue palettes with white and gold accents keep Chelsea kits crisp across both matchdays and everyday wear.',
            ],
            'tips' => [
                'Check chest measurements on the size cards before choosing between Fan Version (regular) and Player Version (slim athletic) cuts.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you stock Chelsea kids’ kits?',
                    'a' => 'Yes. Click Kids & Youth above to view age-graded Chelsea shirts and mini kits.',
                ],
                [
                    'q' => 'How long does shipping take for in-stock Chelsea jerseys?',
                    'a' => 'In-stock kits dispatch in 1–3 business days with 7–15 calendar day tracked worldwide delivery.',
                ],
            ],
        ],

        'cat:tottenham-hotspur' => [
            'eyebrow'    => 'Lilywhite Matchwear',
            'heading'    => 'Tottenham Hotspur Jerseys: Lilywhite Home, Away & Third Kits',
            'paragraphs' => [
                'Clean lilywhite home shirts trimmed in deep navy anchor our Tottenham Hotspur catalog, complemented by dark away strips, third editions, and pre-printed fan-favorite squad shirts. Available across Stadium Fan, Authentic Player, and youth sizes.',
                'Minimalist navy-and-white colorways make Spurs jerseys easy to pair with everyday athletic or street outfits.',
            ],
            'tips' => [
                'Wash lilywhite Spurs home shirts with light colors in cold water to maintain bright white fabric and crisp navy crests.',
            ],
            'faqs' => [
                [
                    'q' => 'Are Tottenham away and third jerseys stocked?',
                    'a' => 'Yes. Use the Home, Away, and Third / Fourth quick pills above to explore all Spurs editions.',
                ],
                [
                    'q' => 'How should I choose my size?',
                    'a' => 'Fan Version runs true to size; Player Version runs slim, so consider sizing up one size for a looser drape.',
                ],
            ],
        ],

        'cat:bayern-munich' => [
            'eyebrow'    => 'Mia San Mia',
            'heading'    => 'Bayern Munich Jerseys: Red Home, Away, Kids & Harry Kane #9',
            'paragraphs' => [
                'Shop Germany’s record champions in classic Bavarian red home kits, bold away releases, and Oktoberfest-inspired or third editions. Harry Kane #9 and Jamal Musiala prints headline a range spanning men’s, women’s, kids’, and Player Version matchwear.',
                'Five-star club crests and "Mia San Mia" back-neck details honor Munich heritage across both Stadium and Authentic constructions.',
            ],
            'tips' => [
                'For pre-printed Kane #9 and Musiala shirts, wash cold inside out and hang dry to keep lettering flawless.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you carry Bayern Munich Harry Kane #9 shirts in youth sizes?',
                    'a' => 'Yes. Kane #9 Bayern Munich shirts are available in kids’ age-graded sizes as well as adult S–3XL.',
                ],
                [
                    'q' => 'Are Bayern Munich training tops available?',
                    'a' => 'Yes. Browse our Training & Tracksuits category or filter by Type on the left to see Bayern training wear.',
                ],
            ],
        ],

        'cat:paris-saint-germain' => [
            'eyebrow'    => 'Parisian Football Style',
            'heading'    => 'Paris Saint-Germain (PSG) Jerseys: Home, Away, Fourth & Training',
            'paragraphs' => [
                'Blending Parc des Princes tradition with Parisian street culture, our PSG collection covers deep midnight-navy Hechter home shirts, Jordan fourth kits, Strike training tops, and youth sets. Choose between everyday Stadium Fan cuts and slim Authentic match tops.',
                'Bold navy, red, and white accents make PSG shirts one of the most versatile football jerseys for both training and casual wear.',
            ],
            'tips' => [
                'PSG Strike training shirts and Authentic match jerseys run trimmer than Fan Version stadium shirts—check chest inches on each size card.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you stock PSG Strike training shirts alongside match kits?',
                    'a' => 'Yes. Both PSG match jerseys (home, away, alternate) and PSG Strike training tops are available.',
                ],
                [
                    'q' => 'Are PSG kits available for women and kids?',
                    'a' => 'Yes. Use the Audience filter on the left to select Women’s or Kids & Youth sizes.',
                ],
            ],
        ],

        'cat:ac-milan' => [
            'eyebrow'    => 'Rossoneri Heritage',
            'heading'    => 'AC Milan Jerseys: Red-and-Black Home, White Away & Third Kits',
            'paragraphs' => [
                'Few strips in world football are as recognizable as AC Milan’s Rossoneri red-and-black stripes and championship-associated white away shirts. Our AC Milan catalog spans current-season home, away, third, long-sleeve, and youth kits across Fan and Player Version cuts.',
                'Sharp collar details and crisp Milan crest styling deliver classic San Siro presence on matchdays and beyond.',
            ],
            'tips' => [
                'AC Milan Player Version shirts feature an athletic performance fit—size up one size for classic relaxed comfort.',
            ],
            'faqs' => [
                [
                    'q' => 'Are AC Milan white away shirts stocked?',
                    'a' => 'Yes. Use the Away quick pill above to view AC Milan’s classic white and alternate strips.',
                ],
                [
                    'q' => 'Can I bundle multiple AC Milan shirts for a discount?',
                    'a' => 'Yes. Automatic cart tier savings unlock as soon as your cart hits qualifying spend thresholds.',
                ],
            ],
        ],

        'cat:inter-miami-cf' => [
            'eyebrow'    => 'South Florida Pink & Black',
            'heading'    => 'Inter Miami CF Jerseys: Pink Home, Black Away & Messi #10',
            'paragraphs' => [
                'Stand out in Inter Miami’s signature flamingo-pink home jersey and sleek black-and-pink away kits, led by Lionel Messi #10 prints. Our Inter Miami catalog covers men’s, women’s, kids’ full kits, and lightweight Player Version matchwear.',
                'Breathable warm-weather fabrics make Inter Miami kits comfortable year-round—from summer tournaments to casual weekend wear.',
            ],
            'tips' => [
                'Wash pink Inter Miami jerseys inside out in cold water with gentle detergent so the pink tone and black back prints stay crisp.',
            ],
            'faqs' => [
                [
                    'q' => 'Do you stock Inter Miami Messi #10 kits for kids?',
                    'a' => 'Yes. Kids’ Messi #10 Inter Miami shirts and mini full sets are stocked from toddler through junior teen sizes.',
                ],
                [
                    'q' => 'Should I choose Fan Version or Player Version for Inter Miami?',
                    'a' => 'Fan Version offers a relaxed true-to-size fit for everyday wear; Player Version provides a lighter, slimmer on-pitch athletic cut.',
                ],
            ],
        ],

        // --- Featured Shop & Category Filter Views ---
        'shop:cut:player-version' => [
            'eyebrow'    => 'Authentic Match Construction',
            'heading'    => 'Player Version (Authentic) Soccer Jerseys: Fit, Fabric & Sizing Guide',
            'paragraphs' => [
                'Player Version jerseys are built to the same on-pitch specification worn by professionals: featherweight moisture-wicking micro-mesh, laser-perforated ventilation zones, curved droptail hems, and smooth heat-transferred crests that eliminate interior stitching rub during 90 minutes of play.',
                'Because authentic match shirts are cut close to the torso to reduce drag, they fit noticeably slimmer than Fan Version stadium shirts. Most supporters who wear Medium in casual tees prefer Large in Player Version for everyday comfort.',
            ],
            'tips' => [
                'Size up 1 size from your usual Fan Version size if you prefer a relaxed drape or plan to wear an undershirt.',
                'Always wash cold inside out and air dry—never tumble dry heat-applied authentic crests or sponsor graphics.',
            ],
            'faqs' => [
                [
                    'q' => 'Should I really size up for Player Version soccer jerseys?',
                    'a' => 'Yes. If you are between sizes or want a relaxed everyday fit, sizing up one size is strongly recommended. True athletic builds wanting a snug match fit can stay true to size.',
                ],
                [
                    'q' => 'Why are crests heat-sealed instead of stitched on Player Version shirts?',
                    'a' => 'Heat-applied lightweight crests reduce weight and prevent chafing against the chest during high-intensity match play.',
                ],
            ],
        ],

        'shop:cut:fan-version' => [
            'eyebrow'    => 'Stadium Supporter Cut',
            'heading'    => 'Fan Version (Stadium) Soccer Jerseys: Everyday Fit & Durability',
            'paragraphs' => [
                'Fan Version shirts—often called Stadium jerseys—are engineered for supporters first. They pair breathable performance polyester with a straight, comfortable everyday cut and durable stitched or woven crests built to survive seasons of matchdays and regular washing.',
                'If you want a reliable true-to-size jersey for watch parties, weekend games, or gifting without worrying about an overly tight athletic waist, Fan Version is the ideal choice.',
            ],
            'tips' => [
                'Order your normal t-shirt size for a classic stadium fit; check chest inches on each product’s size cards to verify.',
            ],
            'faqs' => [
                [
                    'q' => 'Do Fan Version jerseys look identical to Player Version from the stands?',
                    'a' => 'They share the same colors, graphics, and club/national team design language, while offering a slightly heavier, more durable fabric and stitched crest for everyday wear.',
                ],
                [
                    'q' => 'Are Fan Version jerseys better for gifts?',
                    'a' => 'Yes. Because Fan Version runs true to standard sizing with a forgiving regular cut, it is the safest choice when buying a jersey as a gift.',
                ],
            ],
        ],

        'shop:audience:women' => [
            'eyebrow'    => "Women's Fit Atelier",
            'heading'    => "Women's Soccer Jerseys: Contoured Cuts & Bust Sizing Guide",
            'paragraphs' => [
                'Our Women’s collection features 2026 World Cup national teams and top club shirts tailored with a contoured waist, refined neckline, and proportioned sleeve lengths rather than boxy unisex blocks. Every variable women’s jersey displays clear bust measurements (30" XS through 40" 2XL) right on the size cards.',
                'Whether you are cheering on Brazil, Argentina, England, Spain, or your favorite European club, you can filter further by team, sleeve length, or colorway on the left.',
            ],
            'tips' => [
                'Measure around the fullest part of your bust and match to the size card specs; size up one size if you prefer a looser, oversized streetwear fit.',
            ],
            'faqs' => [
                [
                    'q' => "How do women's soccer jersey sizes convert to US dress sizes?",
                    'a' => 'As a guide: XS (30" bust) ≈ US 0–2, S (32") ≈ US 4–6, M (34") ≈ US 8–10, L (36") ≈ US 12–14, XL (38") ≈ US 16–18, and 2XL (40") ≈ US 20–22.',
                ],
                [
                    'q' => "Can women wear men's/unisex Fan Version shirts instead?",
                    'a' => 'Yes—many fans choose one size down in a unisex Fan Version shirt for an intentionally relaxed boxy fit.',
                ],
            ],
        ],

        'shop:audience:kids' => [
            'eyebrow'    => 'Junior & Mini Kits',
            'heading'    => 'Kids & Youth Soccer Jerseys: Choosing the Right Age Size',
            'paragraphs' => [
                'From 2026 World Cup national teams to Real Madrid, Barcelona, Inter Miami, and Premier League giants, our Kids & Youth range brings pro-style matchday excitement to young players aged 1 to 16. Most youth listings come as complete top-and-shorts mini kits so they are ready for training or matchday right out of the parcel.',
                'Soft breathable mesh keeps kids cool during backyard games, academy drills, and weekend tournaments.',
            ],
            'tips' => [
                'Match your child’s height in centimeters on our Size Guide page—if they are near the top of an age bracket, go up one size for room to grow.',
            ],
            'faqs' => [
                [
                    'q' => 'What ages do your youth soccer kits cover?',
                    'a' => 'We stock toddler sizes (1–2Y to 3–4Y) through junior and youth sizes (5–6Y up to 15–16Y).',
                ],
                [
                    'q' => 'Are star player prints like Messi, Ronaldo, Yamal, and Mbappé available for kids?',
                    'a' => 'Yes. Many of our most popular youth kits come pre-printed with top world stars.',
                ],
            ],
        ],

        'shop:audience:men' => [
            'eyebrow'    => "Men's & Unisex Collection",
            'heading'    => "Men's Soccer Jerseys: S–3XL Sizing Across Fan & Player Cuts",
            'paragraphs' => [
                'Browse our complete Men’s & Unisex lineup covering 2026 World Cup contenders and top European & MLS clubs in sizes from S to 3XL. Every listing clearly indicates whether it is a relaxed Stadium Fan Version or an athletic slim Player Version so there are no surprises when your parcel arrives.',
                'Filter by team, sleeve length, color, or player on the left to pinpoint the exact kit for matchday, training, or your personal collection.',
            ],
            'tips' => [
                'Check chest inch specs on each size card—choosing Fan Version for true-to-size comfort and sizing up 1 in Player Version keeps fit consistent across brands.',
            ],
            'faqs' => [
                [
                    'q' => 'What is the largest adult size stocked?',
                    'a' => 'Most adult men’s jerseys run up to 2XL (50–52" chest) or 3XL (54–56" chest); use the Size filter on the left to show only jerseys currently stocked in your exact size.',
                ],
                [
                    'q' => 'Do multi-shirt discounts apply automatically?',
                    'a' => 'Yes. Automatic cart tier discounts activate automatically when your bag reaches qualifying thresholds.',
                ],
            ],
        ],

        'shop:sleeve:long-sleeve' => [
            'eyebrow'    => 'Classic Long-Sleeve Cuts',
            'heading'    => 'Long-Sleeve Soccer Jerseys: Autumn/Winter & Collector Editions',
            'paragraphs' => [
                'Long-sleeve football shirts hold a timeless place in kit culture—delivering extra warmth for crisp evening kickoffs alongside an iconic vintage-meets-modern silhouette. Our Long Sleeve archive spans 2026 World Cup nations and major European clubs in both Fan and Authentic Player cuts.',
                'Ribbed or elastic cuff finishes keep sleeves anchored comfortably at the wrist without bunching during play.',
            ],
            'tips' => [
                'If you plan to layer a base tee beneath a long-sleeve Player Version shirt in cold weather, size up one size for easy arm mobility.',
            ],
            'faqs' => [
                [
                    'q' => 'Are long-sleeve jerseys heavier than short-sleeve versions?',
                    'a' => 'They use the same breathable performance match fabric as short-sleeve editions, adding full arm coverage without heavy bulk.',
                ],
                [
                    'q' => 'Which teams have long-sleeve kits available?',
                    'a' => 'Stock rotates across top 2026 World Cup nations (including Germany, England, France, Spain, and Argentina) and leading European clubs.',
                ],
            ],
        ],

        // --- Featured World Cup Cross-Slices ---
        'cat:world-cup-2026:cut:player-version' => [
            'eyebrow'    => '2026 Authentic Matchwear',
            'heading'    => '2026 World Cup Player Version Jerseys: On-Pitch Authentic Specs',
            'paragraphs' => [
                'Experience the 2026 World Cup in the exact athletic cut designed for the tournament pitch. Every 2026 Player Version national team jersey pairs ultralight ventilated mesh with smooth heat-applied crests and tailored contours built for warm North American summer fixtures.',
                'Because authentic tournament shirts taper closely through the chest and waist, check our chest-inch size cards and consider sizing up one size for relaxed supporter wear.',
            ],
            'tips' => [
                'Wash 2026 Player Version jerseys cold inside out and hang dry to keep heat-bonded federation badges and player prints pristine.',
            ],
            'faqs' => [
                [
                    'q' => 'How much lighter are 2026 Player Version shirts than Fan Version?',
                    'a' => 'Player Version fabrics use finer engineered ventilation yarns and heat-sealed emblems, making them noticeably lighter and more breathable in summer heat.',
                ],
            ],
        ],

        'cat:world-cup-2026:audience:kids' => [
            'eyebrow'    => '2026 Junior Supporters',
            'heading'    => '2026 World Cup Kids & Youth Kits: National Team Mini Sets',
            'paragraphs' => [
                'Get young fans tournament-ready with 2026 World Cup kids’ national team jerseys and matching shirt-and-shorts mini kits. Featuring Argentina, Brazil, England, France, Spain, Portugal, Germany, USA, and more in age-graded sizing from toddler through 15–16Y.',
                'Breathable, easy-care fabrics make these kits great for youth leagues, school spirit days, and watching the tournament together.',
            ],
            'tips' => [
                'Check height in centimeters on our Size Guide page—sizing up one age bracket is ideal if your young fan is right at the upper height range.',
            ],
            'faqs' => [
                [
                    'q' => 'Do 2026 World Cup kids’ kits come with shorts?',
                    'a' => 'Most youth national team sets include both the jersey and matching shorts; check each listing’s title and specifications table to confirm.',
                ],
            ],
        ],

        'cat:world-cup-2026:audience:women' => [
            'eyebrow'    => "2026 Women's Tournament Kits",
            'heading'    => "2026 World Cup Women's Soccer Jerseys: Contoured National Team Cuts",
            'paragraphs' => [
                'Celebrate the 2026 World Cup in tailored women’s national team jerseys designed for a flattering contoured silhouette and breathable summer comfort. Available across top contenders including Brazil, Argentina, England, France, Spain, Germany, Portugal, and USA.',
                'Every size card clearly displays bust measurements in inches so choosing between XS and 2XL is effortless.',
            ],
            'tips' => [
                'Match your bust measurement to the size card specs; go one size up for a looser stadium-style fit.',
            ],
            'faqs' => [
                [
                    'q' => "Are women's 2026 World Cup shirts available with star player prints?",
                    'a' => 'Yes. Selected women’s national team shirts come pre-printed with headline squad stars alongside clean unprinted designs.',
                ],
            ],
        ],

        'cat:world-cup-2026:sleeve:long-sleeve' => [
            'eyebrow'    => '2026 Long-Sleeve National Kits',
            'heading'    => '2026 World Cup Long-Sleeve Jerseys: Collector & Cool-Weather Editions',
            'paragraphs' => [
                'Long-sleeve international shirts are perennial collector favorites during every World Cup cycle. Explore 2026 national team long-sleeve jerseys from top contenders in crisp home and away colorways, offering breathable coverage from spring friendlies through winter matchdays.',
                'Each listing notes whether it is a Fan Version regular cut or Player Version slim cut directly in the badges above the title.',
            ],
            'tips' => [
                'Pair long-sleeve national shirts with a base tee in cooler weather—size up one size if choosing a Player Version slim cut.',
            ],
            'faqs' => [
                [
                    'q' => 'Do long-sleeve World Cup jerseys come with player prints?',
                    'a' => 'Both clean unprinted long-sleeve editions and select pre-printed star player shirts are stocked across the 2026 lineup.',
                ],
            ],
        ],
    ];

    // Add bespoke Star Player hub guides for the 12 featured players in navigation
    $star_players = [
        'lionel-messi' => [
            'name'    => 'Lionel Messi',
            'teams'   => 'Argentina (three-star 2026 World Cup editions) and Inter Miami CF',
            'detail'  => 'Messi #10 jerseys remain the centerpiece of both La Albiceleste’s World Cup title defense and Inter Miami’s unmistakable pink-and-black MLS kits. Shop men’s, women’s, and youth Messi shirts across home, away, and authentic match cuts.',
        ],
        'cristiano-ronaldo' => [
            'name'    => 'Cristiano Ronaldo',
            'teams'   => 'Portugal national team 2026 home and away editions',
            'detail'  => 'Iconic #7 lettering meets Portugal’s deep crimson-and-emerald heritage across Fan Version stadium shirts, slim Player Version match tops, and kids’ mini kits.',
        ],
        'kylian-mbappe' => [
            'name'    => 'Kylian Mbappé',
            'teams'   => 'Real Madrid and France (Les Bleus 2026 World Cup)',
            'detail'  => 'Follow football’s fastest forward across both Los Blancos’ iconic white home strip and France’s two-star royal blue #10 national team shirts in adult and youth sizes.',
        ],
        'harry-kane' => [
            'name'    => 'Harry Kane',
            'teams'   => 'England #9, Bayern Munich #9, and classic club editions',
            'detail'  => 'From England’s 2026 Authentic Aero-Fit white home shirt to Bayern Munich’s red five-star matchwear, explore pre-printed Harry Kane jerseys built for matchdays and collections.',
        ],
        'lamine-yamal' => [
            'name'    => 'Lamine Yamal',
            'teams'   => 'FC Barcelona and Spain (La Roja 2026 World Cup)',
            'detail'  => 'Celebrate world football’s brightest young star with Barcelona Blaugrana stripes and Spain crimson tournament kits stocked in both adult S–3XL and youth sizes.',
        ],
        'jamal-musiala' => [
            'name'    => 'Jamal Musiala',
            'teams'   => 'Germany (DFB 2026) and Bayern Munich',
            'detail'  => 'Shop Germany four-star national team kits and Bayern Munich club jerseys pre-printed with Jamal Musiala across Stadium Fan and Authentic Player cuts.',
        ],
        'erling-haaland' => [
            'name'    => 'Erling Haaland',
            'teams'   => 'Manchester City #9 home, away, and third kits',
            'detail'  => 'Represent football’s premier No. 9 in Manchester City’s signature sky-blue home shirts and bold alternate editions across adult and youth fits.',
        ],
        'vinicius-jr' => [
            'name'    => 'Vinícius Jr',
            'teams'   => 'Real Madrid #7 and Brazil Seleção #7',
            'detail'  => 'Explore electric Vinícius Jr. #7 editions spanning Real Madrid’s white home kits and Brazil’s five-star yellow and blue 2026 World Cup jerseys.',
        ],
        'pedri' => [
            'name'    => 'Pedri',
            'teams'   => 'FC Barcelona and Spain (La Roja 2026)',
            'detail'  => 'Wear midfield artistry with Pedri-printed Barcelona and Spain jerseys in breathable Stadium and Authentic constructions across adult and junior sizing.',
        ],
        'jude-bellingham' => [
            'name'    => 'Jude Bellingham',
            'teams'   => 'Real Madrid #5 and England 2026 World Cup editions',
            'detail'  => 'Shop Jude Bellingham jerseys spanning Los Blancos’ European club strips and England’s Three Lions tournament shirts in Fan, Player, and youth cuts.',
        ],
        'kevin-de-bruyne' => [
            'name'    => 'Kevin De Bruyne',
            'teams'   => 'Belgium Red Devils 2026 and club editions',
            'detail'  => 'Honor one of modern football’s finest playmakers with Kevin De Bruyne printed match shirts stocked in true-to-size Stadium and slim Authentic cuts.',
        ],
        'florian-wirtz' => [
            'name'    => 'Florian Wirtz',
            'teams'   => 'Germany 2026 national team and club editions',
            'detail'  => 'Support Germany’s creative spark with Florian Wirtz printed DFB home, away, and club shirts available across adult and youth sizes.',
        ],
    ];

    foreach ($star_players as $slug => $info) {
        $name = $info['name'];
        $registry['shop:player:' . $slug] = [
            'eyebrow'    => 'Featured Star Collection',
            'heading'    => sprintf('%s Soccer Jerseys: Editions, Cuts & Print Care', $name),
            'paragraphs' => [
                $info['detail'],
                sprintf('Every %s listing here comes pre-printed and ready to ship in 1–3 business days (covering %s), with exact chest or age measurements shown directly on each size selector card.', $name, $info['teams']),
            ],
            'tips' => [
                sprintf('To keep %s back name and number prints sharp, always machine wash cold inside out and hang dry—never tumble dry or iron directly over numbers.', $name),
                'Choose Fan Version for a true-to-size stadium fit or size up 1 in Player Version for a relaxed everyday drape.',
            ],
            'faqs' => [
                [
                    'q' => sprintf('Are %s jerseys already printed with his name and number?', $name),
                    'a' => sprintf('Yes. Listings in this %s collection come pre-printed with his name and squad number—no extra customization wait time required.', $name),
                ],
                [
                    'q' => sprintf('Can I find %s jerseys in kids’ and women’s sizes?', $name),
                    'a' => 'Use the Audience filter on the left to see all currently stocked men’s, women’s, and kids’ sizes for this player.',
                ],
            ],
        ];
    }

    return $registry;
}

/**
 * Resolve the editorial guide for the current archive page (Page 1, non-search, canonical only).
 *
 * @return array{eyebrow:string, heading:string, paragraphs:string[], tips:string[], faqs:array<int, array{q:string, a:string}>}|null
 */
function js_resolve_current_archive_guide(): ?array {
    if (is_search()) {
        return null;
    }

    $paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
    if ($paged > 1) {
        return null;
    }

    $registry       = js_get_editorial_guides_registry();
    $active_filters = function_exists('js_get_active_filters') ? js_get_active_filters() : [];
    $is_cat         = function_exists('is_product_category') && is_product_category();
    $term           = $is_cat ? get_queried_object() : null;

    // 1. No active filters -> main Shop or Category guide
    if (empty($active_filters) && empty($_GET['orderby'])) {
        if ($term instanceof WP_Term) {
            return $registry['cat:' . $term->slug] ?? null;
        }
        if (function_exists('is_shop') && is_shop()) {
            return $registry['shop'] ?? null;
        }
        return null;
    }

    // 2. Single-filter featured view -> only render if we have a bespoke guide AND URL is featured
    if (!function_exists('js_describe_single_filter_query') || !function_exists('js_is_featured_url') || !function_exists('js_filter_url')) {
        return null;
    }
    $single = js_describe_single_filter_query();
    if ($single === null) {
        return null;
    }

    $base_url      = function_exists('js_current_catalog_base_url') ? js_current_catalog_base_url() : '';
    $candidate_url = $base_url !== '' ? js_filter_url($single['key'], $single['slug'], $base_url) : '';
    if ($candidate_url === '' || !js_is_featured_url($candidate_url)) {
        return null;
    }

    if ($term instanceof WP_Term) {
        $key = 'cat:' . $term->slug . ':' . $single['key'] . ':' . $single['slug'];
        return $registry[$key] ?? null;
    }

    if (function_exists('is_shop') && is_shop()) {
        $key = 'shop:' . $single['key'] . ':' . $single['slug'];
        return $registry[$key] ?? null;
    }

    return null;
}

/**
 * Render the bottom SEO Buying Guide & FAQ block on qualifying archive pages.
 */
function js_render_catalog_seo_guide(): void {
    $guide = js_resolve_current_archive_guide();
    if ($guide === null) {
        return;
    }

    $page_link = static function (string $slug): string {
        $p = get_page_by_path($slug);
        return ($p instanceof WP_Post && $p->post_status === 'publish') ? (string) get_permalink($p) : '';
    };
    $size_guide_url = $page_link('size-guide');
    $shipping_url   = $page_link('shipping-policy');
    $returns_url    = $page_link('returns-refunds');
    ?>
    <section class="js-catalog-guide" aria-labelledby="js-catalog-guide-title">
        <div class="js-catalog-guide__grid">
            <div class="js-catalog-guide__prose">
                <span class="js-catalog-guide__eyebrow"><?php echo esc_html($guide['eyebrow']); ?></span>
                <h2 id="js-catalog-guide-title" class="js-catalog-guide__title"><?php echo esc_html($guide['heading']); ?></h2>

                <?php foreach ($guide['paragraphs'] as $para) : ?>
                    <p><?php echo esc_html($para); ?></p>
                <?php endforeach; ?>

                <?php if (!empty($guide['tips'])) : ?>
                    <ul class="js-catalog-guide__tips">
                        <?php foreach ($guide['tips'] as $tip) : ?>
                            <li><?php echo esc_html($tip); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if ($size_guide_url !== '' || $shipping_url !== '' || $returns_url !== '') : ?>
                    <div class="js-catalog-guide__links">
                        <?php if ($size_guide_url !== '') : ?>
                            <a href="<?php echo esc_url($size_guide_url); ?>"><?php esc_html_e('Size & Fit Guide →', 'jerseysmiths'); ?></a>
                        <?php endif; ?>
                        <?php if ($shipping_url !== '') : ?>
                            <a href="<?php echo esc_url($shipping_url); ?>"><?php esc_html_e('Worldwide Shipping →', 'jerseysmiths'); ?></a>
                        <?php endif; ?>
                        <?php if ($returns_url !== '') : ?>
                            <a href="<?php echo esc_url($returns_url); ?>"><?php esc_html_e('30-Day Returns & Warranty →', 'jerseysmiths'); ?></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($guide['faqs'])) : ?>
                <div class="js-catalog-guide__faqs">
                    <h3 class="js-catalog-guide__faq-heading"><?php esc_html_e('Frequently Asked Questions', 'jerseysmiths'); ?></h3>
                    <div class="js-catalog-faq-list">
                        <?php foreach ($guide['faqs'] as $idx => $faq) : ?>
                            <details class="js-catalog-faq"<?php echo $idx === 0 ? ' open' : ''; ?>>
                                <summary class="js-catalog-faq__q">
                                    <span><?php echo esc_html($faq['q']); ?></span>
                                    <span class="js-pdp-acc__icon" aria-hidden="true"></span>
                                </summary>
                                <div class="js-catalog-faq__a">
                                    <p><?php echo esc_html($faq['a']); ?></p>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php
}
