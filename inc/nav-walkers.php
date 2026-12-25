<?php
/**
 * Custom Navigation Walkers for Armodafinil Australia
 * Matches the Waklert Australia desktop mega-dropdown and mobile drawer style
 * using Armodafinil Australia's brand palette and live WooCommerce/Reviews data.
 *
 * @package Armodafinil_Australia
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One-time seed for Menu Dropdown Theme Settings so editors can customize or
 * intentionally clear any field (blank = hidden).
 */
add_action( 'init', function () {
	if ( get_option( 'armo_menu_dropdown_options_seeded_v1' ) ) {
		return;
	}
	if ( ! function_exists( 'update_field' ) ) {
		return;
	}

	$defaults = array(
		'menu_dropdown_heading'     => 'Our Armodafinil Range',
		'menu_dropdown_badge'       => 'Tracked AU Delivery',
		'menu_dropdown_note'        => 'Genuine brands with discreet AU shipping',
		'menu_dropdown_button_text' => 'View All Products',
		'menu_dropdown_button_url'  => '/shop/',
	);

	foreach ( $defaults as $field_name => $default_value ) {
		$existing = get_option( 'options_' . $field_name, null );
		if ( null === $existing ) {
			update_field( $field_name, $default_value, 'option' );
		}
	}

	update_option( 'armo_menu_dropdown_options_seeded_v1', 1, true );
}, 30 );

/**
 * Read a Menu Dropdown option strictly (blank = hidden, never re-injects hardcoded fallback).
 */
function armo_menu_option_text( $field_name ) {
	if ( ! function_exists( 'get_field' ) ) {
		return '';
	}
	$val = get_field( $field_name, 'option' );
	return is_string( $val ) ? trim( $val ) : '';
}

/**
 * Resolve product review count & average rating from WooCommerce + custom 'reviews' CPT.
 */
function armo_get_product_menu_review_summary( $product_id ) {
	static $cache = array();
	$product_id   = absint( $product_id );
	if ( ! $product_id ) {
		return array( 'review_count' => 0, 'average_rating' => null );
	}
	if ( isset( $cache[ $product_id ] ) ) {
		return $cache[ $product_id ];
	}

	$count   = 0;
	$average = null;

	// 1. Check custom 'reviews' CPT linked to this product
	$cpt_reviews = get_posts( array(
		'post_type'      => 'reviews',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array(
			array(
				'key'   => 'linked_product',
				'value' => $product_id,
			),
		),
	) );

	if ( ! empty( $cpt_reviews ) ) {
		$count = count( $cpt_reviews );
		$sum   = 0.0;
		$rated = 0;
		foreach ( $cpt_reviews as $rev_id ) {
			$r = function_exists( 'get_field' ) ? (float) get_field( 'rating', $rev_id ) : (float) get_post_meta( $rev_id, 'rating', true );
			if ( $r > 0 ) {
				$sum += $r;
				$rated++;
			}
		}
		$average = $rated > 0 ? round( $sum / $rated, 2 ) : 5.0;
	}

	// 2. Fallback to native WooCommerce product reviews if CPT count is 0
	if ( 0 === $count && function_exists( 'wc_get_product' ) ) {
		$product = wc_get_product( $product_id );
		if ( $product ) {
			$wc_count = (int) $product->get_review_count();
			if ( $wc_count > 0 ) {
				$count   = $wc_count;
				$average = (float) $product->get_average_rating() ?: 5.0;
			}
		}
	}

	$cache[ $product_id ] = array(
		'review_count'   => $count,
		'average_rating' => $average,
	);

	return $cache[ $product_id ];
}

/**
 * Fetch product metadata for rich navigation cards.
 */
function armo_get_product_menu_meta( $title, $url = '', $object_id = 0 ) {
	$meta = array(
		'badge'          => '',
		'is_best_seller' => false,
		'review_count'   => 0,
		'average_rating' => null,
	);

	$product_id = absint( $object_id );
	if ( ! $product_id && $url ) {
		$product_id = url_to_postid( $url );
	}
	if ( ! $product_id || 'product' !== get_post_type( $product_id ) ) {
		return $meta;
	}

	$summary                = armo_get_product_menu_review_summary( $product_id );
	$meta['review_count']   = (int) $summary['review_count'];
	$meta['average_rating'] = $summary['average_rating'];

	if ( function_exists( 'get_field' ) ) {
		$badge = trim( (string) get_field( 'product_badge', $product_id ) );
		if ( '' !== $badge ) {
			$meta['badge']          = $badge;
			$meta['is_best_seller'] = true;
		}
	}

	return $meta;
}

