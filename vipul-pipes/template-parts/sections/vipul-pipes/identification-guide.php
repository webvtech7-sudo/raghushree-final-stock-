<?php
/**
 * VIPUL Pipes — Section C: Product Identification Guide.
 *
 * Sticky left checkpoint navigator paired with 4 visual identification cards on the right.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_id = get_queried_object_id();

$guide_steps = array(
	array(
		'id'       => 'pipe-print',
		'slot'     => 'vipul_id_pipe_print',
		'step'     => 'Check 01',
		'hi_label' => 'पाइप की सतह पर VIPUL प्रिंटिंग',
		'title'    => 'Brand Name Printed on Pipe',
		'desc'     => 'Look along the outer pipe wall for crisp, repeating VIPUL PIPES printing.',
		'alt'      => 'VIPUL Pipes brand name printed along green PVC pipe surface',
	),
	array(
		'id'       => 'logo-placement',
		'slot'     => 'vipul_id_logo_placement',
		'step'     => 'Check 02',
		'hi_label' => 'आधिकारिक लोगो की स्पष्ट पहचान',
		'title'    => 'Official Logo Sleeve',
		'desc'     => 'Check the sleeve band around the coil for the VIPUL emblem and Raghushree Plast name.',
		'alt'      => 'VIPUL Pipes official logo sleeve wrapped around green PVC irrigation pipe coil',
	),
	array(
		'id'       => 'product-label',
		'slot'     => 'vipul_id_product_label',
		'step'     => 'Check 03',
		'hi_label' => 'उत्पाद लेबल और कंपनी का नाम',
		'title'    => 'Product Identification Label',
		'desc'     => 'Confirm the attached coil label showing VIPUL PIPES and Raghushree Plast, Kanpur.',
		'alt'      => 'VIPUL Pipes genuine product identification label attached to pipe coil',
	),
	array(
		'id'       => 'packaging',
		'slot'     => 'vipul_id_packaging',
		'step'     => 'Check 04',
		'hi_label' => 'मज़बूत पैकिंग और ब्रांड स्ट्रैप',
		'title'    => 'Coil Packaging & Brand Strap',
		'desc'     => 'Inspect the wrapped coil bundle and branded VIPUL PIPES strapping bands.',
		'alt'      => 'Bundled VIPUL Pipes coil packaging with branded strapping bands',
	),
);
?>
<section id="identification-guide" class="section surface--pearl" aria-labelledby="vipul-id-guide-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow'  => 'Product Identification Guide · पहचान मार्गदर्शिका',
				'title'    => 'What to Check Before You Buy',
				'title_id' => 'vipul-id-guide-title',
				'lead'     => 'Check pipe printing, logo sleeve, product label, and coil packaging.',
			)
		);
		?>

		<div class="vipul-id-guide" data-vipul-id-guide>
			<div class="vipul-id-guide__sticky">
				<div class="vipul-id-guide__tabs" role="navigation" aria-label="<?php esc_attr_e( 'Product identification checkpoints', 'raghushree' ); ?>">
					<?php foreach ( $guide_steps as $idx => $step ) : ?>
						<button
							type="button"
							class="vipul-id-tab<?php echo 0 === $idx ? ' is-active' : ''; ?>"
							data-vipul-scroll-target="vipul-check-<?php echo esc_attr( $step['id'] ); ?>"
							aria-current="<?php echo 0 === $idx ? 'step' : 'false'; ?>"
						>
							<span class="vipul-id-tab__step"><?php echo esc_html( $step['step'] ); ?></span>
							<strong class="vipul-id-tab__title"><?php echo esc_html( $step['title'] ); ?></strong>
							<span class="vipul-id-tab__hi"><?php echo esc_html( $step['hi_label'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="vipul-id-guide__stream">
				<?php foreach ( $guide_steps as $step ) : ?>
					<article
						class="vipul-id-panel"
						id="vipul-check-<?php echo esc_attr( $step['id'] ); ?>"
						data-vipul-check-card
					>
						<div class="vipul-id-panel__media-wrap">
							<div class="vipul-id-panel__media">
								<?php
								echo raghushree_render_image(
									$step['slot'],
									$page_id,
									array(
										'size' => 'full',
										'alt'  => $step['alt'],
									)
								); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								?>
							</div>
						</div>
						<div class="vipul-id-panel__body">
							<span class="eyebrow"><?php echo esc_html( $step['step'] ); ?></span>
							<h3><?php echo esc_html( $step['title'] ); ?></h3>
							<p class="vipul-id-panel__hi"><?php echo esc_html( $step['hi_label'] ); ?></p>
							<p class="text-muted"><?php echo esc_html( $step['desc'] ); ?></p>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
