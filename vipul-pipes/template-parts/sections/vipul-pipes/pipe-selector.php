<?php
/**
 * VIPUL Pipes — Section F: Choose the Right Pipe.
 *
 * Clean, mobile-friendly interactive pipe selection guide ("आपको किस काम के लिए पाइप चाहिए?").
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_id  = get_queried_object_id();
$products = raghushree_get_vipul_products();

$products_by_cat = array();
foreach ( $products as $item ) {
	$slug = $item['category_slug'];
	if ( ! isset( $products_by_cat[ $slug ] ) ) {
		$products_by_cat[ $slug ] = array();
	}
	$products_by_cat[ $slug ][] = $item;
}

$selector_options = array(
	array(
		'key'         => 'pvc-tubing',
		'hi_question' => 'बागवानी, नर्सरी या रोज़मर्रा पानी देना',
		'en_question' => 'Gardening & Light Watering',
		'recommended' => 'PVC Tubing & Garden Pipes',
		'hi_rec'      => 'सुझाव: विपुल PVC फ्लेक्सिबल और गार्डन पाइप',
		'why'         => 'Flexible, easy-to-carry water pipes for orchards, nurseries, and vegetable plots.',
		'slot'        => 'vipul_prod_garden',
	),
	array(
		'key'         => 'pvc-suction-pipes',
		'hi_question' => 'मोटर, पंप या बोरवेल से पानी खींचना',
		'en_question' => 'Water Pumps & Heavy Suction',
		'recommended' => 'PVC Suction Pipes',
		'hi_rec'      => 'सुझाव: PVC फ्लेक्सिबल सक्शन व डक्ट पाइप',
		'why'         => 'Built for pump suction lines drawing water from borewells, ponds, canals, and tanks.',
		'slot'        => 'vipul_prod_suction',
	),
	array(
		'key'         => 'lay-flat-pipes',
		'hi_question' => 'खेत से खेत लंबी दूरी तक सिंचाई',
		'en_question' => 'Long-Distance Field Irrigation',
		'recommended' => 'Lay Flat Pipes',
		'hi_rec'      => 'सुझाव: ले-फ्लैट ट्यूब व हाई-प्रेशर ले-फ्लैट पाइप',
		'why'         => 'Ideal for open crop fields where flat rolling saves storage space.',
		'slot'        => 'vipul_prod_layflat',
	),
	array(
		'key'         => 'industrial-hoses',
		'hi_question' => 'कृषि मशीनरी या ऑयल/इंडस्ट्रियल उपयोग',
		'en_question' => 'Machinery & Oil Utility',
		'recommended' => 'Industrial Hoses',
		'hi_rec'      => 'सुझाव: ऑयल होज़ और इंडस्ट्रियल पाइप',
		'why'         => 'Purpose-built hoses for farm equipment workshops and oil transfer lines.',
		'slot'        => 'vipul_prod_hose',
	),
);
?>
<section id="choose-pipe" class="section surface--white" aria-labelledby="vipul-selector-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow'  => 'Selection Guide · सही पाइप चुनें',
				'title'    => 'आपको किस काम के लिए पाइप चाहिए?',
				'title_id' => 'vipul-selector-title',
				'lead'     => 'Select your farm requirement to see the matching pipe range.',
			)
		);
		?>

		<div class="vipul-selector" data-vipul-selector>
			<div class="vipul-selector__choices" role="radiogroup" aria-label="<?php esc_attr_e( 'Select your pipe requirement', 'raghushree' ); ?>">
				<?php foreach ( $selector_options as $idx => $opt ) : ?>
					<button
						type="button"
						class="vipul-choice-card<?php echo 0 === $idx ? ' is-active' : ''; ?>"
						role="radio"
						aria-checked="<?php echo 0 === $idx ? 'true' : 'false'; ?>"
						data-vipul-choice="<?php echo esc_attr( $opt['key'] ); ?>"
					>
						<span class="vipul-choice-card__num" aria-hidden="true">0<?php echo esc_html( (string) ( $idx + 1 ) ); ?></span>
						<strong class="vipul-choice-card__hi"><?php echo esc_html( $opt['hi_question'] ); ?></strong>
						<span class="vipul-choice-card__en"><?php echo esc_html( $opt['en_question'] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="vipul-selector__results">
				<?php foreach ( $selector_options as $idx => $opt ) : ?>
					<?php
					$matched_items = isset( $products_by_cat[ $opt['key'] ] ) ? $products_by_cat[ $opt['key'] ] : array();
					$matched_names = array();
					$photo_post_id = 0;
					foreach ( $matched_items as $matched ) {
						$matched_names[] = $matched['title'];
						if ( 0 === $photo_post_id && ! empty( $matched['has_real_image'] ) && (int) $matched['id'] > 0 ) {
							$photo_post_id = (int) $matched['id'];
						}
					}
					$wa_rec_url    = raghushree_get_whatsapp_url(
						sprintf( 'Hello Raghushree Team, I need guidance for %s (%s). Please suggest the right pipe size and details.', $opt['recommended'], $opt['en_question'] )
					);
					?>
					<div
						class="vipul-rec-card<?php echo 0 === $idx ? ' is-active' : ''; ?>"
						data-vipul-result="<?php echo esc_attr( $opt['key'] ); ?>"
						<?php echo 0 !== $idx ? ' hidden' : ''; ?>
					>
						<div class="vipul-rec-card__media">
							<?php
							raghushree_render_image(
								$opt['slot'],
								array(
									'post_id' => $photo_post_id,
									'size'    => 'large',
									'sizes'   => '(min-width: 840px) 270px, 240px',
									'alt'     => $opt['recommended'],
								)
							);
							?>
						</div>
						<div class="vipul-rec-card__body">
							<span class="eyebrow"><?php echo esc_html( $opt['hi_rec'] ); ?></span>
							<h3><?php echo esc_html( $opt['recommended'] ); ?></h3>
							<p class="vipul-rec-card__why"><?php echo esc_html( $opt['why'] ); ?></p>

							<?php if ( ! empty( $matched_names ) ) : ?>
								<ul class="vipul-rec-card__tags">
									<?php foreach ( $matched_names as $prod_name ) : ?>
										<li><?php echo esc_html( $prod_name ); ?></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>

							<div class="vipul-rec-card__actions">
								<a class="btn btn--primary btn--sm" href="#vipul-products" data-vipul-jump-filter="<?php echo esc_attr( $opt['key'] ); ?>">
									<span><?php esc_html_e( 'View Matching Products', 'raghushree' ); ?></span>
									<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</a>
								<a class="btn btn--whatsapp btn--sm" href="<?php echo esc_url( $wa_rec_url ); ?>" target="_blank" rel="noopener noreferrer">
									<?php echo raghushree_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<span><?php esc_html_e( 'Ask on WhatsApp', 'raghushree' ); ?></span>
								</a>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
