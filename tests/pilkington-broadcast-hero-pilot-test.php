<?php

define( 'ABSPATH', __DIR__ );

class WP_Error {
	private $message;

	public function __construct( $code, $message ) {
		$this->message = $message;
	}

	public function get_error_message() {
		return $this->message;
	}
}

function is_wp_error( $value ) {
	return $value instanceof WP_Error;
}

function add_action( $hook, $callback, $priority ) {
	$GLOBALS['test_hooks'][ $hook ] = array( $callback, $priority );
}

function shortcode_parse_atts( $text ) {
	preg_match_all( '/([\w-]+)\s*=\s*(["\'])(.*?)\2/s', $text, $matches, PREG_SET_ORDER );
	$attributes = array();
	foreach ( $matches as $match ) {
		$attributes[ strtolower( $match[1] ) ] = $match[3];
	}
	return $attributes;
}

function wp_parse_url( $url ) {
	return parse_url( $url );
}

function trailingslashit( $value ) {
	return rtrim( $value, '/\\' ) . '/';
}

function get_home_url( $blog_id, $path ) {
	return $GLOBALS['test_homes'][ $blog_id ];
}

function home_url( $path ) {
	return $GLOBALS['test_child_home'];
}

function get_post( $id ) {
	return isset( $GLOBALS['test_posts'][ $id ] ) ? $GLOBALS['test_posts'][ $id ] : null;
}

function wp_die( $message ) {
	throw new RuntimeException( $message );
}

class Test_Links {
	public $child_id = 42;
	public $linked = true;

	public function has_linked_child_on_this_blog() {
		return $this->linked;
	}

	public function get_linked_child_on_this_blog() {
		return $this->child_id;
	}
}

class Test_Broadcast {
	public $links;

	public function get_post_broadcast_data( $blog_id, $post_id ) {
		return $this->links;
	}
}

function ThreeWP_Broadcast() {
	return $GLOBALS['test_broadcast'];
}

require dirname( __DIR__ ) . '/mu-plugins/pilkington-broadcast-hero-pilot.php';

