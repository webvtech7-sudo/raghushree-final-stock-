<?php
/**
 * Template Name: About Page
 * Template Post Type: page
 *
 * About VIPUL Pipes — brand overview (verified facts only), how to recognise a
 * genuine VIPUL pipe, and farmer trust / dealer support.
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
	// 1–3. Banner, company overview, pipe families, how to buy.
	get_template_part( 'template-parts/sections/about/vipul-about' );

	// 4. Official brand mark & how to recognise genuine VIPUL Pipes.
	get_template_part( 'template-parts/sections/vipul-pipes/brand-recognition' );

	// 5. Farmer trust, verified testimonials/videos (Customizer) and dealer support.
	get_template_part( 'template-parts/sections/vipul-pipes/trust-confidence' );
	?>
</main>

<?php
get_footer();
