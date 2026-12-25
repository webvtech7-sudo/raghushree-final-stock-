<?php
/**
 * VIPUL Pipes — Section B: Brand Recognition ("पहचानिए असली विपुल पाइप्स").
 *
 * Sticky left brand identity card paired with concise bilingual recognition steps.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_id = get_queried_object_id();

$recognition_points = array(
	array(
		'num'   => '01',
		'hi'    => 'पाइप पर VIPUL का नाम और लोगो पहचानें।',
		'title' => 'Official VIPUL Brand Name & Logo',
		'desc'  => 'Check for clear VIPUL branding and logo before purchasing.',
	),
	array(
		'num'   => '02',
		'hi'    => 'पाइप की सतह पर साफ़ और एक समान प्रिंटिंग देखें।',
		'title' => 'Printed Marking Along the Pipe',
		'desc'  => 'Genuine pipes carry crisp, legible printing along the pipe wall.',
	),
	array(
		'num'   => '03',
		'hi'    => 'उत्पाद लेबल और निर्माता का विवरण जाँचें।',
		'title' => 'Product Label & Supplier Details',
		'desc'  => 'Confirm the VIPUL coil tag and Raghushree Plast details.',
	),
	array(
		'num'   => '04',
		'hi'    => 'सही पैकिंग और अधिकृत डीलर से ही खरीदें।',
		'title' => 'Intact Coil Packaging',
		'desc'  => 'Buy neatly strapped coils with intact VIPUL branding.',
	),
);
?>
<section id="brand-recognition" class="section surface--white" aria-labelledby="vipul-recognition-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow'  => 'Brand Recognition · असली पहचान',
				'title'    => 'पहचानिए असली विपुल पाइप्स',
				'title_id' => 'vipul-recognition-title',
				'lead'     => 'Look for VIPUL branding, clear pipe printing, and supplier labels to confirm genuine pipes.',
			)
		);
		?>

		<div class="vipul-recognition-feature">
			<div class="vipul-recognition-feature__visual">
				<div class="vipul-recognition-feature__media">
					<?php
					echo raghushree_render_image(
						'vipul_logo_mark',
						$page_id,
						array(
							'size' => 'full',
							'alt'  => 'VIPUL Pipes official brand logo and bilingual lockup',
						)
					); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				</div>
				<div class="vipul-recognition-feature__caption">
					<strong>VIPUL PIPES · विपुल पाइप्स</strong>
					<span><?php esc_html_e( 'Raghushree Plast Products Pvt. Ltd.', 'raghushree' ); ?></span>
				</div>
			</div>

			<div class="vipul-recognition-feature__content">
				<span class="eyebrow">पाइप पर VIPUL का नाम और लोगो पहचानें।</span>
				<h3><?php esc_html_e( 'How to Recognize VIPUL Pipes', 'raghushree' ); ?></h3>

				<ol class="vipul-checklist">
					<?php foreach ( $recognition_points as $pt ) : ?>
						<li class="vipul-checklist__item">
							<span class="vipul-checklist__num" aria-hidden="true"><?php echo esc_html( $pt['num'] ); ?></span>
							<div class="vipul-checklist__body">
								<p class="vipul-checklist__hi"><?php echo esc_html( $pt['hi'] ); ?></p>
								<h4><?php echo esc_html( $pt['title'] ); ?></h4>
								<!--<p><?php echo esc_html( $pt['desc'] ); ?></p>-->
							</div>
						</li>
					<?php endforeach; ?>
				</ol>

				<div class="vipul-recognition-feature__cta">
					<a class="btn btn--secondary btn--sm" href="#identification-guide">
						<span><?php esc_html_e( 'See Identification Guide', 'raghushree' ); ?></span>
						<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				</div>
			</div>
		</div>
	</div>
</section>
