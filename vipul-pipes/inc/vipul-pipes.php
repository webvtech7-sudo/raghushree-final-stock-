<?php
/**
 * VIPUL Pipes (विपुल पाइप्स) Brand Experience — Data Helpers & Customizer (VIPUL Pipes theme).
 *
 * Strictly factual: pulls verified products from the `products` CPT and verified
 * catalog definitions without fabricating specifications, certifications, prices,
 * or testimonials.
 *
 * @package VIPUL_Pipes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pages that render the VIPUL Pipes sections (and need vipul-pipes.css/js):
 * the front page (the brand experience IS the home page on this theme), the
 * About page, and any page still using the legacy VIPUL Pipes page template.
 *
 * @return bool
 */
function raghushree_is_vipul_pipes_page() {
	if ( ! function_exists( 'is_page_template' ) ) {
		return false;
	}
	return is_front_page()
		|| is_page_template( 'page-templates/template-vipul-pipes.php' ) || is_page( 'vipul-pipes' )
		|| is_page_template( 'page-templates/template-about.php' ) || is_page( 'about' );
}

/**
 * URL of the VIPUL Pipes experience — the site home on this theme.
 *
 * @param string $fragment Optional URL anchor fragment (without #).
 * @return string
 */
function raghushree_get_vipul_pipes_url( $fragment = '' ) {
	$url = home_url( '/' );
	if ( '' !== $fragment ) {
		$url .= '#' . ltrim( sanitize_html_class( $fragment ), '#' );
	}
	return $url;
}

/**
 * URL of the Raghushree Plast (raw materials) parent website, if configured in the Customizer.
 *
 * @return string Empty string when not configured.
 */
function raghushree_get_parent_site_url() {
	$url = trim( (string) get_theme_mod( 'raghushree_parent_site_url', '' ) );
	if ( '' === $url ) {
		return '';
	}
	$url = esc_url_raw( $url );
	return ( 0 === strpos( $url, 'http://' ) || 0 === strpos( $url, 'https://' ) ) ? $url : '';
}

/**
 * Map a pipe category slug to its standardized 1:1 product image slot.
 *
 * @param string $cat_slug Category slug.
 * @return string Placeholder registry key.
 */
function raghushree_vipul_product_image_slot( $cat_slug ) {
	$map = array(
		'pvc-tubing'        => 'vipul_prod_garden',
		'pvc-suction-pipes' => 'vipul_prod_suction',
		'lay-flat-pipes'    => 'vipul_prod_layflat',
		'industrial-hoses'  => 'vipul_prod_hose',
	);

	return isset( $map[ $cat_slug ] ) ? $map[ $cat_slug ] : 'vipul_prod_garden';
}

/**
 * Verified pipe category metadata (no fabricated technical specs).
 *
 * @return array<string, array<string, string>>
 */
function raghushree_vipul_pipe_categories() {
	return array(
		'pvc-tubing'        => array(
			'title'       => 'PVC Tubing & Garden Pipes',
			'hindi_label' => 'गार्डन और हल्की सिंचाई पाइप',
			'summary'     => 'Flexible PVC and garden water pipes for nurseries, orchards, domestic gardening, and light farm watering.',
			'use_case'    => 'Gardening, nurseries, orchards, and everyday water delivery',
			'slot'        => 'vipul_prod_garden',
		),
		'pvc-suction-pipes' => array(
			'title'       => 'PVC Suction Pipes',
			'hindi_label' => 'मोटर व पंप सक्शन पाइप',
			'summary'     => 'Flexible suction, duct, and pump-line PVC pipes for drawing and transferring water in agricultural and utility setups.',
			'use_case'    => 'Water pumps, borewells, canals, ponds, and heavy water suction',
			'slot'        => 'vipul_prod_suction',
		),
		'lay-flat-pipes'    => array(
			'title'       => 'Lay Flat Pipes',
			'hindi_label' => 'खेत से खेत ले-फ्लैट सिंचाई पाइप',
			'summary'     => 'Roll-flat tubes and hoses for field-to-field agricultural water delivery with convenient handling and compact storage.',
			'use_case'    => 'Long-distance crop irrigation across open farm plots and furrows',
			'slot'        => 'vipul_prod_layflat',
		),
		'industrial-hoses'  => array(
			'title'       => 'Industrial Hoses',
			'hindi_label' => 'इंडस्ट्रियल और ऑयल होज़',
			'summary'     => 'Specialized industrial hoses supplied for equipment, oil transfer, and farm-machinery utility applications.',
			'use_case'    => 'Agricultural machinery, oil transfer, and industrial utility lines',
			'slot'        => 'vipul_prod_hose',
		),
	);
}