function check( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

function hero( $image, $text = 'Shared text' ) {
	return '[et_pb_section fullwidth="on" background_image="' . $image . '"]'
		. '[et_pb_fullwidth_header title="About Us"][/et_pb_fullwidth_header][/et_pb_section]'
		. '[et_pb_section][et_pb_text]' . $text . '[/et_pb_text][/et_pb_section]';
}

function pilot_action( $child_home = 'https://stg-pilkington.globenetix.com/barrie-on/' ) {
	$GLOBALS['test_homes'] = array( 1 => 'https://stg-pilkington.globenetix.com/' );
	$GLOBALS['test_child_home'] = $child_home;
	$GLOBALS['test_posts'] = array(
		42 => (object) array(
			'ID' => 42,
			'post_type' => 'page',
			'post_name' => 'about-us',
			'post_parent' => 0,
			'post_content' => hero( 'https://stg-pilkington.globenetix.com/barrie-on/local.webp', 'Local old copy' ),
		),
	);
	$GLOBALS['test_broadcast'] = new Test_Broadcast();
	$GLOBALS['test_broadcast']->links = new Test_Links();
	$parent = (object) array( 'ID' => 10, 'post_type' => 'page', 'post_name' => 'about-us', 'post_parent' => 0 );
	$bcd = (object) array(
		'post' => $parent,
		'new_post' => (object) array( 'post_content' => hero( 'https://stg-pilkington.globenetix.com/corp.jpg', 'Updated roster' ) ),
		'parent_blog_id' => 1,
		'current_child_blog_id' => 7,
		'link' => true,
		'delete_attachments' => false,
	);
	return (object) array( 'broadcast_here' => true, 'broadcasting_data' => $bcd );
}

$parent = hero( 'https://stg-pilkington.globenetix.com/corp.jpg', 'Updated roster' );
$child = hero( 'https://stg-pilkington.globenetix.com/barrie-on/local.webp', 'Old roster' );
$result = pilkington_broadcast_preserve_hero_image( $parent, $child );
check( $result === hero( 'https://stg-pilkington.globenetix.com/barrie-on/local.webp', 'Updated roster' ), 'Only the background image should be preserved.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_image( $parent . $parent, $child ) ), 'Multiple heroes must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_image( $parent, str_replace( 'fullwidth="on"', '', $child ) ) ), 'Missing hero must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_image( $parent, str_replace( 'https://stg-pilkington.globenetix.com/barrie-on/local.webp', '@ET-DC@dynamic', $child ) ) ), 'Dynamic image values must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_image( $parent, str_replace( '[/et_pb_section]', '', $child ) ) ), 'Unbalanced sections must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_image( $parent, str_replace( 'background_image=', 'other_image=', $child ) ) ), 'A missing hero image must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_image( $parent, str_replace( 'fullwidth="on"', 'fullwidth="on" background_image="https://example.com/duplicate.jpg"', $child ) ) ), 'Duplicate hero images must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_image( $parent, str_replace( 'fullwidth="on"', 'fullwidth="on" background_image=unquoted', $child ) ) ), 'Mixed quoted and unquoted image attributes must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_image( $parent, str_replace( '[/et_pb_fullwidth_header]', '[/et_pb_fullwidth_header][et_pb_fullwidth_header title="Another"][/et_pb_fullwidth_header]', $child ) ) ), 'Multiple headers in one section must be rejected.' );

foreach ( array( 'barrie-on', 'london-on' ) as $site ) {
	$action = pilot_action( 'https://stg-pilkington.globenetix.com/' . $site . '/' );
	pilkington_broadcast_hero_before_update( $action );
	check( $action->broadcast_here, 'A valid pilot child should not be skipped.' );
	check( false !== strpos( $action->broadcasting_data->new_post->post_content, 'barrie-on/local.webp' ), 'The first update must contain the local image.' );
	check( false !== strpos( $action->broadcasting_data->new_post->post_content, 'Updated roster' ), 'The corporate roster must still update.' );

	$action->broadcasting_data->existing_child_post = $GLOBALS['test_posts'][42];
	$action->broadcasting_data->modified_post = (object) array( 'post_content' => $parent );
	pilkington_broadcast_hero_after_parsing( $action );
	check( false !== strpos( $action->broadcasting_data->modified_post->post_content, 'barrie-on/local.webp' ), 'The local image must survive Broadcast content parsing.' );
}

$action = pilot_action();
$action->broadcasting_data->delete_attachments = true;
$before = $action->broadcasting_data->new_post->post_content;
pilkington_broadcast_hero_before_update( $action );
check( ! $action->broadcast_here && $before === $action->broadcasting_data->new_post->post_content, 'Unsafe attachment handling must skip before any update.' );

$action = pilot_action();
$GLOBALS['test_broadcast']->links->linked = false;
pilkington_broadcast_hero_before_update( $action );
check( ! $action->broadcast_here, 'Unlinked destination must be skipped.' );

$action = pilot_action();
$GLOBALS['test_posts'][42]->post_content = $child . $child;
pilkington_broadcast_hero_before_update( $action );
check( ! $action->broadcast_here, 'Ambiguous destination hero must skip the update.' );

$action = pilot_action();
$action->broadcasting_data->existing_child_post = $GLOBALS['test_posts'][42];
$action->broadcasting_data->modified_post = (object) array( 'post_content' => 'No Divi hero remains after parsing.' );
try {
	pilkington_broadcast_hero_after_parsing( $action );
	throw new RuntimeException( 'A missing parsed hero must stop the broadcast.' );
} catch ( RuntimeException $error ) {
	check( false !== strpos( $error->getMessage(), 'Broadcast stopped:' ), 'Parsing failures must be surfaced.' );
}

foreach ( array( 'https://pilkingtonimmigration.com/barrie-on/', 'https://stg-pilkington.globenetix.com/toronto-on/' ) as $home ) {
	$action = pilot_action( $home );
	$before = $action->broadcasting_data->new_post->post_content;
	pilkington_broadcast_hero_before_update( $action );
	check( $action->broadcast_here && $before === $action->broadcasting_data->new_post->post_content, 'Non-pilot sites must be unaffected.' );
}

$action = pilot_action();
$action->broadcasting_data->post->post_name = 'services';
$before = $action->broadcasting_data->new_post->post_content;
pilkington_broadcast_hero_before_update( $action );
check( $action->broadcast_here && $before === $action->broadcasting_data->new_post->post_content, 'Other pages must be unaffected.' );

check( PHP_INT_MAX === $GLOBALS['test_hooks']['threewp_broadcast_broadcasting_after_switch_to_blog'][1], 'Preflight hook must run late.' );
check( PHP_INT_MAX === $GLOBALS['test_hooks']['threewp_broadcast_broadcasting_modify_post'][1], 'Final protection hook must run late.' );

echo "Hero pilot tests passed.\n";
