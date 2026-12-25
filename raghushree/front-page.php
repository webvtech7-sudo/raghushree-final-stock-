<?php
/**
 * Homepage Template — Clean D2C/B2C & VIPUL Pipes layout.
 *
 * Section order: two-banner hero → 3 × 3 packet grid → VIPUL Pipes click-here
 * spotlight (3rd section) → product coverflow → polymer & pipe category cards →
 * bilingual VIPUL farmers & dealers guide → business strengths → about preview →
 * visual product story → FAQs → final CTA.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main id="main-content">
	<?php
	// 1. Hero Section
	get_template_part( 'template-parts/sections/home/hero' );

	// 2. Shop the Polymer Packets — 3 × 3 image-first grid + Explore All
	get_template_part( 'template-parts/sections/home/product-categories' );

	// 3. VIPUL Pipes (विपुल पाइप्स) — Click-Here Agricultural Pipes Spotlight
	get_template_part( 'template-parts/sections/home/vipul-spotlight' );

	// 4. Product Showcase — centre-focused coverflow with blurred side slides
	get_template_part(
		'template-parts/components/product-coverflow',
		null,
		array( 'id' => 'home-product-showcase' )
	);

	// 5. Polymer & Pipe Categories — image-led cards after the showcase slider
	get_template_part(
		'template-parts/components/category-grid',
		null,
		array(
			'id'   => 'home-categories',
			'page' => 'home',
		)
	);

	// 6. VIPUL Pipes Bilingual Farmers & Dealers Guide (Hindi-English Mix)
	get_template_part( 'template-parts/sections/home/vipul-farmer-guide' );

	// 7. Business Strength / Trust Bar
	get_template_part( 'template-parts/sections/home/trust-bar' );

	// 8. About Raghushree
	get_template_part( 'template-parts/sections/home/about-preview' );

	// 9. Five-Slide Scroll-Pinned Visual Product Story
	get_template_part(
		'template-parts/components/visual-product-story',
		null,
		array(
			'id'   => 'home-visual-product-story',
			'page' => 'home',
		)
	);

	// 10. Frequently Asked Questions
	get_template_part( 'template-parts/sections/home/faq-section' );

	// 11. Final CTA and Enquiry
	get_template_part( 'template-parts/sections/home/final-cta' );
	?>
</main>

<?php
get_footer();