/**
 * Render amber star rating + underlined customer review count for dropdown cards.
 */
function armo_render_nav_review_summary( array $meta ) {
	$count = (int) ( $meta['review_count'] ?? 0 );
	if ( $count <= 0 ) {
		return '';
	}
	$avg   = null !== $meta['average_rating'] ? (float) $meta['average_rating'] : 5.0;
	$stars = '<span class="inline-flex items-center gap-0.5 shrink-0" aria-hidden="true">';
	for ( $star = 1; $star <= 5; $star++ ) {
		$pct    = max( 0, min( 1, $avg - $star + 1 ) ) * 100;
		$stars .= '<span class="relative inline-block" style="width:11px;height:11px;">'
			. '<svg viewBox="0 0 24 24" class="text-slate-200" style="width:11px;height:11px;display:block;fill:currentColor;"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>'
			. '<span class="absolute inset-0 overflow-hidden text-amber-500" style="width:' . esc_attr( $pct ) . '%;">'
			. '<svg viewBox="0 0 24 24" style="width:11px;height:11px;display:block;fill:currentColor;"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>'
			. '</span></span>';
	}
	$stars .= '</span>';
	$label  = sprintf( _n( '%s customer review', '%s customer reviews', $count, 'armodafinil-australia' ), number_format_i18n( $count ) );

	return '<span class="inline-flex items-center gap-1 min-w-0">' . $stars . '<span class="text-[10.5px] font-bold text-[#00125E] underline underline-offset-2 whitespace-nowrap">' . esc_html( $label ) . '</span></span>';
}

/**
 * Fetch product thumbnail image URL for rich navigation cards.
 */
function armo_get_product_menu_image( $title, $url = '', $object_id = 0 ) {
	$img_url = '';
	if ( $object_id ) {
		$img_url = get_the_post_thumbnail_url( $object_id, 'woocommerce_thumbnail' ) ?: get_the_post_thumbnail_url( $object_id, 'thumbnail' );
	}
	if ( ! $img_url && $url ) {
		$post_id = url_to_postid( $url );
		if ( $post_id ) {
			$img_url = get_the_post_thumbnail_url( $post_id, 'woocommerce_thumbnail' ) ?: get_the_post_thumbnail_url( $post_id, 'thumbnail' );
		}
	}

	return $img_url;
}

/**
 * Automatically populate child product items under the top-level Shop menu item
 * whenever it has no manual submenu items (so the Waklert-style 2-column mega-dropdown
 * works immediately on both local and live without manual menu duplication).
 * Runs at priority 25 (after the Draft-product exclusion filter at priority 20).
 */
