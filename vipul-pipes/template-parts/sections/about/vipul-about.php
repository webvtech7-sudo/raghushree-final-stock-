<?php
/**
 * About VIPUL Pipes — brand overview built only from verified company facts.
 *
 * Renders: page banner → company overview (legal entity, address, parent business)
 * → what VIPUL Pipes makes (the four verified pipe categories) → how to buy.
 * No fabricated history, capacity, certifications or ratings.
 *
 * @package VIPUL_Pipes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$company     = raghushree_get_company_info();
$page_id     = get_queried_object_id();
$categories  = function_exists( 'raghushree_vipul_pipe_categories' ) ? raghushree_vipul_pipe_categories() : array();
$parent_url  = function_exists( 'raghushree_get_parent_site_url' ) ? raghushree_get_parent_site_url() : '';
$contact_url = raghushree_get_page_url( 'contact' );
$dealer_url  = raghushree_get_enquiry_url(
	array(
		'enquiry_type' => 'Dealer / Distribution Enquiry',
		'material'     => 'VIPUL Pipes (विपुल पाइप्स)',
	)
);

get_template_part(
	'template-parts/components/page-banner',
	null,
	array(
		'id'            => 'about-hero',
		'eyebrow'       => __( 'About VIPUL Pipes · विपुल पाइप्स के बारे में', 'raghushree' ),
		'title'         => __( 'Agricultural & Irrigation Pipes from Kanpur, Made by Raghushree Plast', 'raghushree' ),
		'description'   => sprintf(
			/* translators: %s: legal company name */
			__( 'VIPUL Pipes (विपुल पाइप्स) is the pipe brand of %s — PVC flexible & garden pipes, PVC suction pipes, lay flat pipes and industrial hoses for farmers, irrigation and industry across India.', 'raghushree' ),
			$company['legal_name']
		),
		'primary_cta'   => array(
			'label' => __( 'Explore the Pipe Range', 'raghushree' ),
			'url'   => raghushree_get_products_url(),
		),
		'secondary_cta' => array(
			'kicker' => __( 'Dealers & Distributors', 'raghushree' ),
			'label'  => __( 'Become a VIPUL Dealer', 'raghushree' ),
			'url'    => $dealer_url,
			'icon'   => 'globe',
		),
		'image_slot'    => 'vipul_hero',
		'post_id'       => $page_id,
		'caption_title' => __( 'VIPUL Pipes — Agricultural & Irrigation Pipes', 'raghushree' ),
		'caption_sub'   => __( 'Garden · Suction · Lay Flat · Industrial Hoses', 'raghushree' ),
	)
);
?>

<section class="section surface--white" id="about-overview" aria-labelledby="about-overview-title">
	<div class="container">
		<div class="split-layout split-layout--equal">
			<div class="split-layout__content">
				<div class="eyebrow"><?php esc_html_e( 'Company Overview', 'raghushree' ); ?></div>
				<h2 id="about-overview-title"><?php esc_html_e( 'A Kanpur manufacturer behind every VIPUL pipe', 'raghushree' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: 1: Legal company name, 2: Registered address */
						esc_html__( '%1$s, headquartered at %2$s, manufactures and supplies plastic products and raw materials. VIPUL Pipes is its consumer and farmer-facing pipe brand — the same company stands behind the product, the pricing and the after-sales support.', 'raghushree' ),
						esc_html( $company['legal_name'] ),
						esc_html( $company['full_address'] )
					);
					?>
				</p>
				<p><?php esc_html_e( 'Every product page shows the current price per pack, checks live availability and gives a delivery estimate for your PIN code before you pay — so farmers, agri-hardware shops and site contractors can buy with confidence.', 'raghushree' ); ?></p>

				<div class="about-triptych__facts">
					<div class="about-triptych__fact">
						<span class="about-triptych__fact-label"><?php esc_html_e( 'Legal Entity', 'raghushree' ); ?></span>
						<strong class="about-triptych__fact-val"><?php echo esc_html( $company['legal_name'] ); ?></strong>
					</div>
					<div class="about-triptych__fact">
						<span class="about-triptych__fact-label"><?php esc_html_e( 'Brand', 'raghushree' ); ?></span>
						<strong class="about-triptych__fact-val"><?php esc_html_e( 'VIPUL Pipes (विपुल पाइप्स)', 'raghushree' ); ?></strong>
					</div>
					<div class="about-triptych__fact">
						<span class="about-triptych__fact-label"><?php esc_html_e( 'Registered Office', 'raghushree' ); ?></span>
						<strong class="about-triptych__fact-val"><?php echo esc_html( $company['full_address'] ); ?></strong>
					</div>
				</div>

				<div class="about-triptych__actions">
					<a class="btn btn--primary" href="<?php echo esc_url( raghushree_get_products_url() ); ?>">
						<span><?php esc_html_e( 'Shop VIPUL Pipes', 'raghushree' ); ?></span>
						<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
					<a class="btn btn--secondary" href="<?php echo esc_url( $contact_url ); ?>">
						<span><?php esc_html_e( 'Contact the Team', 'raghushree' ); ?></span>
					</a>
					<?php if ( '' !== $parent_url ) : ?>
						<a class="btn btn--dark" href="<?php echo esc_url( $parent_url ); ?>">
							<span><?php esc_html_e( 'Raghushree Plast (Parent Company)', 'raghushree' ); ?></span>
						</a>
					<?php endif; ?>
				</div>
			</div>
			<div class="split-layout__media">
				<?php
				echo raghushree_render_image(
					'vipul_logo_mark',
					$page_id,
					array(
						'size' => 'raghushree-split',
						'alt'  => 'VIPUL Pipes official brand logo and bilingual lockup',
					)
				); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</div>
		</div>
	</div>
