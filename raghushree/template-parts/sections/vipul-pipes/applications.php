<?php
/**
 * VIPUL Pipes — Section E: Agricultural Applications.
 *
 * Clean 4:3 photography cards with Hindi headings and concise English guidance.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_id = get_queried_object_id();

$applications = array(
	array(
		'slot'     => 'vipul_app_irrigation',
		'hi_title' => 'खेतों में सिंचाई',
		'en_title' => 'Field & Crop Irrigation',
		'desc'     => 'Daily water delivery across vegetable plots, row crops, and farm beds.',
		'cat_slug' => 'pvc-tubing',
		'cat_name' => 'PVC Flexible & Garden Pipes',
		'alt'      => 'Agricultural field irrigation using PVC water delivery pipe',
	),
	array(
		'slot'     => 'vipul_app_water_transfer',
		'hi_title' => 'पानी पहुँचाने के समाधान',
		'en_title' => 'Pump Suction & Water Transfer',
		'desc'     => 'Pump-connected suction lines for tube-wells, ponds, canals, and tanks.',
		'cat_slug' => 'pvc-suction-pipes',
		'cat_name' => 'PVC Suction Pipes',
		'alt'      => 'Farm water pump with PVC suction pipe drawing irrigation water',
	),
	array(
		'slot'     => 'vipul_app_gardening',
		'hi_title' => 'बागवानी और नर्सरी',
		'en_title' => 'Gardening, Orchards & Nurseries',
		'desc'     => 'Flexible garden pipes for orchards, nurseries, and kitchen gardens.',
		'cat_slug' => 'pvc-tubing',
		'cat_name' => 'Vipul PVC Flexible & Garden Pipes',
		'alt'      => 'Flexible PVC garden pipe watering plants in a horticulture nursery',
	),
	array(
		'slot'     => 'vipul_app_layflat',
		'hi_title' => 'लंबी दूरी तक खेत से खेत सिंचाई',
		'en_title' => 'Lay-Flat Field Water Delivery',
		'desc'     => 'Roll-flat hoses for open field furrows with compact seasonal storage.',
		'cat_slug' => 'lay-flat-pipes',
		'cat_name' => 'Lay Flat Pipes',
		'alt'      => 'Lay-flat agricultural irrigation pipe carrying water across crop furrows',
	),
);
?>
<section id="agricultural-applications" class="section surface--pearl" aria-labelledby="vipul-apps-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow'  => 'Agricultural Applications · कृषि उपयोग',
				'title'    => 'Where Farmers Use VIPUL Pipes',
				'title_id' => 'vipul-apps-title',
				'lead'     => 'Practical irrigation and water-transfer uses across Indian farms.',
			)
		);
		?>

		<div class="vipul-apps-grid">
			<?php foreach ( $applications as $app ) : ?>
				<article class="vipul-app-card reveal">
					<div class="vipul-app-card__media">
						<span class="vipul-app-card__badge"><?php echo esc_html( $app['hi_title'] ); ?></span>
						<?php
						echo raghushree_render_image(
							$app['slot'],
							$page_id,
							array(
								'size' => 'raghushree-card',
								'alt'  => $app['alt'],
							)
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						?>
					</div>
					<div class="vipul-app-card__body">
						<span class="vipul-app-card__tag"><?php echo esc_html( $app['cat_name'] ); ?></span>
						<h3 class="vipul-app-card__title">
							<span><?php echo esc_html( $app['hi_title'] ); ?></span>
							<small><?php echo esc_html( $app['en_title'] ); ?></small>
						</h3>
						<p class="vipul-app-card__desc"><?php echo esc_html( $app['desc'] ); ?></p>
						<a
							class="vipul-app-card__link"
							href="#vipul-products"
							data-vipul-jump-filter="<?php echo esc_attr( $app['cat_slug'] ); ?>"
						>
							<span><?php esc_html_e( 'See matching pipes', 'raghushree' ); ?></span>
							<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
