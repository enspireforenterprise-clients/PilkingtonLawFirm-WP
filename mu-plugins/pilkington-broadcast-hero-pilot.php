<?php
/**
 * Plugin Name: Pilkington Broadcast Hero Pilot
 * Description: Preserves the local About Us hero image for the staging pilot.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the offset and length of the image value in the unique fullwidth hero.
 *
 * @return array|WP_Error
 */
function pilkington_broadcast_hero_image( $content ) {
	$section_pattern = '~(?<!\[)\[(/?)et_pb_section\b((?:[^\]"\']|"[^"]*"|\'[^\']*\')*)\](?!\])~i';
	$count = preg_match_all( $section_pattern, $content, $tags, PREG_OFFSET_CAPTURE );
	if ( false === $count ) {
		return new WP_Error( 'hero_parse_error', 'Unable to parse Divi sections.' );
	}

	$open = null;
	$heroes = array();
	foreach ( $tags[0] as $index => $tag ) {
		$closing = '/' === $tags[1][ $index ][0];
		if ( ! $closing ) {
			if ( null !== $open ) {
				return new WP_Error( 'hero_nested_sections', 'Nested Divi sections are not supported.' );
			}
			$open = array(
				'tag'   => $tag[0],
				'start' => $tag[1],
				'attrs' => $tags[2][ $index ][0],
			);
			continue;
		}

		if ( null === $open ) {
			return new WP_Error( 'hero_unbalanced_sections', 'Divi section tags are unbalanced.' );
		}

		$attrs = shortcode_parse_atts( $open['attrs'] );
		$body_start = $open['start'] + strlen( $open['tag'] );
		$body = substr( $content, $body_start, $tag[1] - $body_start );
		if ( is_array( $attrs ) && isset( $attrs['fullwidth'] ) && 'on' === $attrs['fullwidth'] ) {
			$headers = preg_match_all( '~(?<!\[)\[et_pb_fullwidth_header(?:\s|\])~i', $body );
			if ( false === $headers || $headers > 1 ) {
				return new WP_Error( 'hero_ambiguous_headers', 'The fullwidth section contains multiple headers.' );
			}
			if ( 1 === $headers ) {
				$heroes[] = $open;
			}
		}
		$open = null;
	}

	if ( null !== $open ) {
		return new WP_Error( 'hero_unbalanced_sections', 'Divi section tags are unbalanced.' );
	}
	if ( 1 !== count( $heroes ) ) {
		return new WP_Error( 'hero_ambiguous', 'Expected exactly one fullwidth header section.' );
	}

	$hero = $heroes[0];
	if ( 1 !== preg_match_all( '~(?:^|\s)background_image\s*=~i', $hero['attrs'] ) ) {
		return new WP_Error( 'hero_image_missing', 'Expected one background image attribute on the hero section.' );
	}
	$image_count = preg_match_all(
		'~(?:^|\s)background_image\s*=\s*(["\'])(.*?)\1~is',
		$hero['tag'],
		$images,
		PREG_OFFSET_CAPTURE
	);
	if ( 1 !== $image_count || '' === $images[2][0][0] ) {
		return new WP_Error( 'hero_image_missing', 'Expected one literal background image on the hero section.' );
	}

	$image = $images[2][0][0];
	$parts = wp_parse_url( html_entity_decode( $image, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] )
		|| ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
		return new WP_Error( 'hero_image_dynamic', 'The hero image is not a literal HTTP image URL.' );
	}

	return array(
		'value'  => $image,
		'quote'  => $images[1][0][0],
		'offset' => $hero['start'] + $images[2][0][1],
		'length' => strlen( $image ),
	);
}

/**
 * Replace only the hero image value while preserving the incoming layout.
 *
 * @return string|WP_Error
 */
function pilkington_broadcast_preserve_hero_image( $incoming, $child ) {
	$source_image = pilkington_broadcast_hero_image( $incoming );
	if ( is_wp_error( $source_image ) ) {
		return $source_image;
	}
	$child_image = pilkington_broadcast_hero_image( $child );
	if ( is_wp_error( $child_image ) ) {
		return $child_image;
	}
	if ( false !== strpos( $child_image['value'], $source_image['quote'] ) ) {
		return new WP_Error( 'hero_image_quote', 'The child image URL cannot safely use the incoming attribute quote.' );
	}

	return substr_replace( $incoming, $child_image['value'], $source_image['offset'], $source_image['length'] );
}