/**
 * Category metadata for a product's `polymer_category` term on this site.
 *
 * The four VIPUL pipe families carry verified bilingual copy; any other category the
 * site owner creates in Products → Pipe Categories is described by the term itself, and
 * products without a category are grouped under "Other Pipes & Hoses". Nothing is hidden.
 *
 * @param WP_Term|string|null $term Term object, term slug, or null/'' for uncategorized.
 * @return array<string, string> slug, title, hindi_label, summary, use_case, slot.
 */
function raghushree_vipul_category_meta( $term = null ) {
	$known = raghushree_vipul_pipe_categories();
	$slug  = '';
	$name  = '';
	$desc  = '';

	if ( $term instanceof WP_Term ) {
		$slug = (string) $term->slug;
		$name = (string) $term->name;
		$desc = isset( $term->description ) ? trim( wp_strip_all_tags( (string) $term->description ) ) : '';
	} elseif ( is_string( $term ) && '' !== $term ) {
		$slug = sanitize_title( $term );
		$name = ucwords( str_replace( '-', ' ', $slug ) );
		if ( function_exists( 'get_term_by' ) ) {
			$found = get_term_by( 'slug', $slug, 'polymer_category' );
			if ( $found instanceof WP_Term ) {
				$name = (string) $found->name;
				$desc = isset( $found->description ) ? trim( wp_strip_all_tags( (string) $found->description ) ) : '';
			}
		}
	}

	if ( '' !== $slug && isset( $known[ $slug ] ) ) {
		return array_merge( array( 'slug' => $slug ), $known[ $slug ] );
	}

	if ( '' === $slug ) {
		return array(
			'slug'        => 'other-pipes',
			'title'       => 'Other Pipes & Hoses',
			'hindi_label' => 'अन्य पाइप्स और होज़',
			'summary'     => 'Additional pipe and hose products supplied by VIPUL Pipes.',
			'use_case'    => '',
			'slot'        => 'vipul_prod_garden',
		);
	}

	return array(
		'slug'        => $slug,
		'title'       => $name,
		'hindi_label' => '',
		'summary'     => $desc,
		'use_case'    => '',
		'slot'        => raghushree_vipul_product_image_slot( $slug ),
	);
}

/**
 * Pick the display category for a product: the first verified pipe family it belongs
 * to, otherwise its first category, otherwise the "other" bucket.
 *
 * @param array<int, WP_Term>|false|null $terms Terms from get_the_terms().
 * @return array<string, string>
 */
function raghushree_vipul_product_category( $terms ) {
	$known = raghushree_vipul_pipe_categories();
	if ( is_array( $terms ) && ! empty( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( $term instanceof WP_Term && isset( $known[ $term->slug ] ) ) {
				return raghushree_vipul_category_meta( $term );
			}
		}
		foreach ( $terms as $term ) {
			if ( $term instanceof WP_Term ) {
				return raghushree_vipul_category_meta( $term );
			}
		}
	}
	return raghushree_vipul_category_meta( null );
}

/**
 * Ordered category list for a product set (filter pills, sidebars): verified pipe
 * families first in their canonical order, then owner-created categories A–Z, then the
 * "other" bucket. Each entry carries a `count`.
 *
 * @param array<int, array<string, mixed>> $products Items from raghushree_get_vipul_products().
 * @return array<string, array<string, mixed>>
 */
