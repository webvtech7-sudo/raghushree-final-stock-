<?php
/**
 * VIPUL Pipes (विपुल पाइप्स) Brand Experience — Data Helpers, Page Seeding & Customizer.
 *
 * Strictly factual: pulls verified products from the `products` CPT and verified
 * catalog definitions without fabricating specifications, certifications, prices,
 * or testimonials.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Determine whether the current request is the dedicated VIPUL Pipes page.
 *
 * @return bool
 */
function raghushree_is_vipul_pipes_page() {
	if ( ! function_exists( 'is_page_template' ) ) {
		return false;
	}
	return is_page_template( 'page-templates/template-vipul-pipes.php' ) || is_page( 'vipul-pipes' );
}

/**
 * Dynamically resolve the VIPUL Pipes page URL without hardcoding permalinks.
 *
 * @param string $fragment Optional URL anchor fragment (without #).
 * @return string
 */
function raghushree_get_vipul_pipes_url( $fragment = '' ) {
	$url = '';

	if ( function_exists( 'get_pages' ) ) {
		$template_pages = get_pages(
			array(
				'meta_key'   => '_wp_page_template',
				'meta_value' => 'page-templates/template-vipul-pipes.php',
				'number'     => 1,
				'post_status'=> 'publish',
			)
		);
		if ( ! empty( $template_pages ) && $template_pages[0] instanceof WP_Post ) {
			$url = (string) get_permalink( $template_pages[0]->ID );
		}
	}

	if ( '' === $url ) {
		$url = raghushree_get_page_url( 'vipul-pipes' );
	}

	if ( '' !== $fragment ) {
		$url .= '#' . ltrim( sanitize_html_class( $fragment ), '#' );
	}

	return $url;
}

/**
 * Idempotently create the `vipul-pipes` WordPress page with the VIPUL Pipes template.
 * Never overwrites an existing user-edited page.
 *
 * @return int Page ID or 0.
 */
function raghushree_ensure_vipul_pipes_page() {
	if ( ! function_exists( 'get_page_by_path' ) || ! function_exists( 'wp_insert_post' ) ) {
		return 0;
	}

	$existing = get_page_by_path( 'vipul-pipes' );
	if ( $existing instanceof WP_Post ) {
		$page_id = (int) $existing->ID;
	} else {
		$page_id = (int) wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'VIPUL Pipes (विपुल पाइप्स)',
				'post_name'    => 'vipul-pipes',
				'post_content' => '',
			)
		);
	}

	if ( $page_id > 0 && ! is_wp_error( $page_id ) ) {
		$current_template = (string) get_post_meta( $page_id, '_wp_page_template', true );
		if ( '' === $current_template || 'default' === $current_template ) {
			update_post_meta( $page_id, '_wp_page_template', 'page-templates/template-vipul-pipes.php' );
		}
		return $page_id;
	}

	return 0;
}

/**
 * Ensure the VIPUL Pipes page exists on updated installations too.
 *
 * @return void
 */
function raghushree_maybe_seed_vipul_page() {
	if ( ! get_option( 'raghushree_vipul_page_seeded_v1' ) ) {
		$page_id = raghushree_ensure_vipul_pipes_page();
		if ( $page_id > 0 ) {
			update_option( 'raghushree_vipul_page_seeded_v1', 1 );
		}
	}
}
add_action( 'init', 'raghushree_maybe_seed_vipul_page', 35 );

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
 * Retrieve verified VIPUL & agricultural pipe products from WordPress `products` CPT.
 *
 * Prioritizes products explicitly branded VIPUL, followed by verified pipe products
 * in the catalog. If no pipe products are published in WordPress yet (e.g., before
 * New Catalog Setup is run), returns factual catalog overview items derived strictly
 * from `raghushree_catalog_definitions()` with zero fabricated prices or specs.
 *
 * @return array<int, array<string, mixed>>
 */
function raghushree_get_vipul_products() {
	$pipe_cats = raghushree_vipul_pipe_categories();
	$cat_slugs = array_keys( $pipe_cats );
	$items     = array();

	if ( class_exists( 'WP_Query' ) && post_type_exists( 'products' ) ) {
		$query_args = array(
			'post_type'              => 'products',
			'post_status'            => 'publish',
			'posts_per_page'         => 24,
			'orderby'                => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'no_found_rows'          => true,
			'update_post_term_cache' => true,
			'update_post_meta_cache' => true,
			'tax_query'              => array(
				array(
					'taxonomy' => 'polymer_category',
					'field'    => 'slug',
					'terms'    => $cat_slugs,
				),
			),
		);

		if ( get_option( 'raghushree_catalog_v2' ) ) {
			$query_args['post__not_in'] = (array) get_option( 'raghushree_legacy_catalog_ids', array() );
		}

		$query = new WP_Query( $query_args );

		if ( $query->have_posts() ) {
			foreach ( $query->posts as $prod_post ) {
				$data     = raghushree_get_product_data( $prod_post->ID );
				$cat_slug = 'pvc-tubing';
				if ( ! empty( $data['categories'] ) ) {
					foreach ( $data['categories'] as $term ) {
						if ( isset( $pipe_cats[ $term->slug ] ) ) {
							$cat_slug = $term->slug;
							break;
						}
					}
				}

				$is_vipul = ( false !== stripos( $data['title'], 'vipul' ) );
				$price    = function_exists( 'raghushree_product_price_summary' )
					? raghushree_product_price_summary( (int) $data['id'] )
					: array( 'has_price' => false, 'label' => '', 'price_paise' => 0, 'display' => '' );

				$has_featured = has_post_thumbnail( (int) $data['id'] );
				$slot         = raghushree_vipul_product_image_slot( $cat_slug );

				$items[] = array(
					'id'              => (int) $data['id'],
					'title'           => $data['title'],
					'permalink'       => $data['permalink'],
					'category_slug'   => $cat_slug,
					'category_label'  => $pipe_cats[ $cat_slug ]['title'],
					'hindi_label'     => $pipe_cats[ $cat_slug ]['hindi_label'],
					'short_desc'      => '' !== trim( (string) $data['short_desc'] ) ? $data['short_desc'] : $pipe_cats[ $cat_slug ]['summary'],
					'use_case'        => $pipe_cats[ $cat_slug ]['use_case'],
					'image_slot'      => $slot,
					'has_real_image'  => $has_featured,
					'is_vipul_brand'  => $is_vipul,
					'price'           => $price,
					'features'        => $data['features'],
					'apps_rows'       => $data['apps_rows'],
					'tech_specs'      => $data['tech_specs'],
					'packaging'       => $data['packaging'],
					'pack_size'       => $data['pack_size'],
					'moq'             => $data['moq'],
					'availability'    => $data['availability'],
					'grades_terms'    => $data['grades_terms'],
					'forms_terms'     => $data['forms_terms'],
					'is_catalog_post' => true,
				);
			}
		}
	}

	// Fallback strictly from verified `raghushree_catalog_definitions()` when no pipe CPT posts are installed yet.
	if ( empty( $items ) && function_exists( 'raghushree_catalog_definitions' ) ) {
		$defs = raghushree_catalog_definitions();
		foreach ( $pipe_cats as $slug => $meta ) {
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

	// Always sort VIPUL flagship products first while keeping consistent category ordering.
	usort(
		$items,
		function ( $a, $b ) {
			if ( $a['is_vipul_brand'] !== $b['is_vipul_brand'] ) {
				return $a['is_vipul_brand'] ? -1 : 1;
			}
			return strcasecmp( (string) $a['title'], (string) $b['title'] );
		}
	);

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