</section>

<?php if ( ! empty( $categories ) ) : ?>
<section class="section surface--pearl" id="about-range" aria-labelledby="about-range-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow'     => __( 'What We Make · हम क्या बनाते हैं', 'raghushree' ),
				'title'       => __( 'Four pipe families, one brand promise', 'raghushree' ),
				'description' => __( 'Sizes, coil lengths and prices are listed on each product page once confirmed by our team — nothing is published that has not been verified.', 'raghushree' ),
			)
		);
		?>
		<div class="grid-3">
			<?php foreach ( $categories as $slug => $cat ) : ?>
				<?php
				get_template_part(
					'template-parts/components/feature-card',
					null,
					array(
						'icon'        => 'layers',
						'meta'        => isset( $cat['hindi_label'] ) ? $cat['hindi_label'] : '',
						'title'       => $cat['title'],
						'description' => isset( $cat['summary'] ) ? $cat['summary'] : '',
						'link_url'    => raghushree_get_products_url( array( 'polymer_cat' => $slug ) ),
						'link_label'  => __( 'View products', 'raghushree' ),
					)
				);
				?>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="section surface--white" id="about-how-to-buy" aria-labelledby="about-buy-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow'     => __( 'How to Buy · कैसे खरीदें', 'raghushree' ),
				'title'       => __( 'Online, through a dealer, or directly from Kanpur', 'raghushree' ),
			)
		);
		?>
		<div class="grid-3">
			<?php
			$ways = array(
				array(
					'icon'  => 'box',
					'title' => __( 'Buy online', 'raghushree' ),
					'desc'  => __( 'Pick a pack on the product page, enter your delivery PIN, see the total with GST and shipping, and pay securely by UPI, card or net banking.', 'raghushree' ),
				),
				array(
					'icon'  => 'map-pin',
					'title' => __( 'Find a dealer', 'raghushree' ),
					'desc'  => __( 'Send your district or city on WhatsApp or through the enquiry form and we will connect you with the nearest VIPUL Pipes stockist.', 'raghushree' ),
				),
				array(
					'icon'  => 'truck',
					'title' => __( 'Bulk & dealership', 'raghushree' ),
					'desc'  => __( 'Agri-hardware shops, irrigation suppliers and contractors can order full loads and discuss dealership terms directly with our Kanpur team.', 'raghushree' ),
				),
			);
			foreach ( $ways as $way ) {
				get_template_part(
					'template-parts/components/feature-card',
					null,
					array(
						'icon'        => $way['icon'],
						'title'       => $way['title'],
						'description' => $way['desc'],
					)
				);
			}
			?>
		</div>
	</div>
</section>