function raghushree_vipul_catalog_categories( $products ) {
	$known  = raghushree_vipul_pipe_categories();
	$counts = array();
	$extra  = array();

	foreach ( $products as $item ) {
		$slug = isset( $item['category_slug'] ) ? (string) $item['category_slug'] : '';
		if ( '' === $slug ) {
			continue;
		}
		$counts[ $slug ] = isset( $counts[ $slug ] ) ? $counts[ $slug ] + 1 : 1;
		if ( ! isset( $known[ $slug ] ) && ! isset( $extra[ $slug ] ) ) {
			$extra[ $slug ] = array(
				'slug'        => $slug,
				'title'       => isset( $item['category_label'] ) ? (string) $item['category_label'] : $slug,
				'hindi_label' => isset( $item['hindi_label'] ) ? (string) $item['hindi_label'] : '',
				'summary'     => '',
				'use_case'    => '',
				'slot'        => isset( $item['image_slot'] ) ? (string) $item['image_slot'] : 'vipul_prod_garden',
			);
		}
	}

	$other = null;
	if ( isset( $extra['other-pipes'] ) ) {
		$other = $extra['other-pipes'];
		unset( $extra['other-pipes'] );
	}
	uasort(
		$extra,
		function ( $a, $b ) {
			return strcasecmp( (string) $a['title'], (string) $b['title'] );
		}
	);

	$ordered = array();
	foreach ( $known as $slug => $meta ) {
		if ( ! empty( $counts[ $slug ] ) ) {
			$ordered[ $slug ] = array_merge( array( 'slug' => $slug ), $meta, array( 'count' => $counts[ $slug ] ) );
		}
	}
	foreach ( $extra as $slug => $meta ) {
		$ordered[ $slug ] = array_merge( $meta, array( 'count' => $counts[ $slug ] ) );
	}
	if ( $other ) {
		$ordered['other-pipes'] = array_merge( $other, array( 'count' => $counts['other-pipes'] ) );
	}

	return $ordered;
}

/**
 * Retrieve every published product on this site for the home page product range.
 *
 * All published `products` are fetched — whatever category they are in (or none), and
 * however they were created (New Catalog Setup, Products → Add New, import). Nothing is
 * filtered out by a hard-coded category list or a legacy-catalog snapshot. Only when
 * the site has no products at all does the section fall back to factual catalog
 * overview items from `raghushree_catalog_definitions()` (no prices, no specs).
 *
 * @param bool $refresh Bypass the per-request cache (the section is rendered up to three times per page).
 * @return array<int, array<string, mixed>>
 */
