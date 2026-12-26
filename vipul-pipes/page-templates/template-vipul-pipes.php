<?php
/**
 * Template Name: VIPUL Pipes
 * Template Post Type: page
 *
 * Optional secondary landing page with the same VIPUL Pipes experience as the
 * home page (front-page.php). Normally not needed on this theme.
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
	// Same section order as front-page.php so a secondary landing page stays in sync.
	get_template_part( 'template-parts/sections/vipul-pipes/hero' );
	get_template_part( 'template-parts/sections/vipul-pipes/brand-recognition' );
	get_template_part( 'template-parts/sections/vipul-pipes/products-range' );
	get_template_part( 'template-parts/sections/vipul-pipes/identification-guide' );
	get_template_part( 'template-parts/sections/vipul-pipes/applications' );
	get_template_part( 'template-parts/sections/vipul-pipes/pipe-selector' );
	get_template_part( 'template-parts/sections/vipul-pipes/trust-confidence' );
	get_template_part( 'template-parts/sections/vipul-pipes/purchase-enquiry' );
	?>
</main>

<?php
get_footer();
