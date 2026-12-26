<?php
/**
 * VIPUL Pipes — Section A: Hero Section.
 *
 * Crisp, uncluttered mobile-first hero preserving the VIPUL brand lockup,
 * Hindi headline, concise English description, and primary action buttons.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_id      = get_queried_object_id();
$whatsapp_url = raghushree_get_whatsapp_url( 'Hello Raghushree Team, I would like information about VIPUL Pipes (विपुल पाइप्स) for agriculture and irrigation.' );
?>
<section class="vipul-hero surface--ink" aria-labelledby="vipul-hero-title">
	<div class="vipul-hero__inner container">
		<div class="vipul-hero__grid">
			<div class="vipul-hero__content">
				<div class="vipul-brand-pill">
					<span class="vipul-brand-pill__mark" aria-hidden="true">V</span>
					<span class="vipul-brand-pill__text">
						<strong>VIPUL PIPES</strong>
						<span class="vipul-brand-pill__hi">विपुल पाइप्स</span>
					</span>
				</div>

				<h1 class="vipul-hero__title" id="vipul-hero-title">हर खेत तक पानी, हर किसान के साथ भरोसा।</h1>

				<p class="vipul-hero__lead">
					<?php esc_html_e( 'PVC garden, suction, and lay-flat agricultural irrigation pipes by Raghushree Plast Products Pvt. Ltd.', 'raghushree' ); ?>
				</p>

				<div class="vipul-hero__actions">
					<a class="btn btn--primary" href="#vipul-products">
						<span><?php esc_html_e( 'Explore Products', 'raghushree' ); ?></span>
						<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
					<a class="btn btn--whatsapp" href="<?php echo esc_url( $whatsapp_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php echo raghushree_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'Enquire on WhatsApp', 'raghushree' ); ?></span>
					</a>
				</div>
			</div>

			<div class="vipul-hero__media-wrap">
				<figure class="vipul-hero__media">
					<?php
					echo raghushree_render_image(
						'vipul_hero',
						$page_id,
						array(
							'size'          => 'raghushree-hero',
							'loading'       => 'eager',
							'fetchpriority' => 'high',
							'alt'           => 'Agricultural field irrigation representing VIPUL Pipes farm water delivery solutions',
						)
					); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				</figure>
			</div>
		</div>
	</div>
</section>