function raghushree_get_vipul_products( $refresh = false ) {
	static $cache = null;
	if ( null !== $cache && ! $refresh ) {
		return $cache;
	}

	$known = raghushree_vipul_pipe_categories();
	$items = array();

	if ( class_exists( 'WP_Query' ) && post_type_exists( 'products' ) ) {
		$query = new WP_Query(
			array(
				'post_type'              => 'products',
				'post_status'            => 'publish',
				'posts_per_page'         => 60,
				'orderby'                => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => true,
				'update_post_meta_cache' => true,
			)
		);

		foreach ( (array) $query->posts as $prod_post ) {
			$post_id = $prod_post instanceof WP_Post ? (int) $prod_post->ID : (int) $prod_post;
			$data    = raghushree_get_product_data( $post_id );
			if ( empty( $data ) ) {
				continue;
			}

			$cat          = raghushree_vipul_product_category( isset( $data['categories'] ) ? $data['categories'] : null );
			$is_vipul     = ( false !== stripos( (string) $data['title'], 'vipul' ) );
			$price        = function_exists( 'raghushree_product_price_summary' )
				? raghushree_product_price_summary( $post_id )
				: array( 'has_price' => false, 'label' => '', 'price_paise' => 0, 'display' => '' );
			$has_featured = has_post_thumbnail( $post_id );
			$short_desc   = isset( $data['short_desc'] ) ? trim( (string) $data['short_desc'] ) : '';

			$items[] = array(
				'id'              => $post_id,
				'title'           => (string) $data['title'],
				'permalink'       => (string) $data['permalink'],
				'category_slug'   => $cat['slug'],
				'category_label'  => $cat['title'],
				'hindi_label'     => $cat['hindi_label'],
				'short_desc'      => '' !== $short_desc ? $short_desc : $cat['summary'],
				'use_case'        => $cat['use_case'],
				'image_slot'      => $cat['slot'],
				'has_real_image'  => $has_featured,
				'is_vipul_brand'  => $is_vipul,
				'price'           => $price,
				'features'        => isset( $data['features'] ) ? $data['features'] : array(),
				'apps_rows'       => isset( $data['apps_rows'] ) ? $data['apps_rows'] : array(),
				'tech_specs'      => isset( $data['tech_specs'] ) ? $data['tech_specs'] : array(),
				'packaging'       => isset( $data['packaging'] ) ? $data['packaging'] : '',
				'pack_size'       => isset( $data['pack_size'] ) ? $data['pack_size'] : '',
				'moq'             => isset( $data['moq'] ) ? $data['moq'] : '',
				'availability'    => isset( $data['availability'] ) ? $data['availability'] : '',
				'grades_terms'    => isset( $data['grades_terms'] ) ? $data['grades_terms'] : array(),
				'forms_terms'     => isset( $data['forms_terms'] ) ? $data['forms_terms'] : array(),
				'is_catalog_post' => true,
			);
		}
	}

	// Fallback strictly from verified `raghushree_catalog_definitions()` when the site has no products yet.
	if ( empty( $items ) && function_exists( 'raghushree_catalog_definitions' ) ) {
		$defs = raghushree_catalog_definitions();
		foreach ( $known as $slug => $meta ) {
			if ( empty( $defs[ $slug ]['products'] ) ) {
				continue;
			}
			foreach ( $defs[ $slug ]['products'] as $product_title ) {
				$is_vipul = ( false !== stripos( $product_title, 'vipul' ) );
				$items[]  = array(
					'id'              => 0,
					'title'           => $product_title,
					'permalink'       => raghushree_get_products_url( array( 'polymer_cat' => $slug ) ),
					'category_slug'   => $slug,
					'category_label'  => $meta['title'],
					'hindi_label'     => $meta['hindi_label'],
					'short_desc'      => $meta['summary'],
					'use_case'        => $meta['use_case'],
					'image_slot'      => $meta['slot'],
					'has_real_image'  => false,
					'is_vipul_brand'  => $is_vipul,
					'price'           => array( 'has_price' => false, 'label' => '', 'price_paise' => 0, 'display' => '' ),
					'features'        => array(),
					'apps_rows'       => array(),
					'tech_specs'      => array(),
					'packaging'       => '',
					'pack_size'       => '',
					'moq'             => '',
					'availability'    => '',
					'grades_terms'    => array(),
					'forms_terms'     => array(),
					'is_catalog_post' => false,
				);
			}
		}
	}

	// VIPUL-branded products first, then the verified pipe families in canonical order,
	// then owner-created categories, then "other"; A–Z inside each group.
	$rank = array_flip( array_keys( $known ) );
	usort(
		$items,
		function ( $a, $b ) use ( $rank ) {
			if ( $a['is_vipul_brand'] !== $b['is_vipul_brand'] ) {
				return $a['is_vipul_brand'] ? -1 : 1;
			}
			$ra = isset( $rank[ $a['category_slug'] ] ) ? $rank[ $a['category_slug'] ] : ( 'other-pipes' === $a['category_slug'] ? 999 : 100 );
			$rb = isset( $rank[ $b['category_slug'] ] ) ? $rank[ $b['category_slug'] ] : ( 'other-pipes' === $b['category_slug'] ? 999 : 100 );
			if ( $ra !== $rb ) {
				return $ra < $rb ? -1 : 1;
			}
			return strcasecmp( (string) $a['title'], (string) $b['title'] );
		}
	);

	$cache = $items;

	return $items;
}

/**
 * Return verified VIPUL / pipe products that have online purchase enabled in Product Master.
 *
 * @param array<int, array<string, mixed>>|null $products Optional pre-fetched product list.
 * @return array<int, array<string, mixed>>
 */
function raghushree_get_vipul_online_products( $products = null ) {
	if ( null === $products ) {
		$products = raghushree_get_vipul_products();
	}

	return array_values(
		array_filter(
			$products,
			function ( $item ) {
				return ! empty( $item['is_catalog_post'] ) && ! empty( $item['price']['has_price'] );
			}
		)
	);
}

/**
 * Retrieve admin-verified farmer testimonials and product demo videos from Customizer.
 * Never fabricates testimonials or video embeds when none are configured.
 *
 * @return array{testimonials: array<int, array<string, string>>, videos: array<int, array<string, string>>}
 */
function raghushree_get_vipul_trust_content() {
	$testimonials = array();
	for ( $i = 1; $i <= 3; $i++ ) {
		$quote    = trim( (string) get_theme_mod( 'raghushree_vipul_testimonial_quote_' . $i, '' ) );
		$author   = trim( (string) get_theme_mod( 'raghushree_vipul_testimonial_name_' . $i, '' ) );
		$location = trim( (string) get_theme_mod( 'raghushree_vipul_testimonial_location_' . $i, '' ) );

		if ( '' !== $quote && '' !== $author ) {
			$testimonials[] = array(
				'quote'    => $quote,
				'name'     => $author,
				'location' => $location,
			);
		}
	}

	$videos = array();
	for ( $i = 1; $i <= 2; $i++ ) {
		$title = trim( (string) get_theme_mod( 'raghushree_vipul_video_title_' . $i, '' ) );
		$url   = trim( (string) get_theme_mod( 'raghushree_vipul_video_url_' . $i, '' ) );
		$note  = trim( (string) get_theme_mod( 'raghushree_vipul_video_note_' . $i, '' ) );

		if ( '' !== $url ) {
			$videos[] = array(
				'title' => '' !== $title ? $title : sprintf( __( 'VIPUL Pipes Product Demonstration %d', 'raghushree' ), $i ),
				'url'   => $url,
				'note'  => $note,
			);
		}
	}

	return array(
		'testimonials' => $testimonials,
		'videos'       => $videos,
	);
}

