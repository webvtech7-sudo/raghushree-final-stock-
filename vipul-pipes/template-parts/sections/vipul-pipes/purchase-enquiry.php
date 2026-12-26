<?php
/**
 * VIPUL Pipes — Section H: Purchase and Enquiry.
 *
 * Clear action hub offering View Products, Enquire on WhatsApp, Find a Dealer,
 * Request Product Information, and Buy Online wherever supported.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$online_products = raghushree_get_vipul_online_products();
$has_online_buy  = ! empty( $online_products );
$online_buy_url  = $has_online_buy
	? ( count( $online_products ) === 1 ? $online_products[0]['permalink'] : raghushree_get_products_url( array( 'polymer_cat' => 'pvc-tubing' ) ) )
	: raghushree_get_products_url( array( 'polymer_cat' => 'pvc-tubing' ) );

$wa_url     = raghushree_get_whatsapp_url( 'Hello Raghushree Team, I want to enquire about purchasing VIPUL Pipes (विपुल पाइप्स).' );
$dealer_url = raghushree_get_enquiry_url(
	array(
		'enquiry_type' => 'Find a VIPUL Pipes Dealer',
		'material'     => 'VIPUL Pipes (विपुल पाइप्स)',
	)
);
$info_url   = raghushree_get_enquiry_url(
	array(
		'enquiry_type' => 'Request Product Information',
		'material'     => 'Vipul PVC Flexible & Garden Pipes',
	)
);
?>
<section id="vipul-purchase" class="section surface--ink vipul-purchase" aria-labelledby="vipul-purchase-title">
	<div class="container">
		<div class="vipul-purchase__head">
			<span class="eyebrow">Purchase & Enquiry · खरीदारी और संपर्क</span>
			<h2 id="vipul-purchase-title">खेत के लिए सही पाइप चुनें — सीधे संपर्क करें</h2>
			<p class="vipul-purchase__lead">
				<?php esc_html_e( 'Choose how you prefer to explore, verify availability, connect with a nearby dealer, or place an enquiry for VIPUL Pipes.', 'raghushree' ); ?>
			</p>
		</div>

		<div class="vipul-action-grid">
			<a class="vipul-action-tile" href="#vipul-products">
				<span class="vipul-action-tile__hi">उत्पाद देखें</span>
				<strong class="vipul-action-tile__title"><?php esc_html_e( 'View Products', 'raghushree' ); ?></strong>
				<span class="vipul-action-tile__desc"><?php esc_html_e( 'Browse verified VIPUL garden, suction, and lay-flat pipe ranges.', 'raghushree' ); ?></span>
				<span class="vipul-action-tile__cta">
					<span><?php esc_html_e( 'Explore Range', 'raghushree' ); ?></span>
					<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
			</a>

			<a class="vipul-action-tile vipul-action-tile--whatsapp" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer">
				<span class="vipul-action-tile__hi">व्हाट्सएप पर पूछें</span>
				<strong class="vipul-action-tile__title"><?php esc_html_e( 'Enquire on WhatsApp', 'raghushree' ); ?></strong>
				<span class="vipul-action-tile__desc"><?php esc_html_e( 'Fastest way to check sizes, photos, and dealer supply in Hindi or English.', 'raghushree' ); ?></span>
				<span class="vipul-action-tile__cta">
					<?php echo raghushree_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Chat on WhatsApp', 'raghushree' ); ?></span>
				</span>
			</a>

			<a class="vipul-action-tile" href="<?php echo esc_url( $dealer_url ); ?>">
				<span class="vipul-action-tile__hi">डीलर खोजें</span>
				<strong class="vipul-action-tile__title"><?php esc_html_e( 'Find a Dealer', 'raghushree' ); ?></strong>
				<span class="vipul-action-tile__desc"><?php esc_html_e( 'Locate authorized local dealers or enquire about dealership opportunities.', 'raghushree' ); ?></span>
				<span class="vipul-action-tile__cta">
					<span><?php esc_html_e( 'Dealer Enquiry', 'raghushree' ); ?></span>
					<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
			</a>

			<a class="vipul-action-tile" href="<?php echo esc_url( $info_url ); ?>">
				<span class="vipul-action-tile__hi">जानकारी मँगवाएं</span>
				<strong class="vipul-action-tile__title"><?php esc_html_e( 'Request Product Information', 'raghushree' ); ?></strong>
				<span class="vipul-action-tile__desc"><?php esc_html_e( 'Get verified specifications, pack sizes, and quotation details by email or phone.', 'raghushree' ); ?></span>
				<span class="vipul-action-tile__cta">
					<span><?php esc_html_e( 'Send Request', 'raghushree' ); ?></span>
					<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
			</a>

			<a class="vipul-action-tile<?php echo $has_online_buy ? ' vipul-action-tile--accent' : ''; ?>" href="<?php echo esc_url( $online_buy_url ); ?>">
				<span class="vipul-action-tile__hi"><?php echo $has_online_buy ? 'ऑनलाइन खरीदें' : 'ऑनलाइन कैटलॉग'; ?></span>
				<strong class="vipul-action-tile__title"><?php esc_html_e( 'Buy Online', 'raghushree' ); ?></strong>
				<span class="vipul-action-tile__desc">
					<?php
					if ( $has_online_buy ) {
						esc_html_e( 'Online ordering is enabled for priced VIPUL & pipe products directly in our catalogue.', 'raghushree' );
					} else {
						esc_html_e( 'Open individual pipe listings to check online purchase availability or submit a direct quote request.', 'raghushree' );
					}
					?>
				</span>
				<span class="vipul-action-tile__cta">
					<span><?php echo $has_online_buy ? esc_html__( 'Order Online Now', 'raghushree' ) : esc_html__( 'Open Pipe Catalogue', 'raghushree' ); ?></span>
					<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
			</a>
		</div>
	</div>
</section>