function pilkington_broadcast_hero_pilot_applies( $bcd ) {
	if ( empty( $bcd->post ) || 'page' !== $bcd->post->post_type
		|| 'about-us' !== $bcd->post->post_name || 0 !== (int) $bcd->post->post_parent ) {
		return false;
	}

	$parent = wp_parse_url( get_home_url( $bcd->parent_blog_id, '/' ) );
	$child = wp_parse_url( home_url( '/' ) );
	if ( ! is_array( $parent ) || ! is_array( $child ) ) {
		return false;
	}

	return isset( $parent['scheme'], $parent['host'], $child['scheme'], $child['host'] )
		&& 'https' === strtolower( $parent['scheme'] )
		&& 'https' === strtolower( $child['scheme'] )
		&& 'stg-pilkington.globenetix.com' === strtolower( $parent['host'] )
		&& 'stg-pilkington.globenetix.com' === strtolower( $child['host'] )
		&& '/' === trailingslashit( isset( $parent['path'] ) ? $parent['path'] : '/' )
		&& in_array( trailingslashit( isset( $child['path'] ) ? $child['path'] : '/' ), array( '/barrie-on/', '/london-on/' ), true );
}

function pilkington_broadcast_hero_skip( $action, $reason ) {
	$action->broadcast_here = false;
	error_log( sprintf(
		'Pilkington Broadcast hero pilot: skipped child site %d for parent page %d: %s',
		(int) $action->broadcasting_data->current_child_blog_id,
		(int) $action->broadcasting_data->post->ID,
		$reason
	) );
}

function pilkington_broadcast_hero_before_update( $action ) {
	$bcd = $action->broadcasting_data;
	if ( ! $action->broadcast_here || ! pilkington_broadcast_hero_pilot_applies( $bcd ) ) {
		return;
	}
	if ( ! $bcd->link || $bcd->delete_attachments ) {
		pilkington_broadcast_hero_skip( $action, 'A linked page and the Broadcast keep-attachments setting are required.' );
		return;
	}

	$links = ThreeWP_Broadcast()->get_post_broadcast_data( $bcd->parent_blog_id, $bcd->post->ID );
	if ( ! $links || ! $links->has_linked_child_on_this_blog() ) {
		pilkington_broadcast_hero_skip( $action, 'No existing linked child page was found.' );
		return;
	}
	$child = get_post( $links->get_linked_child_on_this_blog() );
	if ( ! $child || 'page' !== $child->post_type || 'about-us' !== $child->post_name || 0 !== (int) $child->post_parent ) {
		pilkington_broadcast_hero_skip( $action, 'The linked child is not the expected top-level About Us page.' );
		return;
	}

	$content = pilkington_broadcast_preserve_hero_image( $bcd->new_post->post_content, $child->post_content );
	if ( is_wp_error( $content ) ) {
		pilkington_broadcast_hero_skip( $action, $content->get_error_message() );
		return;
	}
	$bcd->new_post->post_content = $content;
}
add_action( 'threewp_broadcast_broadcasting_after_switch_to_blog', 'pilkington_broadcast_hero_before_update', PHP_INT_MAX );

function pilkington_broadcast_hero_after_parsing( $action ) {
	$bcd = $action->broadcasting_data;
	if ( ! pilkington_broadcast_hero_pilot_applies( $bcd ) ) {
		return;
	}
	if ( empty( $bcd->existing_child_post ) ) {
		error_log( 'Pilkington Broadcast hero pilot: missing original child page after update.' );
		wp_die( 'Broadcast stopped: the original child page was unavailable for hero protection.' );
	}

	$content = pilkington_broadcast_preserve_hero_image( $bcd->modified_post->post_content, $bcd->existing_child_post->post_content );
	if ( is_wp_error( $content ) ) {
		error_log( 'Pilkington Broadcast hero pilot: ' . $content->get_error_message() );
		wp_die( 'Broadcast stopped: the local hero image could not be safely preserved after content parsing.' );
	}
	$bcd->modified_post->post_content = $content;
}
add_action( 'threewp_broadcast_broadcasting_modify_post', 'pilkington_broadcast_hero_after_parsing', PHP_INT_MAX );