add_filter( 'wp_nav_menu_objects', function ( $items, $args ) {
	if ( is_admin() || empty( $items ) || ! is_array( $items ) ) {
		return $items;
	}

	$location = isset( $args->theme_location ) ? (string) $args->theme_location : '';
	if ( 'primary' !== $location && 'mobile' !== $location ) {
		return $items;
	}

	// Find the top-level Shop menu item
	$shop_key  = null;
	$shop_item = null;
	foreach ( $items as $key => $item ) {
		if ( ! empty( $item->menu_item_parent ) && (int) $item->menu_item_parent !== 0 ) {
			continue;
		}
		$url   = isset( $item->url ) ? (string) $item->url : '';
		$title = isset( $item->title ) ? (string) $item->title : '';
		if ( false !== stripos( $url, '/shop' ) || false !== stripos( $title, 'shop' ) ) {
			$shop_key  = $key;
			$shop_item = $item;
			break;
		}
	}

	if ( ! $shop_item ) {
		return $items;
	}

	// If this Shop item already has published children in WP Menus, keep them as-is
	$shop_id = (int) $shop_item->ID;
	foreach ( $items as $item ) {
		if ( isset( $item->menu_item_parent ) && (int) $item->menu_item_parent === $shop_id ) {
			if ( ! is_array( $shop_item->classes ) ) {
				$shop_item->classes = array();
			}
			if ( ! in_array( 'menu-item-has-children', $shop_item->classes, true ) ) {
				$shop_item->classes[] = 'menu-item-has-children';
			}
			return $items;
		}
	}

	// Collect published product IDs in curated order:
	// 1. Prefer published product children already curated in the 'mobile' menu (exact order Steve chose)
	$product_ids = array();
	$locations   = get_nav_menu_locations();
	if ( 'primary' === $location && ! empty( $locations['mobile'] ) ) {
		$mobile_items = wp_get_nav_menu_items( (int) $locations['mobile'] );
		if ( is_array( $mobile_items ) ) {
			foreach ( $mobile_items as $m_item ) {
				if (
					isset( $m_item->type, $m_item->object, $m_item->object_id )
					&& 'post_type' === $m_item->type
					&& 'product' === $m_item->object
					&& 'publish' === get_post_status( (int) $m_item->object_id )
				) {
					$pid = (int) $m_item->object_id;
					if ( ! in_array( $pid, $product_ids, true ) ) {
						$product_ids[] = $pid;
					}
				}
			}
		}
	}

	// 2. Fallback: query all published WooCommerce products
	if ( empty( $product_ids ) ) {
		$product_ids = get_posts( array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 12,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) );
	}

	if ( empty( $product_ids ) ) {
		return $items;
	}

	if ( ! is_array( $shop_item->classes ) ) {
		$shop_item->classes = array();
	}
	if ( ! in_array( 'menu-item-has-children', $shop_item->classes, true ) ) {
		$shop_item->classes[] = 'menu-item-has-children';
	}

	$current_queried_id = get_queried_object_id();
	$synthetic_children = array();
	$order_base         = 10000;

	foreach ( $product_ids as $idx => $pid ) {
		$pid = (int) $pid;
		if ( 'publish' !== get_post_status( $pid ) ) {
			continue;
		}
		$p_title = get_the_title( $pid );
		$p_url   = get_permalink( $pid );
		if ( ! $p_url ) {
			continue;
		}

		$child                   = new WP_Post( new stdClass() );
		$child->ID               = 900000 + $idx;
		$child->db_id            = $child->ID;
		$child->post_type        = 'nav_menu_item';
		$child->post_status      = 'publish';
		$child->menu_item_parent = (string) $shop_id;
		$child->object_id        = (string) $pid;
		$child->object           = 'product';
		$child->type             = 'post_type';
		$child->type_label       = 'Product';
		$child->title            = $p_title;
		$child->url              = $p_url;
		$child->target           = '';
		$child->attr_title       = '';
		$child->description      = '';
		$child->xfn              = '';
		$child->menu_order       = $order_base + $idx;
		$child->current          = ( $current_queried_id === $pid );
		$child->current_item_ancestor = false;
		$child->current_item_parent   = false;
		$child->classes          = array(
			'menu-item',
			'menu-item-type-post_type',
			'menu-item-object-product',
		);
		if ( $child->current ) {
			$child->classes[] = 'current-menu-item';
		}

		$synthetic_children[] = $child;
	}

	if ( empty( $synthetic_children ) ) {
		return $items;
	}

	// Rebuild items list inserting the child products directly after the Shop parent
	$rebuilt = array();
	foreach ( $items as $key => $item ) {
		$rebuilt[] = $item;
		if ( $key === $shop_key ) {
			foreach ( $synthetic_children as $child ) {
				$rebuilt[] = $child;
			}
		}
	}

	return $rebuilt;
}, 25, 2 );

/**
 * Desktop Navigation Walker (Waklert-style pills + 2-column rich product card mega-dropdown)
 */
