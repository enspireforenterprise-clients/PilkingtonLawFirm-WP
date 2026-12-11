<?php
/**
 * Plugin Name: Pilkington Broadcast Hero Pilot
 * Description: Preserves the local About Us hero section for the staging pilot.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the offset and length of the unique fullwidth hero section.
 *
 * @return array|WP_Error
 */
function pilkington_broadcast_hero_section( $content ) {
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
				$open['length'] = $tag[1] + strlen( $tag[0] ) - $open['start'];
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
		'offset' => $hero['start'],
		'length' => $hero['length'],
	);
}

/**
 * Replace the incoming hero section with the existing child's section.
 *
 * @return string|WP_Error
 */
function pilkington_broadcast_preserve_hero_section( $incoming, $child ) {
	$source_section = pilkington_broadcast_hero_section( $incoming );
	if ( is_wp_error( $source_section ) ) {
		return $source_section;
	}
	$child_section = pilkington_broadcast_hero_section( $child );
	if ( is_wp_error( $child_section ) ) {
		return $child_section;
	}
	$section = substr( $child, $child_section['offset'], $child_section['length'] );
	return substr_replace( $incoming, $section, $source_section['offset'], $source_section['length'] );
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

function pilkington_broadcast_hero_log( $message ) {
	$message = 'Pilkington Broadcast hero pilot: ' . $message;
	error_log( $message );

	$log_path = defined( 'PILKINGTON_BROADCAST_HERO_LOG' )
		? PILKINGTON_BROADCAST_HERO_LOG
		: WP_CONTENT_DIR . '/themes/divi-child/efe-logs/broadcast-hero.log';
	if ( ! is_string( $log_path ) || '' === $log_path ) {
		error_log( 'Pilkington Broadcast hero pilot: dedicated log path is invalid.' );
		return;
	}
	$directory = dirname( $log_path );
	if ( ! is_dir( $directory ) && ! wp_mkdir_p( $directory ) ) {
		error_log( 'Pilkington Broadcast hero pilot: unable to create the dedicated log directory.' );
		return;
	}

	$entry = '[' . gmdate( 'c' ) . '] ' . $message . PHP_EOL;
	if ( strlen( $entry ) !== @file_put_contents( $log_path, $entry, FILE_APPEND | LOCK_EX ) ) {
		error_log( 'Pilkington Broadcast hero pilot: unable to write to the dedicated log file.' );
	}
}

function pilkington_broadcast_hero_log_activity( $bcd, $message ) {
	pilkington_broadcast_hero_log( sprintf(
		'parent site %d, parent page %d, child site %d: %s',
		(int) $bcd->parent_blog_id,
		(int) $bcd->post->ID,
		(int) $bcd->current_child_blog_id,
		$message
	) );
}

function pilkington_broadcast_hero_skip( $action, $reason ) {
	$action->broadcast_here = false;
	pilkington_broadcast_hero_log_activity( $action->broadcasting_data, sprintf(
		'skipped before update: %s',
		$reason
	) );
}

function pilkington_broadcast_hero_before_update( $action ) {
	$bcd = $action->broadcasting_data;
	if ( ! $action->broadcast_here || ! pilkington_broadcast_hero_pilot_applies( $bcd ) ) {
		return;
	}
	pilkington_broadcast_hero_log_activity( $bcd, 'starting hero protection preflight.' );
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

	$content = pilkington_broadcast_preserve_hero_section( $bcd->new_post->post_content, $child->post_content );
	if ( is_wp_error( $content ) ) {
		pilkington_broadcast_hero_skip( $action, $content->get_error_message() );
		return;
	}
	$bcd->new_post->post_content = $content;
	pilkington_broadcast_hero_log_activity( $bcd, sprintf(
		'preflight passed; local hero section inserted into incoming content for child page %d; update not yet confirmed.',
		(int) $child->ID
	) );
}
add_action( 'threewp_broadcast_broadcasting_after_switch_to_blog', 'pilkington_broadcast_hero_before_update', PHP_INT_MAX );

function pilkington_broadcast_hero_after_parsing( $action ) {
	$bcd = $action->broadcasting_data;
	if ( ! pilkington_broadcast_hero_pilot_applies( $bcd ) ) {
		return;
	}
	if ( empty( $bcd->existing_child_post ) ) {
		pilkington_broadcast_hero_log_activity( $bcd, 'broadcast stopped after first update: original child page was unavailable.' );
		wp_die( 'Broadcast stopped: the original child page was unavailable for hero protection.' );
	}

	$content = pilkington_broadcast_preserve_hero_section( $bcd->modified_post->post_content, $bcd->existing_child_post->post_content );
	if ( is_wp_error( $content ) ) {
		pilkington_broadcast_hero_log_activity( $bcd, 'broadcast stopped after first update: ' . $content->get_error_message() );
		wp_die( 'Broadcast stopped: the local hero section could not be safely preserved after content parsing.' );
	}
	$bcd->modified_post->post_content = $content;
	pilkington_broadcast_hero_log_activity( $bcd, sprintf(
		'local hero section inserted into parsed content for child page %d; final save not yet confirmed.',
		(int) $bcd->existing_child_post->ID
	) );
}
add_action( 'threewp_broadcast_broadcasting_modify_post', 'pilkington_broadcast_hero_after_parsing', PHP_INT_MAX );

function pilkington_broadcast_hero_link_plan() {
	if ( ! is_multisite() || ! function_exists( 'ThreeWP_Broadcast' ) ) {
		return new WP_Error( 'link_unavailable', 'WordPress multisite and Broadcast must be active.' );
	}

	$parent_site_id = (int) get_main_site_id();
	if ( 'https://stg-pilkington.globenetix.com/' !== trailingslashit( get_home_url( $parent_site_id, '/' ) ) ) {
		return new WP_Error( 'link_wrong_network', 'This tool is restricted to the corporate staging network.' );
	}

	$site_ids = array( $parent_site_id );
	foreach ( array( '/barrie-on/' => 7, '/london-on/' => 22 ) as $path => $expected_site_id ) {
		$matches = get_sites( array(
			'network_id' => get_current_network_id(),
			'domain'     => 'stg-pilkington.globenetix.com',
			'path'       => $path,
			'number'     => 2,
			'fields'     => 'ids',
		) );
		if ( 1 !== count( $matches ) || $expected_site_id !== (int) $matches[0]
			|| 'https://stg-pilkington.globenetix.com' . $path !== trailingslashit( get_home_url( $matches[0], '/' ) ) ) {
			return new WP_Error( 'link_site_missing', 'Staging site ' . $path . ' did not match expected site ID ' . $expected_site_id . '.' );
		}
		$site_ids[] = (int) $matches[0];
	}

	$page_ids = array();
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );
		try {
			$page = get_page_by_path( 'about-us', OBJECT, 'page' );
		} finally {
			restore_current_blog();
		}
		if ( ! $page || 'page' !== $page->post_type || 'about-us' !== $page->post_name || 0 !== (int) $page->post_parent || 'trash' === $page->post_status ) {
			return new WP_Error( 'link_page_missing', 'Could not identify the top-level About Us page on site ' . $site_id . '.' );
		}
		$page_ids[ $site_id ] = (int) $page->ID;
	}

	$parent_page_id = $page_ids[ $parent_site_id ];
	$parent = ThreeWP_Broadcast()->api()->linking( $parent_site_id, $parent_page_id );
	if ( false !== $parent->parent() ) {
		return new WP_Error( 'link_parent_conflict', 'The corporate About Us page is already a Broadcast child. No links were changed.' );
	}
	$existing = $parent->children();
	$targets = array();
	foreach ( array_slice( $site_ids, 1 ) as $site_id ) {
		$page_id = $page_ids[ $site_id ];
		$child = ThreeWP_Broadcast()->api()->linking( $site_id, $page_id );
		$child_parent = $child->parent();
		$parent_has_child = array_key_exists( $site_id, $existing );
		$already_linked = $parent_has_child && (int) $existing[ $site_id ] === $page_id
			&& is_array( $child_parent ) && isset( $child_parent['blog_id'], $child_parent['post_id'] )
			&& $parent_site_id === (int) $child_parent['blog_id'] && $parent_page_id === (int) $child_parent['post_id'];
		if ( ! $already_linked && ( $parent_has_child || false !== $child_parent || $child->children() ) ) {
			return new WP_Error( 'link_child_conflict', 'Conflicting or incomplete Broadcast links exist on site ' . $site_id . '. No links were changed; inspect them before continuing.' );
		}
		$targets[ $site_id ] = array( 'page_id' => $page_id, 'linked' => $already_linked );
	}

	return array(
		'parent_site_id' => $parent_site_id,
		'parent_page_id' => $parent_page_id,
		'targets'        => $targets,
		'existing'       => $existing,
	);
}

