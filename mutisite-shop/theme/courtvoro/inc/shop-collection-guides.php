<?php
/** Buying guides and FAQs for the shop's supported jersey collections. */

defined( 'ABSPATH' ) || exit;

function courtvoro_shop_collection_guide_copy( string $slug ): array {
	return match ( $slug ) {
		'city-edition' => array(
			'description' => __( 'City Edition jerseys use the uniform to tell a local story. A team might work a neighborhood nickname, a landmark, a flag or a piece of franchise history into the lettering, colors or side panels. The same player can have several City Edition looks, so the team and season are the best starting points when you want a particular design.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Start with the team and season', 'courtvoro' ), __( 'Select the team under Categories, then choose a Season. If you only remember a color or front graphic, leave Season open and compare the product photos first.', 'courtvoro' ) ),
				array( __( 'Look beyond the front wordmark', 'courtvoro' ), __( 'Open the gallery to check side panels, back lettering and the player number. Two seasons can use a similar chest design and different trim or number styles.', 'courtvoro' ) ),
				array( __( 'Choose the cut after the design', 'courtvoro' ), __( 'Use Audience to narrow the listing to the person wearing it. Compare the measurements for that listing even if you already own a different edition from the same team.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'How is City Edition different from Icon Edition?', 'courtvoro' ), __( 'City Edition uses designs inspired by a team’s community or history and can change substantially between seasons. Icon Edition is the starting point when you want the team’s familiar primary-color look.', 'courtvoro' ) ),
				array( __( 'Can a City Edition design return in a later season?', 'courtvoro' ), __( 'Yes. A familiar design may return with a different base color, lettering or trim. Match the season and the front and back photos when you are looking for a specific release.', 'courtvoro' ) ),
				array( __( 'Can I add my own name and number to a City Edition jersey?', 'courtvoro' ), __( 'Check the exact product page for a Personalization field. Supported listings let you enter the requested details before adding the jersey to your cart.', 'courtvoro' ) ),
				array( __( 'What if I know the player but forget the season?', 'courtvoro' ), __( 'Start with the team and leave Season unrestricted. Search the player name or compare the available City Edition designs by color, front graphic and back number.', 'courtvoro' ) ),
			),
		),
		'association-edition' => array(
			'description' => __( 'Association Edition is the white-based uniform family. The team identity comes through in the chest lettering, the outline around the numbers and the trim at the collar and armholes. It is a useful starting point for shoppers who want a lighter jersey with recognizable team details, especially when comparing several white versions from the same franchise.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Compare the trim and lettering', 'courtvoro' ), __( 'Check the front photo for the wordmark and number outlines. Compare seasons if you remember a particular accent color, collar shape or side panel.', 'courtvoro' ) ),
				array( __( 'Check the listing color', 'courtvoro' ), __( 'Use the color named in the product title and compare the photos. If you plan to wear it over a dark shirt, choose your base layer and size with the intended look in mind.', 'courtvoro' ) ),
				array( __( 'Confirm the audience and cut', 'courtvoro' ), __( 'Compare the Audience, the fit named on the listing and its available sizes. A white jersey for the same player can appear in more than one cut.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'Is every white NBA jersey an Association Edition?', 'courtvoro' ), __( 'White can also appear in City, Classic and other editions. Look for Association Edition in the product title or edition information to identify the right collection.', 'courtvoro' ) ),
				array( __( 'How do I find the white jersey from a particular season?', 'courtvoro' ), __( 'Select the team, then use Season. Open the listing to confirm the wordmark, trim and player number against the uniform you remember.', 'courtvoro' ) ),
				array( __( 'How should I care for a white jersey?', 'courtvoro' ), __( 'Follow the garment’s care label and wash it with similar colors when the instructions allow. Check the label before applying any stain treatment near lettering or numbers.', 'courtvoro' ) ),
				array( __( 'Can I use the same size as my Icon Edition jersey?', 'courtvoro' ), __( 'Compare the two listings’ audience, cut and measurements first. A jersey that already fits is a useful reference, especially if it has the same cut.', 'courtvoro' ) ),
			),
		),
		'classic-edition' => array(
			'description' => __( 'Classic Edition revives a recognizable uniform from a franchise’s past. The visual clues may be an older chest wordmark, an earlier team color palette or trim associated with a particular era. A modern Classic Edition can reference a much older uniform, so pay attention to the period the design celebrates and the season listed for the jersey you are buying.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Identify the uniform era', 'courtvoro' ), __( 'Start with the team, then compare the front wordmark and collar against the look you remember. The season filter helps narrow similar colorways.', 'courtvoro' ) ),
				array( __( 'Read the season and player together', 'courtvoro' ), __( 'A current player may appear on a design that honors an older uniform. Confirm the name and number on the listing and in the back photo.', 'courtvoro' ) ),
				array( __( 'Measure for the cut being sold', 'courtvoro' ), __( 'Use the current listing’s size guide. The historical styling tells you what the jersey looks like, while the listed cut and measurements tell you how it will fit.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'How is Classic Edition different from Hardwood Classics?', 'courtvoro' ), __( 'Classic Edition is a named uniform edition that brings an earlier team look back. Hardwood Classics is another collection to try when shopping for historical teams, former players or a particular past era.', 'courtvoro' ) ),
				array( __( 'Why can a current player appear on a throwback design?', 'courtvoro' ), __( 'A team can bring back older graphics for a current season and put current player names on that design. Check the back photo to see which player the listing features.', 'courtvoro' ) ),
				array( __( 'Which year should I check if I want a specific version?', 'courtvoro' ), __( 'Check the listing’s Season or title to identify the version being sold. Use the front wordmark, trim and numbering to confirm the look it references.', 'courtvoro' ) ),
				array( __( 'What should I verify if I am buying one as a gift?', 'courtvoro' ), __( 'Confirm which team era and player the recipient wants, then choose the audience and measure a garment they already wear. The two checks solve different parts of the decision.', 'courtvoro' ) ),
			),
		),
		'earned-edition' => array(
			'description' => __( 'Earned Edition grew out of NBA uniform programs that recognized teams qualifying for the playoffs. Some releases rethink familiar team colors or use design cues seen on other alternates. It is especially worth shopping by franchise and season, because the teams included and the color choices depend on the release.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Choose a franchise first', 'courtvoro' ), __( 'Narrow the results to your team and review the available seasons. Start with the season open if you are shopping by a color you remember.', 'courtvoro' ) ),
				array( __( 'Compare similar alternate designs', 'courtvoro' ), __( 'Check the product edition as well as the base color. Front lettering, trim and side panels are often the fastest ways to tell related designs apart.', 'courtvoro' ) ),
				array( __( 'Verify the exact player version', 'courtvoro' ), __( 'Open the listing for the matching team and season, then confirm the player number in the back photo and choose from the sizes shown for that listing.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'Why do some teams have fewer Earned Edition options?', 'courtvoro' ), __( 'The original uniform programs were tied to playoff qualification in the relevant cycle. For shopping, check the team and season results shown for the release you are after.', 'courtvoro' ) ),
				array( __( 'Is Earned Edition the same as Statement Edition?', 'courtvoro' ), __( 'They are separate editions. An Earned design may share graphics or colors with a team’s Statement uniform, so use the listing’s edition and photos to confirm the one you want.', 'courtvoro' ) ),
				array( __( 'How can I find the exact colorway I remember?', 'courtvoro' ), __( 'Filter by the franchise and compare front and back photos across seasons. Pay particular attention to the base fabric, number outline and collar trim.', 'courtvoro' ) ),
				array( __( 'What if my team and size return an empty list?', 'courtvoro' ), __( 'Clear Size once to see which Earned designs are listed for your team. Reapply your size or compare the team’s Statement and City options if you are open to another alternate.', 'courtvoro' ) ),
			),
		),
		'fashion' => array(
			'description' => __( 'Fashion jerseys put the graphic and how you plan to wear it first. The collection includes basketball fan designs in different silhouettes, from sleeveless jerseys to baseball- or football-inspired cuts. Start with a team or color and use the listing photos to check the shape, closure and sleeve style before comparing sizes.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Pick the main color for your outfit', 'courtvoro' ), __( 'Start with a team or player if that matters most. Otherwise, compare the base color and largest graphic, then look at how the trim ties in with the clothes you plan to wear.', 'courtvoro' ) ),
				array( __( 'Check both sides of the jersey', 'courtvoro' ), __( 'Use the gallery to see whether the visual focus is on the chest, the back graphic or both. Review the listing details if you prefer a particular fabric or finish.', 'courtvoro' ) ),
				array( __( 'Build in room for your layers', 'courtvoro' ), __( 'Compare chest width and length with a top you like. Measure the jersey or tee you already layer over, then use the chart for the cut you are buying.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'Do Fashion jerseys all use an oversized fit?', 'courtvoro' ), __( 'Fit varies by listing. For a relaxed look, compare the chest and length measurements with a loose top you already own, then choose the size that gives you the room you want.', 'courtvoro' ) ),
				array( __( 'Where should I look for a team’s standard uniform colors?', 'courtvoro' ), __( 'Start with Icon Edition for primary team colors or Association Edition for a white-based look. Keep Fashion selected when the graphic or alternate palette matters most.', 'courtvoro' ) ),
				array( __( 'Can I tell whether a design is printed or stitched?', 'courtvoro' ), __( 'Look for the decoration method in the product details and use any close-up images to check the finish. The Fashion label covers a variety of designs and materials.', 'courtvoro' ) ),
				array( __( 'How can I choose a jersey to wear over a hoodie?', 'courtvoro' ), __( 'Measure a garment that already fits over the hoodie and compare its chest width, shoulder area and length with the jersey’s size guide.', 'courtvoro' ) ),
			),
		),
		'hardwood-classics' => array(
			'description' => __( 'Hardwood Classics is a good starting point when the uniform era matters as much as the team. Look for former players, vintage wordmarks, historical colorways and details you remember from watching an older team. If you have a particular lineup or highlight in mind, confirm both the uniform design and the name and number on the item.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Find the team from that era', 'courtvoro' ), __( 'Start with the team name shown on the jersey, especially if a franchise relocated or changed its branding. Search by player to surface different team eras from the same career.', 'courtvoro' ) ),
				array( __( 'Compare the graphics with your reference', 'courtvoro' ), __( 'Look at the chest wordmark, number styling and side panels. The front and back photos together help confirm a specific uniform version.', 'courtvoro' ) ),
				array( __( 'Check the fit on the current product', 'courtvoro' ), __( 'Read the cut and Audience on the listing, then compare its measurements. Two jerseys with a similar archival look may have different lengths or widths.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'How do I find a former player’s jersey from the right team?', 'courtvoro' ), __( 'Start with the player name, then check the team, color and number in the product title and gallery. Filter by the relevant team or season when available.', 'courtvoro' ) ),
				array( __( 'What is the difference between Hardwood Classics and Retro?', 'courtvoro' ), __( 'Hardwood Classics is useful when looking for a historical uniform or player era. Retro is a broader shopping category for vintage-inspired colors, trim and graphics.', 'courtvoro' ) ),
				array( __( 'Does the throwback design tell me how the jersey fits?', 'courtvoro' ), __( 'Use the product’s cut and size chart to judge fit. Compare its listed width and length against a jersey you already own, especially if you are choosing between two cuts.', 'courtvoro' ) ),
				array( __( 'Which details help distinguish two similar throwbacks?', 'courtvoro' ), __( 'Check the collar, number outline and side stripes first, then verify the team wordmark and back number. These details also help when two listings use the same base color.', 'courtvoro' ) ),
			),
		),
		'icon-edition' => array(
			'description' => __( 'Icon Edition is the primary-color side of a team’s uniform lineup. It is a straightforward choice when you want a jersey that reads as your team at a glance. Teams can refine their lettering, accents or color shades over time, so compare the exact design even if the main color looks familiar.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Choose the team’s main colorway', 'courtvoro' ), __( 'Use Categories to select your team. Check the base color and how the chest lettering is laid out on the listing rather than relying on the team name alone.', 'courtvoro' ) ),
				array( __( 'Confirm the player and number', 'courtvoro' ), __( 'Read the player name and number in the title and check the gallery. This is particularly helpful if the same player has multiple jerseys from different seasons.', 'courtvoro' ) ),
				array( __( 'Filter for the recipient', 'courtvoro' ), __( 'Choose an audience before size. If you are buying for someone else, matching their measurements and current team preference is more useful than guessing from a size letter.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'Is Icon Edition a good choice for a fan’s first jersey?', 'courtvoro' ), __( 'It is a good starting point when the fan wants their team’s recognizable colors. Confirm whether they prefer a specific player, a white jersey or a special alternate before choosing.', 'courtvoro' ) ),
				array( __( 'How does Icon Edition compare with Association Edition?', 'courtvoro' ), __( 'Icon Edition uses the team’s primary-color look. Association Edition uses a white base with team colors in the lettering and trim.', 'courtvoro' ) ),
				array( __( 'Why do two Icon jerseys from the same team look different?', 'courtvoro' ), __( 'Compare the listing season, front wordmark and placement of accent colors. Those elements can change across versions while the team’s primary color remains recognizable.', 'courtvoro' ) ),
				array( __( 'Where can I check for a personalized Icon jersey?', 'courtvoro' ), __( 'Open the product and look for the Personalization field. Before checkout, check the requested spelling and number together with the team color and size.', 'courtvoro' ) ),
			),
		),
		'jordan-edition' => array(
			'description' => __( 'Jordan Edition listings emphasize Jumpman detailing within a basketball jersey design. Jordan branding also appears on some jerseys categorized by their uniform edition, such as Statement Edition. Compare the team, season and main uniform design first, then look at the logo placement and trim to identify the exact version.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Start with the team and design', 'courtvoro' ), __( 'Filter by team and compare the actual color and chest wordmark. The logo can appear on very different uniforms, so look at the rest of the design as well.', 'courtvoro' ) ),
				array( __( 'Inspect the upper front and back', 'courtvoro' ), __( 'Use the gallery to see the logo placement, jersey lettering, player name and number. Check close-up photos when a subtle trim or logo color matters to you.', 'courtvoro' ) ),
				array( __( 'Use the listed cut for sizing', 'courtvoro' ), __( 'Choose an audience and check the fit named on the product page. Compare measurements when moving between a Jordan design and a different jersey you already own.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'Can a Statement Edition jersey also have a Jumpman logo?', 'courtvoro' ), __( 'Yes. A listing’s edition and its logo describe different features of the design. Check the product’s own gallery to confirm where and how the logo appears.', 'courtvoro' ) ),
				array( __( 'Does Jordan Edition mean the jersey features Michael Jordan?', 'courtvoro' ), __( 'Jordan Edition describes a design or branding detail. The player name and back number on the product page identify whose jersey you are buying.', 'courtvoro' ) ),
				array( __( 'How can I confirm which chest logo the jersey has?', 'courtvoro' ), __( 'Open the product gallery and inspect the upper front of that specific colorway. Use the team, season and complete listing title when comparing two near matches.', 'courtvoro' ) ),
				array( __( 'Should I size a Jordan Edition differently?', 'courtvoro' ), __( 'Use the exact product’s cut, audience and size measurements. Compare width and length against a jersey that fits the way you want.', 'courtvoro' ) ),
			),
		),
		'mashup' => array(
			'description' => __( 'Mashup jerseys bring design details from several parts of a team’s history onto one jersey. A familiar wordmark may sit beside older side stripes, an alternate color or a different style of number. This collection suits fans who like spotting references across eras and want a design that rewards a closer look.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Find the team and look for its signature detail', 'courtvoro' ), __( 'Compare the chest wordmark and the strongest color first. Once you find a match, check which side panels, stripes or number shapes complete the design.', 'courtvoro' ) ),
				array( __( 'Look for Mashup or Mixtape in the title', 'courtvoro' ), __( 'Some listings use both names. Check the edition, team and listed season together when searching for a specific design from a photo.', 'courtvoro' ) ),
				array( __( 'Use close-ups for lettering and trim', 'courtvoro' ), __( 'Look at back-number outlines, side panels and collar details before choosing. Check the product description for the cut and any details about the finish.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'Where should I look to spot the different design references?', 'courtvoro' ), __( 'Compare the front wordmark, side panels and back numbers. A blend can be concentrated in just one area, so look at the full gallery.', 'courtvoro' ) ),
				array( __( 'Why might a Mashup jersey also be called Mixtape?', 'courtvoro' ), __( 'Some listings use Mixtape as part of the design name. Use the team, season and product photos to confirm the version rather than relying on a single search term.', 'courtvoro' ) ),
				array( __( 'What should I compare if I am considering a Classic Edition too?', 'courtvoro' ), __( 'Choose Classic Edition to revisit a recognizable historical team look. Choose Mashup if you prefer to see elements from different looks combined in one design.', 'courtvoro' ) ),
				array( __( 'Will another player’s Mashup jersey look identical?', 'courtvoro' ), __( 'Compare the gallery for the actual listing. The team design may be shared, while the surname and number on the back change with the player.', 'courtvoro' ) ),
			),
		),
		'nba-x-kidsuper-hometown' => array(
			'description' => __( 'The NBA x KidSuper Hometown collection uses illustrated team and city themes. Color combinations and artwork are a major part of the appeal. Start with the franchise, then open the product gallery and look at the complete graphic before choosing an audience and size.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Shop by team, then by artwork', 'courtvoro' ), __( 'Look for the team name and Hometown in the product title. Compare the shapes and colors in the gallery if the recipient is looking for a specific illustration.', 'courtvoro' ) ),
				array( __( 'Check the cut before comparing sizes', 'courtvoro' ), __( 'Read the Audience and fit on the product page. When the listing says Unisex, compare the measurements with a top that fits the person who will wear it.', 'courtvoro' ) ),
				array( __( 'Check both sides for gift details', 'courtvoro' ), __( 'Use the back photo to verify any lettering, number or artwork. It helps to know whether the recipient wants a specific player or simply the team’s illustrated design.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'How do I find the Hometown design for a specific team?', 'courtvoro' ), __( 'Select the team while keeping Hometown selected. If you get few results, clear Size and check which designs are listed for that franchise before reapplying your size.', 'courtvoro' ) ),
				array( __( 'Does Hometown mean the same thing as City Edition?', 'courtvoro' ), __( 'Both can highlight local identity. Hometown refers to the KidSuper collaboration, while City Edition is a separate team uniform edition. The listing title identifies the collection.', 'courtvoro' ) ),
				array( __( 'How can I check whether the artwork covers the back?', 'courtvoro' ), __( 'Open the back photo and check where the artwork and lettering sit. Compare the front and back together to see what will be visible when the jersey is worn.', 'courtvoro' ) ),
				array( __( 'How should I choose a Unisex size for a gift?', 'courtvoro' ), __( 'Measure the chest width and length of a top the recipient already wears. Match those figures to the guide for the exact Hometown jersey you are considering.', 'courtvoro' ) ),
			),
		),
		'retro' => array(
			'description' => __( 'Retro is the place to browse for a vintage basketball look. You may find older-style scripts, contrast piping, throwback palettes and graphic details on jerseys from different seasons. If your main goal is a particular historical uniform, compare the Retro results with Hardwood Classics and use the product photos to confirm the version.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Decide which detail matters most', 'courtvoro' ), __( 'Start with the team if the franchise matters most. If you are shopping for a look, compare the front wordmark, base color and striped collar before narrowing by season.', 'courtvoro' ) ),
				array( __( 'Verify the year if you have a reference photo', 'courtvoro' ), __( 'Use the season in the listing together with the photos. Check the back and number outlines if you want to match a particular game-era design.', 'courtvoro' ) ),
				array( __( 'Choose your fit for everyday wear', 'courtvoro' ), __( 'For layering, measure a top that fits over what you usually wear. Compare its length and flat chest width against the jersey’s size guidance.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'Can Retro include a newer jersey with vintage styling?', 'courtvoro' ), __( 'Yes. Retro describes the design look. Check the listed season and product details if you want a particular uniform period or release.', 'courtvoro' ) ),
				array( __( 'Where do I look for an exact historical team uniform?', 'courtvoro' ), __( 'Try Hardwood Classics or Classic Edition alongside Retro. Compare the season, front wordmark, collar and back number to your reference.', 'courtvoro' ) ),
				array( __( 'Can I search by a player who played for different teams?', 'courtvoro' ), __( 'Yes. After searching the player name, confirm the team and number on the listing. If you already know the franchise, start with Categories to narrow your choices.', 'courtvoro' ) ),
				array( __( 'Which detail is easiest to overlook in Retro photos?', 'courtvoro' ), __( 'Small trim changes can make a big difference. Check the collar stripe, side panel and outline around the numbers on both sides before choosing.', 'courtvoro' ) ),
			),
		),
		'select-series' => array(
			'description' => __( 'Select Series is a useful collection when you are shopping for a particular player and want a design with alternate graphics or color details. Some jerseys make the player connection through a prominent number or illustration, while others use a subtler palette. Compare the full listing to see which design, team and cut your choice represents.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Start with your player', 'courtvoro' ), __( 'Search the player name or choose their team. Verify the team in the actual title if you want a jersey from a specific stint in that player’s career.', 'courtvoro' ) ),
				array( __( 'Check the full design name', 'courtvoro' ), __( 'Look for the model, edition wording and named color. Two Select Series listings for the same player can have different graphics, cuts or color accents.', 'courtvoro' ) ),
				array( __( 'Compare the fit and availability', 'courtvoro' ), __( 'Check whether the jersey is listed for Men, Youth or another audience. Use the measurements for that cut and confirm that your preferred size is selectable.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'Does every Select Series jersey belong to the Rookie of the Year collection?', 'courtvoro' ), __( 'Select Series includes broader player designs. Choose the separate Rookie of the Year filter if you specifically want a listing tied to that award theme.', 'courtvoro' ) ),
				array( __( 'How can I tell two Select Series versions of the same player apart?', 'courtvoro' ), __( 'Compare the full design name, stated color and photos. Look at the side panels and back graphics in addition to the player number.', 'courtvoro' ) ),
				array( __( 'Can I buy by player number alone?', 'courtvoro' ), __( 'Use the number along with the name and franchise. Players may change teams or numbers, and different players can wear the same number.', 'courtvoro' ) ),
				array( __( 'Should I use my usual Swingman size?', 'courtvoro' ), __( 'A Swingman jersey that fits is a useful reference. Compare the cut and measurements for that exact Select Series listing before choosing the same size.', 'courtvoro' ) ),
			),
		),
		'select-series-rookie-of-the-year' => array(
			'description' => __( 'Select Series Rookie of the Year jerseys celebrate players associated with the award. This is the collection to browse when the player and award theme matter most. Use the complete product title and photos to identify the design, because the jersey’s team, number and color are specific to the listing.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Match the award collection in the title', 'courtvoro' ), __( 'Look for Rookie of the Year or ROY along with Select Series. Search by the player’s full name if you are trying to find one specific version.', 'courtvoro' ) ),
				array( __( 'Check the team and uniform version', 'courtvoro' ), __( 'Use the product title and the front and back photos to confirm the team, number and color. If you want a historically specific combination, compare those details with your reference.', 'courtvoro' ) ),
				array( __( 'Choose a size from the actual listing', 'courtvoro' ), __( 'Read the audience and cut first, then check the available sizes. For a gift, use the measurements of a jersey or top the recipient already wears.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'What does ROY mean in a jersey listing?', 'courtvoro' ), __( 'ROY stands for Rookie of the Year. On these pages, it identifies the award-themed Select Series design. Check the title and photos for the specific player version.', 'courtvoro' ) ),
				array( __( 'Does the team on the jersey always represent the player’s rookie team?', 'courtvoro' ), __( 'Use the team shown on the specific product to identify the jersey. The collection celebrates the award, and a themed release can represent a team from another part of the player’s career.', 'courtvoro' ) ),
				array( __( 'How do I distinguish the ROY jersey from another Select Series design?', 'courtvoro' ), __( 'Keep the Rookie of the Year filter selected and look for ROY in the title. Compare the team, back number and graphics before buying.', 'courtvoro' ) ),
				array( __( 'Where can I look if my player or size is missing?', 'courtvoro' ), __( 'Check the wider Select Series collection or the player’s team page. Clear Size first if you want to see which award-theme versions are currently listed.', 'courtvoro' ) ),
			),
		),
		'statement-edition' => array(
			'description' => __( 'Statement Edition is an alternate team uniform that often emphasizes a stronger color contrast, a different wordmark or a bolder use of team colors. It is a good place to start when you want a distinctive team look. The base color and trim vary between teams and seasons, so choose by the exact uniform you like.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Choose a team and compare seasons', 'courtvoro' ), __( 'Some teams have more than one Statement look across seasons. Start with the franchise, then compare the front wordmark and side panels before choosing a year.', 'courtvoro' ) ),
				array( __( 'Check the base color and trim', 'courtvoro' ), __( 'Read the named color as well as the photos. Look for the collar, outline around the player number and any alternate accents that matter to you.', 'courtvoro' ) ),
				array( __( 'Confirm audience, cut and customization', 'courtvoro' ), __( 'Pick the appropriate Audience and check the size guide on the product page. Look for a Personalization field if you want to enter your own details.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'Are all Statement Edition jerseys black?', 'courtvoro' ), __( 'Statement colors depend on the team and season. Compare the base color named in the product title with the front and back photos before choosing.', 'courtvoro' ) ),
				array( __( 'What is the difference between Statement and City Edition?', 'courtvoro' ), __( 'Statement is a team alternate that often reworks its visual identity. City Edition draws more directly on local stories or community references. Team and season photos help you compare the two.', 'courtvoro' ) ),
				array( __( 'Can I personalize a Statement Edition jersey?', 'courtvoro' ), __( 'Open the specific product and look for the Personalization field. Enter the details it asks for and check the name, number, size and color in your cart.', 'courtvoro' ) ),
				array( __( 'What if I know the color but not the season?', 'courtvoro' ), __( 'Filter by team and keep Season open at first. Compare the listing color names, chest graphics and trim to narrow down the version.', 'courtvoro' ) ),
			),
		),
		'youth' => array(
			'description' => __( 'Youth is an audience filter for younger fans. Within it you can still shop by team, player and jersey edition. The useful starting point is the person’s measurements and how they plan to wear the jersey. CourtVoro’s size guide lists separate Youth and Kids charts so you can compare the right age group and garment measurements before ordering.', 'courtvoro' ),
			'tips' => array(
				array( __( 'Check the Youth chart first', 'courtvoro' ), __( 'Compare the wearer’s chest and height with the Youth chart. You can also compare the width and length of a top that already fits, using the measurement method shown in the guide.', 'courtvoro' ) ),
				array( __( 'Leave room for how it will be worn', 'courtvoro' ), __( 'Decide whether the jersey will go over a T-shirt or hoodie. If it will be layered, compare it with a top that already fits over the intended layer.', 'courtvoro' ) ),
				array( __( 'Pick the team and version after sizing', 'courtvoro' ), __( 'With Youth selected, use the team and edition filters to narrow choices. Confirm the player number and size in the product listing before adding it to your cart.', 'courtvoro' ) ),
			),
			'faqs' => array(
				array( __( 'What is the difference between Youth and Kids sizing?', 'courtvoro' ), __( 'They are separate audience groups with separate charts. Check the Audience on the listing and use that chart when comparing chest measurements, height and garment length.', 'courtvoro' ) ),
				array( __( 'What should I do if a child is between two sizes?', 'courtvoro' ), __( 'Compare both sizes with a garment they already wear and consider layering. Choose the measurements that give the preferred room around the chest and the right length.', 'courtvoro' ) ),
				array( __( 'Can I find Youth jerseys in City or Statement Edition?', 'courtvoro' ), __( 'Yes. Keep Youth selected and add one edition filter. If the combination is sparse, clear Size or Season temporarily to see the available designs.', 'courtvoro' ) ),
				array( __( 'Can I order a Youth jersey with a custom name and number?', 'courtvoro' ), __( 'Look for Youth listings with a Personalization field. Choose the size first, fill in the requested details, and confirm the spelling and number in the cart.', 'courtvoro' ) ),
			),
		),
		default => array(),
	};
}