class Armo_Desktop_Nav_Walker extends Walker_Nav_Menu {
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		if ( 0 === $depth ) {
			$output .= '<div class="armo-submenu-dropdown absolute top-full left-[-80px] pt-2.5 w-[625px] max-w-[92vw] opacity-0 invisible group-hover:opacity-100 group-hover:visible group-focus-within:opacity-100 group-focus-within:visible translate-y-2 group-hover:translate-y-0 group-focus-within:translate-y-0 transition-all duration-200 z-50 pointer-events-none group-hover:pointer-events-auto group-focus-within:pointer-events-auto filter drop-shadow-2xl">';
			$output .= '<div class="rounded-2xl border-2 border-solid border-[#b9cee8] bg-white overflow-hidden shadow-2xl">';

			$heading = armo_menu_option_text( 'menu_dropdown_heading' );
			$badge   = armo_menu_option_text( 'menu_dropdown_badge' );
			if ( '' !== $heading || '' !== $badge ) {
				$output .= '<div class="bg-gradient-to-r from-[#00125E] via-[#073980] to-[#1b4f93] px-4 py-2.5 flex items-center justify-between border-b border-blue-400/20">';
				if ( '' !== $heading ) {
					$output .= '<div class="flex items-center gap-2">';
					$output .= '<span class="flex h-5 w-5 items-center justify-center rounded-lg bg-[#FFD000]/20 border border-[#FFD000]/50 text-[#FFD000] text-xs font-black" aria-hidden="true">&#9733;</span>';
					$output .= '<span class="text-xs font-extrabold uppercase tracking-wider text-white">' . esc_html( $heading ) . '</span></div>';
				}
				if ( '' !== $badge ) {
					$output .= '<span class="text-[11px] font-bold text-[#E1EDFF] bg-white/10 px-2.5 py-0.5 rounded-full border border-white/20">' . esc_html( $badge ) . '</span>';
				}
				$output .= '</div>';
			}

			$output .= '<ul class="sub-menu grid grid-cols-2 gap-2.5 p-3.5 bg-gradient-to-b from-[#f8fafc] to-[#ffffff] m-0 list-none">';
		} else {
			$output .= '<ul class="sub-menu pl-4 space-y-1 list-none">';
		}
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		if ( 0 === $depth ) {
			$output .= '</ul>';

			$note        = armo_menu_option_text( 'menu_dropdown_note' );
			$button_text = armo_menu_option_text( 'menu_dropdown_button_text' );
			$raw_url     = armo_menu_option_text( 'menu_dropdown_button_url' );
			$shop_url    = '' !== $raw_url ? esc_url( $raw_url ) : '';
			$show_button = ( '' !== $button_text && '' !== $shop_url );

			if ( '' !== $note || $show_button ) {
				$output .= '<div class="bg-gradient-to-r from-[#EAF2FF] via-slate-50 to-amber-50/50 px-4 py-3 border-t-2 border-solid border-[#b9cee8]/80 flex items-center justify-between gap-3 text-xs">';
				if ( '' !== $note ) {
					$output .= '<div class="flex items-center gap-1.5 font-bold text-slate-700">';
					$output .= '<svg class="w-4 h-4 text-[#073980] shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
					$output .= '<span>' . esc_html( $note ) . '</span></div>';
				}
				if ( $show_button ) {
					$output .= '<a href="' . $shop_url . '" class="inline-flex items-center gap-1.5 font-extrabold text-[#00125E] hover:text-[#073980] bg-white hover:bg-[#EAF2FF] px-3.5 py-1.5 rounded-full border-2 border-solid border-[#b9cee8] hover:border-[#00125E] shadow-sm transition-all no-underline shrink-0">';
					$output .= '<span>' . esc_html( $button_text ) . '</span>';
					$output .= '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>';
					$output .= '</a>';
				}
				$output .= '</div>';
			}

			$output .= '</div></div>';
		} else {
			$output .= '</ul>';
		}
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes      = empty( $item->classes ) ? array() : (array) $item->classes;
		$has_children = in_array( 'menu-item-has-children', $classes, true );
		$url          = ! empty( $item->url ) ? esc_url( $item->url ) : '#';
		$title        = esc_html( $item->title );

