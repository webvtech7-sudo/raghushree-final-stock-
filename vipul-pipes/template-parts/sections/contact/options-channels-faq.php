<?php
/**
 * Contact Page Sections 4–9: Material Enquiry Options, Supported Enquiry Types,
 * Direct Phone/WhatsApp Channels, Location & Coverage, FAQs & Final CTA.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$company       = raghushree_get_company_info();
$whatsapp_url  = raghushree_get_whatsapp_url();
$catalog_items = raghushree_get_catalog_items( 7 );

$supported_types = array(
	array(
		'icon'  => 'file-text',
		'title' => __( 'Commercial Quotations', 'raghushree' ),
		'desc'  => __( 'Prompt pipe prices by size, coil length and quantity — for farmers, dealers and bulk buyers.', 'raghushree' ),
	),
	array(
		'icon'  => 'layers',
		'title' => __( 'Size & Stock Availability', 'raghushree' ),
		'desc'  => __( 'Confirm current availability of garden, suction, lay flat pipes and hoses in the size and length you need.', 'raghushree' ),
	),
	array(
		'icon'  => 'box',
		'title' => __( 'Product Information', 'raghushree' ),
		'desc'  => __( 'Ask for sizes, pressure class, coil lengths and how to identify genuine VIPUL Pipes.', 'raghushree' ),
	),
	array(
		'icon'  => 'settings',
		'title' => __( 'Which Pipe for Which Job', 'raghushree' ),
		'desc'  => __( 'Guidance on choosing between garden, suction, lay flat and industrial hose for your pump, field or site.', 'raghushree' ),
	),
	array(
		'icon'  => 'truck',
		'title' => __( 'Bulk & Repeat Order Planning', 'raghushree' ),
		'desc'  => __( 'Coordinate dealer stock, seasonal irrigation demand and full-load dispatches from Kanpur.', 'raghushree' ),
	),
	array(
		'icon'  => 'globe',
		'title' => __( 'Dealer & Distribution Enquiries', 'raghushree' ),
		'desc'  => __( 'Agri-hardware shops, irrigation suppliers and regional distributors — connect about stocking VIPUL Pipes.', 'raghushree' ),
	),
);

$contact_faqs = array(
	array(
		'question' => __( 'What information should I include when asking for a pipe price?', 'raghushree' ),
		'answer'   => __( 'Please mention the pipe type (garden, suction, lay flat or industrial hose), size and coil length, how you will use it, the quantity you need, and your delivery district or PIN code.', 'raghushree' ),
	),
	array(
		'question' => __( 'Can I enquire about several pipe types in one submission?', 'raghushree' ),
		'answer'   => __( 'Yes. Select "Multiple Pipes / Custom Requirement" in the Pipe / Product field and list each pipe type, size and quantity in your message.', 'raghushree' ),
	),
	array(
		'question' => __( 'Can I ask on WhatsApp?', 'raghushree' ),
		'answer'   => __( 'Yes. Farmers, dealers and buyers can start a WhatsApp conversation with our team for quick price, size and availability questions, alongside formal email quotations.', 'raghushree' ),
	),
	array(
		'question' => __( 'Where is VIPUL Pipes made?', 'raghushree' ),
		'answer'   => sprintf(
			/* translators: 1: Legal company name, 2: Verified address */
			__( 'VIPUL Pipes is a brand of %1$s, located at %2$s, serving farmers, dealers and industrial customers across India.', 'raghushree' ),
			$company['legal_name'],
			$company['full_address']
		),
	),
);
?>
<!-- Section 4: Product and Material Enquiry Options -->
<section class="section surface--white" id="material-enquiry-options">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow'     => __( 'Material Enquiry Options', 'raghushree' ),
				'title'       => __( 'Enquire Directly by Pipe Product', 'raghushree' ),
				'description' => __( 'Open a product page to check price and delivery, or pre-select a pipe to start a targeted enquiry.', 'raghushree' ),
			)
		);
		?>
		<div class="grid-4">
			<?php foreach ( $catalog_items as $c_item ) : ?>
				<?php
				get_template_part(
					'template-parts/components/feature-card',
					null,
					array(
						'meta'        => $c_item['polymer_code'],
						'title'       => $c_item['title'],
						'description' => $c_item['short_desc'],
						'link_label'  => __( 'View Pipe Details', 'raghushree' ),
						'link_url'    => $c_item['permalink'],
					)
				);
				?>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<!-- Section 5: Types of Enquiries Supported -->
