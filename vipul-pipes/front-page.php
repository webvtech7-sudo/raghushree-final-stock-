<?php
/**
 * Homepage Template — VIPUL Pipes (विपुल पाइप्स) brand experience.
 *
 * On this theme the VIPUL Pipes experience IS the home page. Section order:
 * hero → brand recognition → products range (buy online) → identification guide →
 * agricultural applications → pipe selector → farmer trust & dealer support →
 * purchase & enquiry action hub.
 *
 * @package VIPUL_Pipes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main id="main-content" class="vipul-page">
	<?php
	// 1. Hero — Hindi headline, brand lockup, primary actions.
	get_template_part( 'template-parts/sections/vipul-pipes/hero' );

	// 2. Brand recognition — official logo image and how to spot the VIPUL mark.
	get_template_part( 'template-parts/sections/vipul-pipes/brand-recognition' );

	// 3. Products range — the four pipe categories with online-buy pricing when configured.
	get_template_part( 'template-parts/sections/vipul-pipes/products-range' );

	// 4. Identification guide — genuine product checks.
	get_template_part( 'template-parts/sections/vipul-pipes/identification-guide' );

	// 5. Agricultural & industrial applications.
	get_template_part( 'template-parts/sections/vipul-pipes/applications' );

	// 6. Pipe selector — which pipe for which job.
	get_template_part( 'template-parts/sections/vipul-pipes/pipe-selector' );

	// 7. Farmer trust, verified testimonials/videos (Customizer) and dealer support.
	get_template_part( 'template-parts/sections/vipul-pipes/trust-confidence' );

	// 8. Purchase & enquiry action hub.
	get_template_part( 'template-parts/sections/vipul-pipes/purchase-enquiry' );
	?>
</main>

<?php
get_footer();