		$is_shop_link   = ( false !== strpos( $url, '/shop' ) );
		$is_shop_active = $is_shop_link && ( ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product' ) && is_product() ) );

		$is_active = in_array( 'current-menu-item', $classes, true )
			|| in_array( 'current-menu-ancestor', $classes, true )
			|| in_array( 'current-page-ancestor', $classes, true )
			|| ! empty( $item->current )
			|| $is_shop_active;

		if ( 0 === $depth ) {
			$li_classes = 'list-none relative group ' . implode( ' ', array_map( 'sanitize_html_class', $classes ) );
			$output    .= '<li class="' . esc_attr( trim( $li_classes ) ) . '">';

			if ( $is_active ) {
				$link_class = 'inline-flex items-center gap-1.5 px-4 py-1.5 text-[15px] xl:text-[16px] font-extrabold rounded-full bg-gradient-to-r from-[#00125E] via-[#073980] to-[#1b4f93] text-white shadow-md border-2 border-solid border-[#FFD000] outline-none no-underline transition-all duration-200';
				$chev_color = 'text-[#FFD000]';
			} else {
				$link_class = 'inline-flex items-center gap-1.5 px-4 py-1.5 text-[15px] xl:text-[16px] font-bold rounded-full text-slate-700 hover:text-[#00125E] hover:bg-[#EAF2FF] border-2 border-solid border-transparent hover:border-[#b9cee8] outline-none no-underline transition-all duration-200 hover:-translate-y-0.5';
				$chev_color = 'text-slate-400 group-hover:text-[#00125E]';
			}

			$chevron = '';
			if ( $has_children ) {
				$chevron = '<svg class="w-4 h-4 shrink-0 transition-transform duration-200 group-hover:rotate-180 group-focus-within:rotate-180 ' . esc_attr( $chev_color ) . '" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>';
			}

			$output .= '<a href="' . $url . '" class="' . esc_attr( $link_class ) . '"' . ( $has_children ? ' aria-haspopup="true"' : '' ) . '>';
			$output .= '<span>' . $title . '</span>' . $chevron;
			$output .= '</a>';
		} else {
			$meta    = armo_get_product_menu_meta( $title, $url, $item->object_id );
			$img_url = armo_get_product_menu_image( $title, $url, $item->object_id );

			$output .= '<li class="list-none">';
			$output .= '<a href="' . $url . '" class="group/pcard flex items-center gap-3 p-2.5 rounded-xl border-2 border-solid border-[#d6e4f7] hover:border-[#00125E] bg-white hover:bg-[#EAF2FF]/70 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md no-underline">';

			$output .= '<div class="w-12 h-12 rounded-xl bg-white border-2 border-solid border-[#d6e4f7] p-1 flex items-center justify-center shrink-0 group-hover/pcard:scale-105 group-hover/pcard:border-[#00125E] group-hover/pcard:shadow-sm transition-all overflow-hidden">';
			if ( $img_url ) {
				$output .= '<img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( $title ) . '" class="w-full h-full object-contain transition-transform duration-300 group-hover/pcard:scale-110" loading="lazy" />';
			} else {
				$output .= '<svg class="w-5 h-5 text-[#073980]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>';
			}
			$output .= '</div>';

			$output .= '<div class="min-w-0 flex-1">';
			$output .= '<div class="flex items-center justify-between gap-1.5">';
			$output .= '<span class="block min-w-0 text-[13px] font-extrabold leading-snug text-[#00125E] group-hover/pcard:text-[#073980]">' . $title . '</span>';
			if ( ! empty( $meta['is_best_seller'] ) ) {
				$output .= '<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-amber-50 text-amber-900 border border-amber-300/80 shrink-0 text-[11px] font-bold leading-none">' . esc_html( $meta['badge'] ) . '</span>';
			}
			$output .= '</div>';

			$review_html = armo_render_nav_review_summary( $meta );
			$output     .= '<div class="mt-1 flex items-center justify-between gap-2">';
			$output     .= $review_html;
			$output     .= '<span class="ml-auto text-[11px] font-bold text-slate-400 group-hover/pcard:text-[#00125E] group-hover/pcard:translate-x-0.5 transition-all shrink-0" aria-hidden="true">&rarr;</span>';
			$output     .= '</div>';
			$output     .= '</div>';

			$output .= '</a>';
			$output .= '</li>';
		}
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= '</li>';
	}
}

/**
 * Mobile Navigation Walker (Waklert-style left slide-out drawer with submenu accordion & product cards)
 */
