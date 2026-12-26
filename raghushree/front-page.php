<?php
/**
 * Homepage Template — Clean D2C/B2C layout.
 *
 * Section order: two-banner hero → 3 × 3 packet grid → product coverflow →
 * polymer & pipe category cards → business strengths → about preview →
 * visual product story → FAQs → final CTA.
 *
 * The VIPUL Pipes spotlight and farmer guide moved to the separate VIPUL Pipes website.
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

	// 3. Product Showcase — centre-focused coverflow with blurred side slides
	get_template_part(
		'template-parts/components/product-coverflow',
		null,
		array( 'id' => 'home-product-showcase' )
	);

	// 4. Polymer & Pipe Categories — image-led cards after the showcase slider
	get_template_part(
		'template-parts/components/category-grid',
		null,
		array(
			'id'   => 'home-categories',
			'page' => 'home',
		)
	);

	// 5. Business Strength / Trust Bar
	get_template_part( 'template-parts/sections/home/trust-bar' );

	// 6. About Raghushree
	get_template_part( 'template-parts/sections/home/about-preview' );

	// 7. Five-Slide Scroll-Pinned Visual Product Story
	get_template_part(
		'template-parts/components/visual-product-story',
		null,
		array(
			'id'   => 'home-visual-product-story',
			'page' => 'home',
		)
	);

	// 8. Frequently Asked Questions
	get_template_part( 'template-parts/sections/home/faq-section' );

	// 9. Final CTA and Enquiry
	get_template_part( 'template-parts/sections/home/final-cta' );
	?>
</main>

<?php
get_footer();
