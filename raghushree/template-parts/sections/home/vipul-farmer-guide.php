<?php
/**
 * Homepage Bilingual Section: VIPUL Pipes Farmers & Dealers Guide (Hindi-English Mix).
 *
 * Concise, mobile-friendly bilingual cards linking directly to VIPUL Pipes
 * brand recognition, right-pipe selection, and direct WhatsApp/dealer enquiry.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_id      = get_queried_object_id();
$vipul_url    = function_exists( 'raghushree_get_vipul_pipes_url' ) ? raghushree_get_vipul_pipes_url() : raghushree_get_page_url( 'vipul-pipes' );
$enquiry_url  = raghushree_get_enquiry_url(
	array(
		'enquiry_type' => 'Dealer / Product Enquiry',
		'material'     => 'VIPUL Pipes (विपुल पाइप्स)',
	)
);

$guide_cards = array(
	array(
		'slot'    => 'vipul_id_pipe_print',
		'eyebrow' => 'असली पहचान · Brand Check',
		'title'   => 'पहचानिए असली विपुल पाइप्स',
		'desc'    => 'पाइप पर VIPUL का नाम, लोगो और कंपनी लेबल पहचानें।',
		'cta'     => 'असली पहचान देखें',
		'url'     => $vipul_url . '#brand-recognition',
		'alt'     => 'VIPUL Pipes brand name printed on green PVC pipe',
	),
	array(
		'slot'    => 'vipul_app_irrigation',
		'eyebrow' => 'सही पाइप चुनें · Selection Guide',
		'title'   => 'आपको किस काम के लिए पाइप चाहिए?',
		'desc'    => 'बागवानी, मोटर सक्शन या खेत की सिंचाई के लिए सही पाइप चुनें।',
		'cta'     => 'सही पाइप चुनें',
		'url'     => $vipul_url . '#choose-pipe',
		'alt'     => 'Agricultural field irrigation using PVC delivery pipe',
	),
	array(
		'slot'    => 'vipul_id_packaging',
		'eyebrow' => 'सीधा संपर्क · Dealer Support',
		'title'   => 'नज़दीकी डीलर और सीधा संपर्क',
		'desc'    => 'रेट, साइज़ या डीलर जानकारी के लिए Raghushree Plast से जुड़ें।',
		'cta'     => 'संपर्क करें',
		'url'     => $enquiry_url,
		'alt'     => 'VIPUL Pipes wrapped coil bundle with branded strapping',
	),
);
?>
<section class="section surface--pearl home-vipul-guide" id="home-vipul-guide" aria-labelledby="home-vipul-guide-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow'  => 'किसानों और डीलर्स के लिए · VIPUL Pipes Guide',
				'title'    => 'असली विपुल पाइप्स की पहचान और सही चुनाव',
				'title_id' => 'home-vipul-guide-title',
				'lead'     => 'हर खेत तक पानी, हर किसान के साथ भरोसा — simple Hindi & English guidance for farmers and dealers.',
			)
		);
		?>

		<div class="home-vipul-guide__grid">
			<?php foreach ( $guide_cards as $card ) : ?>
				<article class="home-vipul-guide-card reveal">
					<a class="home-vipul-guide-card__media" href="<?php echo esc_url( $card['url'] ); ?>">
						<?php
						echo raghushree_render_image(
							$card['slot'],
							$page_id,
							array(
								'size' => 'raghushree-card',
								'alt'  => $card['alt'],
							)
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						?>
					</a>
					<div class="home-vipul-guide-card__body">
						<span class="home-vipul-guide-card__eyebrow"><?php echo esc_html( $card['eyebrow'] ); ?></span>
						<h3 class="home-vipul-guide-card__title">
							<a href="<?php echo esc_url( $card['url'] ); ?>"><?php echo esc_html( $card['title'] ); ?></a>
						</h3>
						<p class="home-vipul-guide-card__desc"><?php echo esc_html( $card['desc'] ); ?></p>
						<a class="home-vipul-guide-card__link" href="<?php echo esc_url( $card['url'] ); ?>">
							<span><?php echo esc_html( $card['cta'] ); ?></span>
							<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<div class="home-vipul-guide__footer">
			<a class="btn btn--secondary" href="<?php echo esc_url( $vipul_url ); ?>">
				<span>पूरा विपुल पाइप्स पेज देखें</span>
				<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>
	</div>
</section>