class Armo_Mobile_Nav_Walker extends Walker_Nav_Menu {
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="sub-menu is-open pl-2 pr-1 pt-2 pb-2.5 space-y-2 list-none m-0">';
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes      = empty( $item->classes ) ? array() : (array) $item->classes;
		$has_children = in_array( 'menu-item-has-children', $classes, true );
		$url          = ! empty( $item->url ) ? esc_url( $item->url ) : '#';
		$title        = esc_html( $item->title );

		$is_shop_link   = ( false !== strpos( $url, '/shop' ) );
		$is_shop_active = $is_shop_link && ( ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product' ) && is_product() ) );

		$is_active = in_array( 'current-menu-item', $classes, true )
			|| in_array( 'current-menu-ancestor', $classes, true )
			|| in_array( 'current-page-ancestor', $classes, true )
			|| ! empty( $item->current )
			|| $is_shop_active;

		if ( 0 === $depth ) {
			$li_classes = 'list-none w-full py-1.5 ' . implode( ' ', array_map( 'sanitize_html_class', $classes ) );
			$output    .= '<li class="' . esc_attr( trim( $li_classes ) ) . '">';
			$output    .= '<div class="flex items-center justify-between gap-1.5 w-full">';

			if ( $is_active ) {
				$link_class = 'flex-1 flex items-center gap-2.5 px-4 py-3 rounded-2xl bg-gradient-to-r from-[#00125E] to-[#1b4f93] text-white font-extrabold text-[15px] border-2 border-solid border-[#FFD000] shadow-sm no-underline';
			} else {
				$link_class = 'flex-1 flex items-center gap-2 px-4 py-3 rounded-2xl text-slate-800 hover:text-[#00125E] hover:bg-[#EAF2FF] font-bold text-[15px] border-2 border-solid border-transparent hover:border-[#b9cee8] transition-all no-underline';
			}

			$output .= '<a href="' . $url . '" class="' . esc_attr( $link_class ) . '">';
			$output .= '<span>' . $title . '</span>';
			$output .= '</a>';

			if ( $has_children ) {
				$output .= '<button type="button" class="mobile-submenu-toggle is-active flex items-center justify-center w-11 h-11 rounded-2xl bg-white border-2 border-solid border-[#b9cee8] text-[#00125E] hover:bg-[#EAF2FF] transition-colors shrink-0" aria-expanded="true" aria-label="Toggle submenu">';
				$output .= '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>';
				$output .= '</button>';
			}

			$output .= '</div>';
		} else {
			$meta    = armo_get_product_menu_meta( $title, $url, $item->object_id );
			$img_url = armo_get_product_menu_image( $title, $url, $item->object_id );

			$output .= '<li class="list-none w-full">';
			$output .= '<a href="' . $url . '" class="flex items-center gap-2.5 p-2.5 rounded-xl border-2 border-solid border-[#d6e4f7] hover:border-[#00125E] bg-white transition-all no-underline">';

			$output .= '<div class="w-11 h-11 rounded-xl bg-white border-2 border-solid border-[#d6e4f7] p-1 flex items-center justify-center shrink-0 overflow-hidden">';
			if ( $img_url ) {
				$output .= '<img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( $title ) . '" class="w-full h-full object-contain" loading="lazy" />';
			} else {
				$output .= '<svg class="w-5 h-5 text-[#073980]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>';
			}
			$output .= '</div>';

			$output .= '<div class="min-w-0 flex-1">';
			$output .= '<div class="flex items-center justify-between gap-1">';
			$output .= '<span class="text-xs font-bold text-[#00125E] truncate">' . $title . '</span>';
			if ( ! empty( $meta['is_best_seller'] ) ) {
				$output .= '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-900 border border-amber-300/80 shrink-0 text-[11px] font-bold leading-none">' . esc_html( $meta['badge'] ) . '</span>';
			}
			$output .= '</div>';
			$review_html = armo_render_nav_review_summary( $meta );
			if ( '' !== $review_html ) {
				$output .= '<div class="mt-1 flex items-center">' . $review_html . '</div>';
			}
			$output .= '</div>';

			$output .= '</a>';
			$output .= '</li>';
		}
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= '</li>';
	}
}
