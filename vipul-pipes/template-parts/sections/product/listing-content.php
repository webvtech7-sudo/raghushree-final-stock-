<?php
/**
 * Catalog with category sidebar and server-side filtering — VIPUL Pipes.
 *
 * Shows every published product on this site. Categories come from the actual
 * `polymer_category` terms (verified pipe families first, then any category the site
 * owner adds); products without a category are listed under "Other Pipes & Hoses".
 * Nothing is hidden by a hard-coded category list or a legacy-catalog snapshot.
 *
 * @package VIPUL_Pipes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$known_cats = function_exists( 'raghushree_vipul_pipe_categories' ) ? raghushree_vipul_pipe_categories() : array();

// 1. Real categories on this site, ordered: verified pipe families, then owner-created A–Z.
$terms = get_terms(
	array(
		'taxonomy'   => 'polymer_category',
		'hide_empty' => true,
	)
);
if ( ! is_array( $terms ) ) {
	$terms = array();
}
$term_by_slug = array();
foreach ( $terms as $term ) {
	if ( $term instanceof WP_Term ) {
		$term_by_slug[ $term->slug ] = $term;
	}
}
$categories = array();
foreach ( $known_cats as $slug => $meta ) {
	if ( isset( $term_by_slug[ $slug ] ) ) {
		$categories[ $slug ] = array(
			'title' => $meta['title'],
			'count' => (int) $term_by_slug[ $slug ]->count,
		);
	}
}
$extra_terms = array_diff_key( $term_by_slug, $known_cats );
uasort(
	$extra_terms,
	function ( $a, $b ) {
		return strcasecmp( (string) $a->name, (string) $b->name );
	}
);
foreach ( $extra_terms as $slug => $term ) {
	$categories[ $slug ] = array(
		'title' => $term->name,
		'count' => (int) $term->count,
	);
}

// 2. Request state.
$category = isset( $_GET['polymer_cat'] ) && is_scalar( $_GET['polymer_cat'] ) ? sanitize_title( wp_unslash( $_GET['polymer_cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( is_tax( 'polymer_category' ) && '' === $category ) {
	$queried = get_queried_object();
	if ( $queried instanceof WP_Term ) {
		$category = $queried->slug;
	}
}
if ( '' !== $category && ! isset( $categories[ $category ] ) ) {
	$category = '';
}
$search = isset( $_GET['product_q'] ) && is_scalar( $_GET['product_q'] ) ? sanitize_text_field( wp_unslash( $_GET['product_q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$paged  = isset( $_GET['catalog_page'] ) && is_scalar( $_GET['catalog_page'] ) ? max( 1, absint( $_GET['catalog_page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

// 3. Query: all published products (optionally one category / a search term).
$query_args = array(
	'post_type'           => 'products',
	'post_status'         => 'publish',
	'posts_per_page'      => 24,
	'paged'               => $paged,
	'orderby'             => array(
		'menu_order' => 'ASC',
		'title'      => 'ASC',
	),
	'ignore_sticky_posts' => true,
);
if ( '' !== $search ) {
	$query_args['s'] = $search;
}
if ( '' !== $category ) {
	$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		array(
			'taxonomy' => 'polymer_category',
			'field'    => 'slug',
			'terms'    => array( $category ),
		),
	);
}
$catalog = new WP_Query( $query_args );

// 4. Group the page's products by display category (verified family first, else first term, else "other").
$other_key = 'other-pipes';
$grouped   = array();
foreach ( (array) $catalog->posts as $catalog_post ) {
	$pid       = $catalog_post instanceof WP_Post ? (int) $catalog_post->ID : (int) $catalog_post;
	$pterms    = get_the_terms( $pid, 'polymer_category' );
	$group_key = $other_key;
	if ( is_array( $pterms ) && ! empty( $pterms ) ) {
		foreach ( $pterms as $pterm ) {
			if ( $pterm instanceof WP_Term && isset( $known_cats[ $pterm->slug ] ) && ( '' === $category || $category === $pterm->slug ) ) {
				$group_key = $pterm->slug;
				break;
			}
		}
		if ( $other_key === $group_key ) {
			foreach ( $pterms as $pterm ) {
				if ( $pterm instanceof WP_Term && ( '' === $category || $category === $pterm->slug ) ) {
					$group_key = $pterm->slug;
					break;
				}
			}
		}
	}
	$grouped[ $group_key ][] = $pid;
}
$group_order = array_keys( $categories );
if ( ! empty( $grouped[ $other_key ] ) ) {
	$group_order[] = $other_key;
}
foreach ( array_keys( $grouped ) as $group_key ) {
	if ( ! in_array( $group_key, $group_order, true ) ) {
		$group_order[] = $group_key;
	}
}
$total_products = (int) $catalog->found_posts;
?>
<section class="catalog-hero"><div class="container"><span class="eyebrow"><?php esc_html_e( 'VIPUL Pipes product range', 'raghushree' ); ?></span><h1><?php esc_html_e( 'Pipes & hoses for every farm and site.', 'raghushree' ); ?></h1><p><?php esc_html_e( 'Explore VIPUL garden, suction, lay flat pipes and industrial hoses by category — check price and delivery, then buy online.', 'raghushree' ); ?></p></div></section>
<section class="section surface--pearl"><div class="container catalog-layout">
	<aside class="catalog-sidebar" aria-label="<?php esc_attr_e( 'Product categories', 'raghushree' ); ?>">
		<h2><?php esc_html_e( 'Categories', 'raghushree' ); ?></h2>
		<a class="catalog-sidebar__link <?php echo '' === $category ? 'is-active' : ''; ?>" href="<?php echo esc_url( raghushree_get_products_url() ); ?>"><?php esc_html_e( 'All products', 'raghushree' ); ?></a>
		<?php foreach ( $categories as $slug => $cat ) : ?>
			<a class="catalog-sidebar__link <?php echo $category === $slug ? 'is-active' : ''; ?>" href="<?php echo esc_url( raghushree_get_products_url( array( 'polymer_cat' => $slug ) ) ); ?>"><?php echo esc_html( $cat['title'] ); ?><?php if ( $cat['count'] > 0 ) : ?> <span class="catalog-sidebar__count">(<?php echo esc_html( (string) $cat['count'] ); ?>)</span><?php endif; ?></a>
		<?php endforeach; ?>
		<?php if ( empty( $categories ) ) : ?>
			<p class="text-muted"><?php esc_html_e( 'Categories appear here once products are assigned to a Pipe Category.', 'raghushree' ); ?></p>
		<?php endif; ?>
	</aside>
	<div class="catalog-main">
		<form class="catalog-search" method="get" action="<?php echo esc_url( raghushree_get_products_url() ); ?>">
			<label class="screen-reader-text" for="catalog-search"><?php esc_html_e( 'Search products', 'raghushree' ); ?></label>
			<input id="catalog-search" type="search" name="product_q" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search products', 'raghushree' ); ?>">
			<?php if ( '' !== $category ) : ?><input type="hidden" name="polymer_cat" value="<?php echo esc_attr( $category ); ?>"><?php endif; ?>
			<button class="btn btn--primary" type="submit"><?php esc_html_e( 'Search', 'raghushree' ); ?></button>
		</form>
		<p class="catalog-count"><?php echo esc_html( sprintf( _n( '%d product found', '%d products found', $total_products, 'raghushree' ), $total_products ) ); ?></p>
		<?php if ( ! $catalog->have_posts() ) : ?>
			<div class="products-empty">
				<h2><?php esc_html_e( 'No products found', 'raghushree' ); ?></h2>
				<?php if ( '' !== $search || '' !== $category ) : ?>
					<p><?php esc_html_e( 'Try another search or category, or contact us for assistance.', 'raghushree' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'Products are being added. Message us on WhatsApp for the current VIPUL Pipes range and prices.', 'raghushree' ); ?></p>
					<?php if ( current_user_can( 'edit_posts' ) ) : ?>
						<p class="text-muted"><?php esc_html_e( 'Admin: publish products under Products → Add New, or run Products → New Catalog Setup to create the four pipe categories with their products.', 'raghushree' ); ?></p>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php foreach ( $group_order as $group_key ) : ?>
			<?php
			if ( empty( $grouped[ $group_key ] ) ) {
				continue;
			}
			$group_title = isset( $categories[ $group_key ] ) ? $categories[ $group_key ]['title'] : __( 'Other Pipes & Hoses', 'raghushree' );
			?>
			<section class="catalog-group">
				<div class="catalog-group__heading"><div><span class="eyebrow"><?php esc_html_e( 'Pipes & hoses', 'raghushree' ); ?></span><h2><?php echo esc_html( $group_title ); ?></h2></div></div>
				<div class="product-grid">
					<?php
					foreach ( $grouped[ $group_key ] as $id ) {
						get_template_part( 'template-parts/components/product-card', null, array( 'product_id' => $id ) );
					}
					?>
				</div>
			</section>
		<?php endforeach; ?>
		<?php if ( $catalog->max_num_pages > 1 ) : ?>
			<nav aria-label="<?php esc_attr_e( 'Catalog pages', 'raghushree' ); ?>" class="catalog-pagination">
				<?php for ( $i = 1; $i <= $catalog->max_num_pages; $i++ ) : ?>
					<a <?php echo $i === $paged ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url( add_query_arg( array( 'polymer_cat' => $category, 'product_q' => $search, 'catalog_page' => $i ), raghushree_get_products_url() ) ); ?>"><?php echo esc_html( $i ); ?></a>
				<?php endfor; ?>
			</nav>
		<?php endif; ?>
	</div>
</div></section>
