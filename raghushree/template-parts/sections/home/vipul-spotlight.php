<?php
/**
 * Homepage Section 3: VIPUL Pipes (विपुल पाइप्स) Click-Here Spotlight.
 *
 * Clean, mobile-friendly Hindi-English entry section directing farmers and
 * buyers to the dedicated VIPUL Pipes brand experience.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_id      = get_queried_object_id();
$vipul_url    = function_exists( 'raghushree_get_vipul_pipes_url' ) ? raghushree_get_vipul_pipes_url() : raghushree_get_page_url( 'vipul-pipes' );
$whatsapp_url = raghushree_get_whatsapp_url( 'Hello Raghushree Team, I want information about VIPUL Pipes (विपुल पाइप्स) for agriculture and irrigation.' );
?>
<section class="section surface--white home-vipul" id="home-vipul-pipes" aria-labelledby="home-vipul-title">
	<div class="container">
		<div class="home-vipul-card reveal">
			<div class="home-vipul-card__content">
				<div class="home-vipul-pill">
					<span class="home-vipul-pill__mark" aria-hidden="true">V</span>
					<span class="home-vipul-pill__brand">VIPUL PIPES</span>
					<span class="home-vipul-pill__hi">विपुल पाइप्स</span>
				</div>

				<h2 class="home-vipul-card__title" id="home-vipul-title">
					खेती और सिंचाई के लिए विपुल पाइप्स — यहाँ क्लिक करें
				</h2>

				<p class="home-vipul-card__desc">
					खेतों में सिंचाई, मोटर पंप सक्शन और बागवानी के लिए असली <strong>VIPUL PVC Garden, Suction और Lay-Flat Pipes</strong> — सीधे Raghushree Plast से।
				</p>

				<div class="home-vipul-card__actions">
					<a class="btn btn--primary" href="<?php echo esc_url( $vipul_url ); ?>">
						<span>विपुल पाइप्स देखें — यहाँ क्लिक करें</span>
						<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
					<a class="btn btn--whatsapp" href="<?php echo esc_url( $whatsapp_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php echo raghushree_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span>WhatsApp पर पूछें</span>
					</a>
				</div>
			</div>

			<div class="home-vipul-card__visuals">
				<a class="home-vipul-card__hero-media" href="<?php echo esc_url( $vipul_url ); ?>" aria-label="<?php esc_attr_e( 'Open VIPUL Pipes experience', 'raghushree' ); ?>">
					<?php
					echo raghushree_render_image(
						'vipul_hero',
						$page_id,
						array(
							'size' => 'raghushree-hero',
							'alt'  => 'VIPUL Pipes agricultural irrigation water delivery in Indian farmland',
						)
					); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				</a>

				<div class="home-vipul-card__thumbs">
					<a class="home-vipul-thumb" href="<?php echo esc_url( $vipul_url . '#vipul-products' ); ?>">
						<span class="home-vipul-thumb__media">
							<?php
							echo raghushree_render_image(
								'vipul_prod_garden',
								$page_id,
								array(
									'size' => 'full',
									'alt'  => 'Vipul PVC Flexible & Garden Pipes',
								)
							); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							?>
						</span>
						<span class="home-vipul-thumb__label">गार्डन पाइप</span>
					</a>
					<a class="home-vipul-thumb" href="<?php echo esc_url( $vipul_url . '#vipul-products' ); ?>">
						<span class="home-vipul-thumb__media">
							<?php
							echo raghushree_render_image(
								'vipul_prod_suction',
								$page_id,
								array(
									'size' => 'full',
									'alt'  => 'PVC Suction Pipes for farm pumps',
								)
							); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							?>
						</span>
						<span class="home-vipul-thumb__label">सक्शन पाइप</span>
					</a>
					<a class="home-vipul-thumb" href="<?php echo esc_url( $vipul_url . '#vipul-products' ); ?>">
						<span class="home-vipul-thumb__media">
							<?php
							echo raghushree_render_image(
								'vipul_prod_layflat',
								$page_id,
								array(
									'size' => 'full',
									'alt'  => 'Lay Flat Irrigation Pipes',
								)
							); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							?>
						</span>
						<span class="home-vipul-thumb__label">ले-फ्लैट पाइप</span>
					</a>
				</div>
			</div>
		</div>
	</div>
</section>