function pilkington_broadcast_hero_link_pages() {
	$plan = pilkington_broadcast_hero_link_plan();
	if ( is_wp_error( $plan ) ) {
		return $plan;
	}

	foreach ( $plan['targets'] as $site_id => $target ) {
		if ( $target['linked'] ) {
			continue;
		}
		$context = (object) array(
			'parent_blog_id'         => $plan['parent_site_id'],
			'post'                   => (object) array( 'ID' => $plan['parent_page_id'] ),
			'current_child_blog_id'  => $site_id,
		);
		pilkington_broadcast_hero_log_activity( $context, 'linking existing About Us child page ' . $target['page_id'] . '.' );
		$parent = ThreeWP_Broadcast()->api()->linking( $plan['parent_site_id'], $plan['parent_page_id'] );
		$parent->link( $site_id, $target['page_id'] );

		$parent = ThreeWP_Broadcast()->api()->linking( $plan['parent_site_id'], $plan['parent_page_id'] );
		$children = $parent->children();
		$child = ThreeWP_Broadcast()->api()->linking( $site_id, $target['page_id'] );
		$child_parent = $child->parent();
		if ( ! isset( $children[ $site_id ] ) || (int) $children[ $site_id ] !== $target['page_id']
			|| ! is_array( $child_parent ) || ! isset( $child_parent['blog_id'], $child_parent['post_id'] )
			|| (int) $child_parent['blog_id'] !== $plan['parent_site_id'] || (int) $child_parent['post_id'] !== $plan['parent_page_id'] ) {
			pilkington_broadcast_hero_log_activity( $context, 'link verification failed for child page ' . $target['page_id'] . '.' );
			return new WP_Error( 'link_verification_failed', 'Link verification failed on site ' . $site_id . '. Some links may have changed; inspect both sides before retrying.' );
		}
		pilkington_broadcast_hero_log_activity( $context, 'Broadcast reported the link for child page ' . $target['page_id'] . '; confirm persistence on a fresh request.' );
	}
	return true;
}

