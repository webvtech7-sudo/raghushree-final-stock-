<?php
/**
 * Template Name: VIPUL Pipes
 * Template Post Type: page
 *
 * Clean, mobile-first consumer & farmer-focused brand experience for
 * VIPUL Pipes (विपुल पाइप्स) within Raghushree Plast Products Pvt. Ltd.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main id="main-content" class="vipul-page">
	<?php
	get_template_part( 'template-parts/sections/vipul-pipes/hero' );
	get_template_part( 'template-parts/sections/vipul-pipes/brand-recognition' );
	get_template_part( 'template-parts/sections/vipul-pipes/identification-guide' );
	get_template_part( 'template-parts/sections/vipul-pipes/products-range' );
	get_template_part( 'template-parts/sections/vipul-pipes/applications' );
	get_template_part( 'template-parts/sections/vipul-pipes/pipe-selector' );
	?>
</main>

<?php
get_footer();
