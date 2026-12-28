<?php
/**
 * VIPUL Pipes — Section G: Farmer Trust & Brand Confidence.
 *
 * Strictly truthful: renders genuine farmer testimonials and official product demo
 * videos ONLY when configured by the site owner in Customizer; otherwise shows clean,
 * transparent placeholders inviting feedback/requests — never invents quotes or claims.
 * Includes verified Kanpur dealer/support info and bilingual FAQs.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$company       = raghushree_get_company_info();
$trust_content = raghushree_get_vipul_trust_content();
$testimonials  = $trust_content['testimonials'];
$videos        = $trust_content['videos'];

$dealer_enquiry_url = raghushree_get_enquiry_url(
	array(
		'enquiry_type' => 'Dealer / Distribution Enquiry',
		'material'     => 'VIPUL Pipes (विपुल पाइप्स)',
	)
);
$feedback_wa_url    = raghushree_get_whatsapp_url( 'Hello VIPUL Pipes Team, I would like to share my experience with VIPUL Pipes or request a product demonstration.' );

$vipul_faqs = array(
	array(
		'q' => 'असली विपुल पाइप्स की पहचान कैसे करें? (How can I identify genuine VIPUL Pipes?)',
		'a' => 'पाइप पर साफ़ VIPUL का नाम, लोगो और उत्पाद लेबल ज़रूर देखें। Check for clear VIPUL printing along the pipe surface, the official brand mark, and supplier details for Raghushree Plast Products Pvt. Ltd. before buying. If you are unsure about a local shop, contact us on WhatsApp for verification.',
	),
	array(
		'q' => 'खेती और सिंचाई के लिए कौन सा पाइप चुनें? (Which pipe should I choose for farming and irrigation?)',
		'a' => 'बागवानी और हल्की सिंचाई के लिए PVC Flexible & Garden Pipes, मोटर या पंप से पानी खींचने के लिए PVC Suction Pipes, और खेत से खेत लंबी सिंचाई के लिए Lay Flat Pipes उपयुक्त हैं। Use the interactive guide above or message your pump size and field need on WhatsApp for personal guidance.',
	),
	array(
		'q' => 'क्या विपुल पाइप्स मेरे नज़दीकी डीलर के पास मिल जाएंगे? (How can I find a VIPUL Pipes dealer near me?)',
		'a' => 'अपने जिले या शहर का नाम हमारे व्हाट्सएप (+91-830-3715-071) या पूछताछ फॉर्म पर भेजें। Our Kanpur distribution desk will connect you with nearby dealers or arrange direct supply options depending on your location and requirement.',
	),
	array(
		'q' => 'पाइप के साइज़, लंबाई और रेट की जानकारी कैसे मिलेगी? (How can I check available sizes, lengths, and pricing?)',
		'a' => 'Because agricultural pipe pricing and pack availability vary by pipe category, coil size, and delivery location, products without listed online pricing show "Price on request." Click Enquire on WhatsApp or Request Product Information for verified current details.',
	),
	array(
		'q' => 'डीलरशिप या थोक खरीदारी के लिए कैसे संपर्क करें? (How can agricultural hardware stores become a dealer?)',
		'a' => 'Agri-hardware shops, irrigation suppliers, and regional distributors can reach Raghushree Plast Products Pvt. Ltd. directly at +91-830-3715-071, marketing@raghushree.com, or through the Find a Dealer / Enquiry form on this page.',
	),
);
?>
<section id="farmer-trust" class="section surface--pearl vipul-trust" aria-labelledby="vipul-trust-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow'  => 'Farmer Trust & Support · भरोसा और सहायता',
				'title'    => 'Backed by Raghushree Plast, Built for Farmer Confidence',
				'title_id' => 'vipul-trust-title',
				'lead'     => 'Transparent product guidance, direct manufacturer support from Kanpur, and clear answers to everyday questions from farmers and agricultural dealers.',
			)
		);
		?>

		<!-- 1. Why farmers can rely on VIPUL Pipes (factual, verifiable points only) -->
		<ul class="vipul-trust-pillars reveal" aria-label="<?php esc_attr_e( 'Why buy VIPUL Pipes', 'raghushree' ); ?>">
			<li class="vipul-pillar">
				<span class="vipul-pillar__icon"><?php echo raghushree_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span class="vipul-pillar__hi">सीधे निर्माता से</span>
				<strong class="vipul-pillar__title"><?php esc_html_e( 'Manufacturer-direct brand', 'raghushree' ); ?></strong>
				<p><?php echo esc_html( sprintf( __( 'VIPUL Pipes is made and supplied by %s, Kanpur.', 'raghushree' ), $company['legal_name'] ) ); ?></p>
			</li>
			<li class="vipul-pillar">
				<span class="vipul-pillar__icon"><?php echo raghushree_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span class="vipul-pillar__hi">असली की पहचान आसान</span>
				<strong class="vipul-pillar__title"><?php esc_html_e( 'Easy to verify', 'raghushree' ); ?></strong>
				<p><?php esc_html_e( 'Look for the VIPUL name printed along the pipe and on the label. Unsure? Send a photo on WhatsApp and we will confirm.', 'raghushree' ); ?></p>
			</li>
			<li class="vipul-pillar">
				<span class="vipul-pillar__icon"><?php echo raghushree_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span class="vipul-pillar__hi">हिंदी और अंग्रेज़ी में सहायता</span>
				<strong class="vipul-pillar__title"><?php esc_html_e( 'Helpline in Hindi & English', 'raghushree' ); ?></strong>
				<p><?php echo esc_html( sprintf( __( 'Call or WhatsApp %s for pipe sizes, pump matching and delivery questions.', 'raghushree' ), $company['phone'] ) ); ?></p>
			</li>
			<li class="vipul-pillar">
				<span class="vipul-pillar__icon"><?php echo raghushree_icon( 'truck' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span class="vipul-pillar__hi">डीलर और थोक आपूर्ति</span>
				<strong class="vipul-pillar__title"><?php esc_html_e( 'Dealer & bulk supply', 'raghushree' ); ?></strong>
				<p><?php esc_html_e( 'Nearby dealer referrals and direct bulk dispatch for farms, nurseries and agri-hardware stores.', 'raghushree' ); ?></p>
			</li>
		</ul>

		<!-- 2. Verified farmer voices & product demonstrations -->
		<div class="vipul-trust-grid reveal">
			<article class="vipul-trust-panel">
				<header class="vipul-trust-panel__head">
					<span class="eyebrow">किसान अनुभव · Verified Farmer Voices</span>
					<h3><?php esc_html_e( 'Genuine Feedback Only', 'raghushree' ); ?></h3>
				</header>

				<?php if ( ! empty( $testimonials ) ) : ?>
					<div class="vipul-quotes">
						<?php foreach ( $testimonials as $quote ) : ?>
							<blockquote class="vipul-quote-card">
								<p class="vipul-quote-card__text"><?php echo esc_html( $quote['quote'] ); ?></p>
								<footer class="vipul-quote-card__meta">
									<strong><?php echo esc_html( $quote['name'] ); ?></strong>
									<?php if ( '' !== $quote['location'] ) : ?>
										<span><?php echo esc_html( $quote['location'] ); ?></span>
									<?php endif; ?>
								</footer>
							</blockquote>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<div class="vipul-honest-box">
						<span class="vipul-honest-box__icon" aria-hidden="true"><?php echo raghushree_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<p class="vipul-honest-box__hi">हम केवल असली और सत्यापित किसानों के अनुभव ही साझा करते हैं।</p>
						<p class="vipul-honest-box__text">
							<?php esc_html_e( 'We publish only genuine, verified reviews from farmers and dealers using VIPUL Pipes — never fabricated quotes. Already using VIPUL Pipes on your farm? Share a photo or a few words with our team.', 'raghushree' ); ?>
						</p>
						<a class="btn btn--whatsapp btn--sm" href="<?php echo esc_url( $feedback_wa_url ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo raghushree_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php esc_html_e( 'Share Your Farm Experience', 'raghushree' ); ?></span>
						</a>
					</div>
				<?php endif; ?>
			</article>

			<article class="vipul-trust-panel">
				<header class="vipul-trust-panel__head">
					<span class="eyebrow">उत्पाद प्रदर्शन · Product Demonstrations</span>
					<h3><?php esc_html_e( 'Field & Identification Videos', 'raghushree' ); ?></h3>
				</header>

				<?php if ( ! empty( $videos ) ) : ?>
					<div class="vipul-video-list">
						<?php foreach ( $videos as $vid ) : ?>
							<div class="vipul-video-card">
								<div class="vipul-video-card__frame">
									<?php
									$embed = wp_oembed_get( $vid['url'] );
									if ( $embed ) {
										echo $embed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									} else {
										?>
										<video controls preload="metadata" playsinline>
											<source src="<?php echo esc_url( $vid['url'] ); ?>">
										</video>
										<?php
									}
									?>
								</div>
								<div class="vipul-video-card__body">
									<h4><?php echo esc_html( $vid['title'] ); ?></h4>
									<?php if ( '' !== $vid['note'] ) : ?>
										<p><?php echo esc_html( $vid['note'] ); ?></p>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<div class="vipul-video-placeholder">
						<div class="vipul-video-placeholder__media">
							<?php
							raghushree_render_image(
								'vipul_app_irrigation',
								array(
									'size'  => 'raghushree-card',
									'sizes' => '(min-width: 900px) 50vw, 100vw',
									'alt'   => 'Irrigation field — VIPUL Pipes demonstration video slot',
								)
							);
							?>
							<div class="vipul-video-placeholder__overlay">
								<span class="vipul-video-placeholder__play" aria-hidden="true"></span>
								<span class="vipul-video-placeholder__badge"><?php esc_html_e( 'Demonstration videos coming soon', 'raghushree' ); ?></span>
								<p>जल्द ही: पाइप की पहचान और खेत में उपयोग के वीडियो।</p>
							</div>
						</div>
						<div class="vipul-video-placeholder__foot">
							<p><?php esc_html_e( 'Want to see a live pipe coil photo or brand-marking clip right now?', 'raghushree' ); ?></p>
							<a class="btn btn--outline btn--sm" href="<?php echo esc_url( $feedback_wa_url ); ?>" target="_blank" rel="noopener noreferrer">
								<?php echo raghushree_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'Request a Clip on WhatsApp', 'raghushree' ); ?></span>
							</a>
						</div>
						<?php if ( function_exists( 'current_user_can' ) && current_user_can( 'edit_theme_options' ) ) : ?>
							<p class="vipul-admin-hint"><?php esc_html_e( 'Admin only: add official demonstration videos under Appearance → Customize → VIPUL Pipes Testimonials & Videos.', 'raghushree' ); ?></p>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</article>
		</div>

		<!-- 3. Dealer information & direct manufacturer support -->
		<div id="vipul-dealer" class="vipul-dealer-card reveal">
			<div class="vipul-dealer-card__info">
				<span class="eyebrow">Dealer & Farmer Helpdesk · डीलर और ग्राहक सहायता</span>
				<h3><?php echo esc_html( $company['legal_name'] ); ?></h3>
				<p class="vipul-dealer-card__hi">नज़दीकी डीलर की जानकारी, थोक ऑर्डर या असली उत्पाद की पुष्टि के लिए सीधे संपर्क करें।</p>
				<p class="text-muted">
					<?php esc_html_e( 'Reach our Kanpur head office and distribution team directly for nearby dealer details, bulk agricultural supplies, or authorized dealership enquiries.', 'raghushree' ); ?>
				</p>

				<dl class="vipul-dealer-details">
					<div>
						<dt><?php echo raghushree_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Head Office & Dispatch Desk', 'raghushree' ); ?></span></dt>
						<dd><?php echo esc_html( $company['full_address'] ); ?></dd>
					</div>
					<div>
						<dt><?php echo raghushree_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Farmer & Dealer Helpline / WhatsApp', 'raghushree' ); ?></span></dt>
						<dd><a href="<?php echo esc_url( $company['phone_href'] ); ?>"><?php echo esc_html( $company['phone'] ); ?></a></dd>
					</div>
					<div>
						<dt><?php echo raghushree_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Official Email', 'raghushree' ); ?></span></dt>
						<dd><a href="mailto:<?php echo esc_attr( $company['email'] ); ?>"><?php echo esc_html( $company['email'] ); ?></a></dd>
					</div>
				</dl>
			</div>

			<div class="vipul-dealer-card__actions">
				<h4><?php esc_html_e( 'Looking for a Dealer or Interested in Stocking VIPUL Pipes?', 'raghushree' ); ?></h4>
				<p>
					<?php esc_html_e( 'Share your district, block, or hardware store details and our team will respond with local availability and trade information.', 'raghushree' ); ?>
				</p>
				<div class="vipul-dealer-card__btns">
					<a class="btn btn--primary" href="<?php echo esc_url( $dealer_enquiry_url ); ?>">
						<span><?php esc_html_e( 'Find a Dealer / Become a Dealer', 'raghushree' ); ?></span>
						<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
					<a class="btn btn--whatsapp" href="<?php echo esc_url( raghushree_get_whatsapp_url( 'Hello VIPUL Pipes Team, please help me find a nearby VIPUL Pipes dealer in my area.' ) ); ?>" target="_blank" rel="noopener noreferrer">
						<?php echo raghushree_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'WhatsApp Support', 'raghushree' ); ?></span>
					</a>
				</div>
			</div>
		</div>

		<!-- 4. Farmer support FAQs (official FAQ component + JSON-LD auto-registration) -->
		<div class="vipul-faq-wrap reveal">
			<div class="vipul-faq-wrap__head">
				<span class="eyebrow">Frequently Asked Questions · सामान्य सवाल</span>
				<h3><?php esc_html_e( 'Helpful Answers for Farmers & Buyers', 'raghushree' ); ?></h3>
				<p class="text-muted"><?php esc_html_e( 'Still have a question? Message us on WhatsApp — replies in Hindi or English.', 'raghushree' ); ?></p>
			</div>
			<div class="vipul-faq-wrap__list">
				<?php
				get_template_part(
					'template-parts/components/faq',
					null,
					array(
						'id'    => 'vipul-farmer-faq',
						'items' => $vipul_faqs,
					)
				);
				?>
			</div>
		</div>
	</div>
</section>