/**
 * Register WordPress Customizer controls for optional verified VIPUL Pipes testimonials & demo videos.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 * @return void
 */
function raghushree_vipul_customize_register( $wp_customize ) {
	// Cross-link back to the Raghushree Plast raw-materials website (header button, menu, footer).
	$wp_customize->add_setting(
		'raghushree_parent_site_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'raghushree_parent_site_url',
		array(
			'label'       => __( 'Raghushree Plast website URL', 'raghushree' ),
			'description' => __( 'Full URL of the Raghushree Plast raw-materials website (e.g. https://raghushree.com). Shown as a "Raghushree Plast" link in the header, mobile menu and footer. Leave blank to hide the link.', 'raghushree' ),
			'section'     => 'raghushree_company_section',
			'type'        => 'url',
			'priority'    => 95,
		)
	);

	$wp_customize->add_section(
		'raghushree_vipul_brand_content',
		array(
			'title'       => __( 'VIPUL Pipes Testimonials & Videos', 'raghushree' ),
			'description' => __( 'Add verified farmer testimonials and official product demonstration video links (YouTube or MP4). Leave blank until real content is approved — the page never displays fabricated quotes.', 'raghushree' ),
			'priority'    => 42,
		)
	);

	for ( $i = 1; $i <= 3; $i++ ) {
		$wp_customize->add_setting(
			'raghushree_vipul_testimonial_name_' . $i,
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'raghushree_vipul_testimonial_name_' . $i,
			array(
				'label'   => sprintf( __( 'Verified Farmer Testimonial %d — Name', 'raghushree' ), $i ),
				'section' => 'raghushree_vipul_brand_content',
				'type'    => 'text',
			)
		);

		$wp_customize->add_setting(
			'raghushree_vipul_testimonial_location_' . $i,
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'raghushree_vipul_testimonial_location_' . $i,
			array(
				'label'   => sprintf( __( 'Verified Farmer Testimonial %d — Village / District', 'raghushree' ), $i ),
				'section' => 'raghushree_vipul_brand_content',
				'type'    => 'text',
			)
		);

		$wp_customize->add_setting(
			'raghushree_vipul_testimonial_quote_' . $i,
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_textarea_field',
			)
		);
		$wp_customize->add_control(
			'raghushree_vipul_testimonial_quote_' . $i,
			array(
				'label'   => sprintf( __( 'Verified Farmer Testimonial %d — Quote', 'raghushree' ), $i ),
				'section' => 'raghushree_vipul_brand_content',
				'type'    => 'textarea',
			)
		);
	}

	for ( $i = 1; $i <= 2; $i++ ) {
		$wp_customize->add_setting(
			'raghushree_vipul_video_title_' . $i,
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'raghushree_vipul_video_title_' . $i,
			array(
				'label'   => sprintf( __( 'Product Demo Video %d — Title', 'raghushree' ), $i ),
				'section' => 'raghushree_vipul_brand_content',
				'type'    => 'text',
			)
		);

		$wp_customize->add_setting(
			'raghushree_vipul_video_url_' . $i,
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'raghushree_vipul_video_url_' . $i,
			array(
				'label'   => sprintf( __( 'Product Demo Video %d — URL (YouTube or MP4)', 'raghushree' ), $i ),
				'section' => 'raghushree_vipul_brand_content',
				'type'    => 'url',
			)
		);

		$wp_customize->add_setting(
			'raghushree_vipul_video_note_' . $i,
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'raghushree_vipul_video_note_' . $i,
			array(
				'label'   => sprintf( __( 'Product Demo Video %d — Short Caption', 'raghushree' ), $i ),
				'section' => 'raghushree_vipul_brand_content',
				'type'    => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'raghushree_vipul_customize_register' );