<section class="section surface--pearl" id="supported-enquiries">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow'     => __( 'Supported Business Enquiries', 'raghushree' ),
				'title'       => __( 'Dedicated Support Across Every Stage of Procurement', 'raghushree' ),
			)
		);
		?>
		<div class="grid-3">
			<?php foreach ( $supported_types as $stype ) : ?>
				<?php
				get_template_part(
					'template-parts/components/feature-card',
					null,
					array(
						'icon'        => $stype['icon'],
						'title'       => $stype['title'],
						'description' => $stype['desc'],
					)
				);
				?>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<!-- Section 6: Phone and WhatsApp Contact Options -->
<section class="section surface--white" id="phone-whatsapp-options">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow' => __( 'Direct Channels', 'raghushree' ),
				'title'   => __( 'Telephone & WhatsApp Sales Coordination', 'raghushree' ),
			)
		);
		?>
		<div class="direct-channels">
			<?php if ( ! empty( $company['phone'] ) && ! empty( $company['phone_href'] ) ) : ?>
				<div class="channel-panel">
					<div>
						<div class="eyebrow"><?php esc_html_e( 'Telephone Desk', 'raghushree' ); ?></div>
						<h3><?php esc_html_e( 'Speak with Our Commercial Team', 'raghushree' ); ?></h3>
						<p><?php esc_html_e( 'Discuss urgent pipe requirements, bulk dispatches or sizes directly by phone.', 'raghushree' ); ?></p>
					</div>
					<div>
						<a class="btn btn--dark" href="<?php echo esc_url( $company['phone_href'] ); ?>">
							<?php echo raghushree_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php echo esc_html( $company['phone'] ); ?></span>
						</a>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $whatsapp_url ) ) : ?>
				<div class="channel-panel">
					<div>
						<div class="eyebrow"><?php esc_html_e( 'Instant Messaging', 'raghushree' ); ?></div>
						<h3><?php esc_html_e( 'Start a WhatsApp Conversation', 'raghushree' ); ?></h3>
						<p><?php esc_html_e( 'Share the pipe type, size, quantity and your district on WhatsApp for fast coordination.', 'raghushree' ); ?></p>
					</div>
					<div>
						<a class="btn btn--primary" href="<?php echo esc_url( $whatsapp_url ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo raghushree_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php esc_html_e( 'Message on WhatsApp', 'raghushree' ); ?></span>
						</a>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>

<!-- Section 7: Verified Location and Coverage Information -->
<section class="section surface--tint" id="location-and-coverage">
	<div class="container">
		<div class="market-regions">
			<div class="market-card">
				<div class="eyebrow"><?php esc_html_e( 'Verified Office Location', 'raghushree' ); ?></div>
				<h3><?php echo esc_html( $company['legal_name'] ); ?></h3>
				<p><?php echo esc_html( $company['full_address'] ); ?></p>
				<?php if ( ! empty( $company['email'] ) ) : ?>
					<p style="margin-top: var(--space-3);">
						<strong><?php esc_html_e( 'Email:', 'raghushree' ); ?></strong>
						<a href="mailto:<?php echo esc_attr( $company['email'] ); ?>"><?php echo esc_html( $company['email'] ); ?></a>
					</p>
				<?php endif; ?>
			</div>

			<div class="market-card">
				<div class="eyebrow"><?php esc_html_e( 'Supply Coverage', 'raghushree' ); ?></div>
				<h3><?php esc_html_e( 'Pan-India Delivery & Dealer Network', 'raghushree' ); ?></h3>
				<p><?php esc_html_e( 'Online orders are delivered across India by courier; dealers and bulk buyers are supplied from Kanpur on verified commercial terms.', 'raghushree' ); ?></p>
			</div>
		</div>
	</div>
</section>

<!-- Section 8: Contact FAQs -->
<section class="section surface--white" id="contact-faqs">
	<div class="container--narrow">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow' => __( 'Enquiry FAQs', 'raghushree' ),
				'title'   => __( 'Frequently Asked Procurement Questions', 'raghushree' ),
				'align'   => 'center',
			)
		);

		get_template_part(
			'template-parts/components/faq',
			null,
			array(
				'faqs'      => $contact_faqs,
				'id_prefix' => 'contact-faq',
			)
		);
		?>
	</div>
</section>

<!-- Section 9: Final CTA -->
<section class="section surface--pearl" id="contact-final-cta">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/cta-banner',
			null,
			array(
				'eyebrow'     => __( 'Explore the Pipe Range', 'raghushree' ),
				'title'       => __( 'See Prices & Delivery on the Product Pages', 'raghushree' ),
				'description' => __( 'Browse PVC garden, suction, lay flat pipes and industrial hoses — check your delivery PIN and buy online.', 'raghushree' ),
			)
		);
		?>
	</div>
</section>
