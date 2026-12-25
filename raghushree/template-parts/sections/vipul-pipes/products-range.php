<?php
/**
 * VIPUL Pipes — Section D: Explore Our Products.
 *
 * Clean, uncluttered D2C/B2C product cards preserving only the standardized
 * 1:1 product image, category + Hindi title, product name, and action buttons.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$products   = raghushree_get_vipul_products();
$categories = raghushree_vipul_pipe_categories();
$page_id    = get_queried_object_id();

$cat_counts = array();
foreach ( $products as $item ) {
	$slug = $item['category_slug'];
	$cat_counts[ $slug ] = isset( $cat_counts[ $slug ] ) ? $cat_counts[ $slug ] + 1 : 1;
}
?>
<section id="vipul-products" class="section surface--white" aria-labelledby="vipul-products-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-heading',
			null,
			array(
				'eyebrow'  => 'Product Range · विपुल एवं कृषि पाइप्स',
				'title'    => 'Explore Our Pipe Solutions',
				'title_id' => 'vipul-products-title',
				'lead'     => 'Browse VIPUL and agricultural pipe ranges by category.',
			)
		);
		?>

		<div class="vipul-filter-bar" role="toolbar" aria-label="<?php esc_attr_e( 'Filter pipe products by category', 'raghushree' ); ?>" data-vipul-filter-bar>
			<button type="button" class="vipul-filter-pill is-active" data-vipul-filter="all" aria-pressed="true">
				<span><?php esc_html_e( 'All Pipes', 'raghushree' ); ?></span>
				<span class="vipul-filter-pill__count"><?php echo esc_html( (string) count( $products ) ); ?></span>
			</button>
			<?php foreach ( $categories as $slug => $meta ) : ?>
				<?php if ( ! empty( $cat_counts[ $slug ] ) ) : ?>
					<button type="button" class="vipul-filter-pill" data-vipul-filter="<?php echo esc_attr( $slug ); ?>" aria-pressed="false">
						<span><?php echo esc_html( $meta['title'] ); ?></span>
						<span class="vipul-filter-pill__count"><?php echo esc_html( (string) $cat_counts[ $slug ] ); ?></span>
					</button>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>

		<div class="vipul-product-grid" data-vipul-product-grid>
			<?php foreach ( $products as $item ) : ?>
				<?php
				$item_id   = (int) $item['id'];
				$has_price = ! empty( $item['price']['has_price'] );
				$wa_link   = raghushree_get_whatsapp_url(
					sprintf(
						'Hello Raghushree Team, I want product details, available sizes, and price for %s.',
						$item['title']
					)
				);
				?>
				<article
					class="vipul-product-card<?php echo $item['is_vipul_brand'] ? ' vipul-product-card--flagship' : ''; ?>"
					data-vipul-product-card
					data-category="<?php echo esc_attr( $item['category_slug'] ); ?>"
				>
					<a class="vipul-product-card__media" href="<?php echo esc_url( $item['permalink'] ); ?>">
						<?php if ( $item['is_vipul_brand'] ) : ?>
							<span class="vipul-product-card__brand-badge">VIPUL · विपुल</span>
						<?php endif; ?>
						<?php
						echo raghushree_render_image(
							$item['image_slot'],
							$item_id > 0 ? $item_id : $page_id,
							array(
								'size' => 'full',
								'alt'  => $item['title'],
							)
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						?>
					</a>

					<div class="vipul-product-card__body">
						<div class="vipul-product-card__meta">
							<span class="vipul-product-card__cat"><?php echo esc_html( $item['category_label'] ); ?></span>
							<span class="vipul-product-card__hi"><?php echo esc_html( $item['hindi_label'] ); ?></span>
						</div>

						<h3 class="vipul-product-card__title">
							<a href="<?php echo esc_url( $item['permalink'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
						</h3>

						<div class="vipul-product-card__actions">
							<?php if ( $has_price ) : ?>
								<a class="btn btn--primary btn--sm" href="<?php echo esc_url( $item['permalink'] ); ?>">
									<span><?php esc_html_e( 'Buy Online', 'raghushree' ); ?></span>
									<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</a>
							<?php else : ?>
								<a class="btn btn--primary btn--sm" href="<?php echo esc_url( $wa_link ); ?>" target="_blank" rel="noopener noreferrer">
									<?php echo raghushree_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<span><?php esc_html_e( 'Enquire Now', 'raghushree' ); ?></span>
								</a>
							<?php endif; ?>

							<a class="btn btn--outline btn--sm" href="<?php echo esc_url( $item['permalink'] ); ?>">
								<span><?php esc_html_e( 'View Product', 'raghushree' ); ?></span>
							</a>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<div class="vipul-products-footer">
			<a class="btn btn--secondary" href="<?php echo esc_url( raghushree_get_products_url() ); ?>">
				<span><?php esc_html_e( 'Browse Full Raghushree Catalogue', 'raghushree' ); ?></span>
				<?php echo raghushree_icon( 'arrow-right', 'icon-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>
	</div>
</section>