function pilkington_broadcast_hero_link_admin_menu() {
	if ( is_multisite() && 'https://stg-pilkington.globenetix.com/' === trailingslashit( get_home_url( get_main_site_id(), '/' ) ) ) {
		add_submenu_page( 'settings.php', 'Broadcast Hero Pilot Links', 'Broadcast Hero Pilot Links', 'manage_network_options', 'pilkington-hero-pilot-links', 'pilkington_broadcast_hero_link_admin_page' );
	}
}
add_action( 'network_admin_menu', 'pilkington_broadcast_hero_link_admin_menu' );

function pilkington_broadcast_hero_link_admin_page() {
	if ( ! current_user_can( 'manage_network_options' ) ) {
		wp_die( 'You are not allowed to manage network settings.' );
	}

	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		check_admin_referer( 'pilkington_hero_pilot_link_pages' );
		$result = pilkington_broadcast_hero_link_pages();
		if ( is_wp_error( $result ) ) {
			echo '<div class="wrap"><h1>Broadcast Hero Pilot Links</h1><div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div></div>';
			return;
		}
		$url = network_admin_url( 'settings.php?page=pilkington-hero-pilot-links' );
		echo '<div class="wrap"><h1>Broadcast Hero Pilot Links</h1><p>Link requests submitted; no pages were broadcast. <a href="' . esc_url( $url ) . '">Reload to verify both links</a> before continuing.</p></div>';
		return;
	}

	echo '<div class="wrap"><h1>Broadcast Hero Pilot Links</h1>';
	$plan = pilkington_broadcast_hero_link_plan();
	if ( is_wp_error( $plan ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $plan->get_error_message() ) . '</p></div></div>';
		return;
	}
	echo '<p>Corporate site ' . esc_html( $plan['parent_site_id'] ) . ', About Us page ' . esc_html( $plan['parent_page_id'] ) . '.</p><ul>';
	$pending = false;
	foreach ( $plan['targets'] as $site_id => $target ) {
		echo '<li>Site ' . esc_html( $site_id ) . ', About Us page ' . esc_html( $target['page_id'] ) . ': ' . ( $target['linked'] ? 'already linked' : 'not yet linked' ) . '.</li>';
		$pending = $pending || ! $target['linked'];
	}
	echo '</ul><p>Other existing corporate links are not changed. Check the Broadcast destination list before publishing; other locations are not protected by this pilot.</p>';
	if ( $pending ) {
		echo '<form method="post">';
		wp_nonce_field( 'pilkington_hero_pilot_link_pages' );
		submit_button( 'Link Barrie and London About Us pages' );
		echo '</form>';
	}
	echo '</div>';
}
