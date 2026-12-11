<?php

define( 'ABSPATH', __DIR__ );
define( 'OBJECT', 'OBJECT' );
$test_content_dir = tempnam( sys_get_temp_dir(), 'pilkington-hero-' );
if ( false === $test_content_dir || ! unlink( $test_content_dir ) || ! mkdir( $test_content_dir ) ) {
	throw new RuntimeException( 'Unable to create the test content directory.' );
}
define( 'WP_CONTENT_DIR', $test_content_dir );
$test_log_dir = $test_content_dir . '/themes/divi-child/efe-logs';
$test_log = $test_log_dir . '/broadcast-hero.log';
register_shutdown_function( function () use ( $test_content_dir, $test_log_dir, $test_log ) {
	if ( is_file( $test_log ) ) {
		unlink( $test_log );
	}
	if ( is_dir( $test_log ) ) {
		rmdir( $test_log );
	}
	if ( is_file( $test_log_dir ) ) {
		unlink( $test_log_dir );
	}
	foreach ( array( $test_log_dir, dirname( $test_log_dir ), dirname( dirname( $test_log_dir ) ), $test_content_dir ) as $directory ) {
		if ( is_dir( $directory ) ) {
			rmdir( $directory );
		}
	}
} );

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

function add_action( $hook, $callback, $priority = 10 ) {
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

function wp_mkdir_p( $directory ) {
	return @mkdir( $directory, 0777, true );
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

function is_multisite() {
	return true;
}

function get_main_site_id() {
	return 1;
}

function get_current_network_id() {
	return 1;
}

function get_sites( $args ) {
	$sites = $GLOBALS['test_site_matches'];
	return isset( $sites[ $args['path'] ] ) ? array( $sites[ $args['path'] ] ) : array();
}

function switch_to_blog( $site_id ) {
	$GLOBALS['test_current_site'] = $site_id;
}

function restore_current_blog() {
	$GLOBALS['test_current_site'] = 1;
}

function get_page_by_path( $path, $output, $type ) {
	return $GLOBALS['test_pages'][ $GLOBALS['test_current_site'] ];
}

function current_user_can( $capability ) {
	return ! empty( $GLOBALS['test_can_manage'] ) && 'manage_network_options' === $capability;
}

function check_admin_referer( $action ) {
	if ( empty( $GLOBALS['test_valid_nonce'] ) ) {
		throw new RuntimeException( 'Invalid nonce.' );
	}
}

function esc_html( $value ) {
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $value ) {
	return esc_html( $value );
}

function network_admin_url( $path ) {
	return 'https://stg-pilkington.globenetix.com/wp-admin/network/' . $path;
}

function wp_nonce_field( $action ) {
	echo '<input type="hidden" name="_wpnonce">';
}

function submit_button( $text ) {
	echo '<button>' . esc_html( $text ) . '</button>';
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

	public function api() {
		return $this;
	}

	public function linking( $blog_id, $post_id ) {
		return new Test_Linking_Controller( $blog_id, $post_id );
	}
}

class Test_Linking_Controller {
	private $blog_id;
	private $post_id;

	public function __construct( $blog_id, $post_id ) {
		$this->blog_id = $blog_id;
		$this->post_id = $post_id;
	}

	public function parent() {
		$key = $this->blog_id . ':' . $this->post_id;
		return isset( $GLOBALS['test_parents'][ $key ] ) ? $GLOBALS['test_parents'][ $key ] : false;
	}

	public function children() {
		$key = $this->blog_id . ':' . $this->post_id;
		return isset( $GLOBALS['test_children'][ $key ] ) ? $GLOBALS['test_children'][ $key ] : array();
	}

	public function link( $site_id, $page_id ) {
		$GLOBALS['test_link_calls'][] = array( $site_id, $page_id );
		if ( ! empty( $GLOBALS['test_link_fails'] ) ) {
			return;
		}
		$key = $this->blog_id . ':' . $this->post_id;
		$GLOBALS['test_children'][ $key ][ $site_id ] = $page_id;
		$GLOBALS['test_parents'][ $site_id . ':' . $page_id ] = array( 'blog_id' => $this->blog_id, 'post_id' => $this->post_id );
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

function hero( $image, $text = 'Shared text', $settings = '', $title = 'About Us' ) {
	return '[et_pb_section fullwidth="on" background_image="' . $image . '"' . $settings . ']'
		. '[et_pb_fullwidth_header title="' . $title . '"][/et_pb_fullwidth_header][/et_pb_section]'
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
			'post_content' => hero( 'https://stg-pilkington.globenetix.com/barrie-on/local.webp', 'Local old copy', ' parallax="off"', 'Local hero' ),
		),
	);
	$GLOBALS['test_broadcast'] = new Test_Broadcast();
	$GLOBALS['test_broadcast']->links = new Test_Links();
	$parent = (object) array( 'ID' => 10, 'post_type' => 'page', 'post_name' => 'about-us', 'post_parent' => 0 );
	$bcd = (object) array(
		'post' => $parent,
		'new_post' => (object) array( 'post_content' => hero( 'https://stg-pilkington.globenetix.com/corp.jpg', 'Updated roster', ' parallax="on"', 'Corporate hero' ) ),
		'parent_blog_id' => 1,
		'current_child_blog_id' => 7,
		'link' => true,
		'delete_attachments' => false,
	);
	return (object) array( 'broadcast_here' => true, 'broadcasting_data' => $bcd );
}

function linking_setup() {
	$GLOBALS['test_site_matches'] = array( '/barrie-on/' => 7, '/london-on/' => 22 );
	$GLOBALS['test_homes'] = array(
		1 => 'https://stg-pilkington.globenetix.com/',
		7 => 'https://stg-pilkington.globenetix.com/barrie-on/',
		22 => 'https://stg-pilkington.globenetix.com/london-on/',
	);
	$GLOBALS['test_pages'] = array();
	foreach ( array( 1 => 10, 7 => 42, 22 => 43 ) as $site_id => $page_id ) {
		$GLOBALS['test_pages'][ $site_id ] = (object) array(
			'ID' => $page_id, 'post_type' => 'page', 'post_name' => 'about-us', 'post_parent' => 0, 'post_status' => 'publish',
		);
	}
	$GLOBALS['test_broadcast'] = new Test_Broadcast();
	$GLOBALS['test_parents'] = array();
	$GLOBALS['test_children'] = array( '1:10' => array( 9 => 99 ) );
	$GLOBALS['test_link_calls'] = array();
	$GLOBALS['test_link_fails'] = false;
	$GLOBALS['test_can_manage'] = true;
	$GLOBALS['test_valid_nonce'] = true;
}

$parent = hero( 'https://stg-pilkington.globenetix.com/corp.jpg', 'Updated roster', ' parallax="on"', 'Corporate hero' );
$child = hero( 'https://stg-pilkington.globenetix.com/barrie-on/local.webp', 'Old roster', ' parallax="off" background_position="center top"', 'Local hero' );
$result = pilkington_broadcast_preserve_hero_section( $parent, $child );
check( $result === hero( 'https://stg-pilkington.globenetix.com/barrie-on/local.webp', 'Updated roster', ' parallax="off" background_position="center top"', 'Local hero' ), 'The complete child hero and the incoming non-hero content must be preserved.' );
check( pilkington_broadcast_preserve_hero_section( 'Before' . $parent . 'After', 'Local prefix' . $child . 'Local suffix' ) === 'Before' . $result . 'After', 'Only the matching section should be replaced, even with surrounding content.' );
$extra_module = '[et_pb_fullwidth_code]Local banner content[/et_pb_fullwidth_code]';
$child_with_extra = str_replace( '[/et_pb_fullwidth_header]', '[/et_pb_fullwidth_header]' . $extra_module, $child );
check( pilkington_broadcast_preserve_hero_section( $parent, $child_with_extra ) === str_replace( '[/et_pb_fullwidth_header]', '[/et_pb_fullwidth_header]' . $extra_module, $result ), 'All modules inside the local hero section must be retained.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_section( $parent . $parent, $child ) ), 'Multiple heroes must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_section( $parent, str_replace( 'fullwidth="on"', '', $child ) ) ), 'Missing hero must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_section( $parent, str_replace( 'https://stg-pilkington.globenetix.com/barrie-on/local.webp', '@ET-DC@dynamic', $child ) ) ), 'Dynamic image values must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_section( $parent, str_replace( '[/et_pb_section]', '', $child ) ) ), 'Unbalanced sections must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_section( $parent, str_replace( '[et_pb_fullwidth_header', '[et_pb_section][et_pb_fullwidth_header', $child ) ) ), 'Nested sections must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_section( $parent, str_replace( 'background_image=', 'other_image=', $child ) ) ), 'A missing hero image must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_section( $parent, str_replace( 'fullwidth="on"', 'fullwidth="on" background_image="https://example.com/duplicate.jpg"', $child ) ) ), 'Duplicate hero images must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_section( $parent, str_replace( 'fullwidth="on"', 'fullwidth="on" background_image=unquoted', $child ) ) ), 'Mixed quoted and unquoted image attributes must be rejected.' );
check( is_wp_error( pilkington_broadcast_preserve_hero_section( $parent, str_replace( '[/et_pb_fullwidth_header]', '[/et_pb_fullwidth_header][et_pb_fullwidth_header title="Another"][/et_pb_fullwidth_header]', $child ) ) ), 'Multiple headers in one section must be rejected.' );

foreach ( array( 'barrie-on', 'london-on' ) as $site ) {
	$action = pilot_action( 'https://stg-pilkington.globenetix.com/' . $site . '/' );
	$action->broadcasting_data->current_child_blog_id = 'barrie-on' === $site ? 7 : 22;
	pilkington_broadcast_hero_before_update( $action );
	check( $action->broadcast_here, 'A valid pilot child should not be skipped.' );
	check( false !== strpos( $action->broadcasting_data->new_post->post_content, 'parallax="off"' ) && false !== strpos( $action->broadcasting_data->new_post->post_content, 'title="Local hero"' ), 'The first update must contain the complete local hero section.' );
	check( false !== strpos( $action->broadcasting_data->new_post->post_content, 'Updated roster' ), 'The corporate roster must still update.' );

	$action->broadcasting_data->existing_child_post = $GLOBALS['test_posts'][42];
	$action->broadcasting_data->modified_post = (object) array( 'post_content' => $parent );
	pilkington_broadcast_hero_after_parsing( $action );
	check( false !== strpos( $action->broadcasting_data->modified_post->post_content, 'parallax="off"' ) && false !== strpos( $action->broadcasting_data->modified_post->post_content, 'title="Local hero"' ), 'The local hero section must survive Broadcast content parsing.' );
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

$log = file_get_contents( $test_log );
$context = 'parent site 1, parent page 10, child site 7: ';
foreach ( array( 7, 22 ) as $site_id ) {
	$site_context = 'parent site 1, parent page 10, child site ' . $site_id . ': ';
	check( false !== strpos( $log, $site_context . 'starting hero protection preflight.' ), 'Each preflight attempt must be logged with context.' );
	check( false !== strpos( $log, $site_context . 'preflight passed; local hero section inserted into incoming content for child page 42; update not yet confirmed.' ), 'Each successful preflight must be logged with context.' );
	check( false !== strpos( $log, $site_context . 'local hero section inserted into parsed content for child page 42; final save not yet confirmed.' ), 'Each successful parsed-content change must be logged with context.' );
}
check( false !== strpos( $log, $context . 'skipped before update: A linked page' ), 'Skipped updates must be written to the dedicated log.' );
check( false !== strpos( $log, $context . 'broadcast stopped after first update: Expected exactly one fullwidth header section.' ), 'Parsing failures must be logged with context.' );
check( false === strpos( $log, 'https://' ), 'Image URLs and page content must not be logged.' );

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
check( $log === file_get_contents( $test_log ), 'Out-of-scope broadcasts must not produce pilot activity logs.' );

check( PHP_INT_MAX === $GLOBALS['test_hooks']['threewp_broadcast_broadcasting_after_switch_to_blog'][1], 'Preflight hook must run late.' );
check( PHP_INT_MAX === $GLOBALS['test_hooks']['threewp_broadcast_broadcasting_modify_post'][1], 'Final protection hook must run late.' );

linking_setup();
check( true === pilkington_broadcast_hero_link_pages(), 'Both intended pages should link successfully.' );
check( array( array( 7, 42 ), array( 22, 43 ) ) === $GLOBALS['test_link_calls'], 'Only the two intended pages may be linked.' );
check( 99 === $GLOBALS['test_children']['1:10'][9], 'Other existing links must remain unchanged.' );
check( true === pilkington_broadcast_hero_link_pages() && 2 === count( $GLOBALS['test_link_calls'] ), 'Already linked pages must not be relinked.' );

linking_setup();
$GLOBALS['test_parents']['22:43'] = array( 'blog_id' => 2, 'post_id' => 11 );
check( is_wp_error( pilkington_broadcast_hero_link_pages() ) && array() === $GLOBALS['test_link_calls'], 'A conflict on either child must prevent all linking.' );

linking_setup();
$GLOBALS['test_children']['1:10'][7] = 999;
check( is_wp_error( pilkington_broadcast_hero_link_pages() ) && array() === $GLOBALS['test_link_calls'], 'An existing different child on a target site must not be overwritten.' );

linking_setup();
$GLOBALS['test_children']['1:10'][7] = 42;
check( is_wp_error( pilkington_broadcast_hero_link_pages() ) && array() === $GLOBALS['test_link_calls'], 'A one-sided link must be reported without changing links.' );

linking_setup();
$GLOBALS['test_site_matches']['/london-on/'] = 8;
check( is_wp_error( pilkington_broadcast_hero_link_pages() ) && array() === $GLOBALS['test_link_calls'], 'Unexpected site IDs must prevent all linking.' );

linking_setup();
$GLOBALS['test_homes'][1] = 'https://production.example.com/';
check( is_wp_error( pilkington_broadcast_hero_link_pages() ) && array() === $GLOBALS['test_link_calls'], 'The linking tool must not run outside the staging network.' );

linking_setup();
$GLOBALS['test_link_fails'] = true;
check( is_wp_error( pilkington_broadcast_hero_link_pages() ) && 1 === count( $GLOBALS['test_link_calls'] ), 'A failed verification must stop before linking the next page.' );

linking_setup();
$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
pilkington_broadcast_hero_link_admin_page();
$page = ob_get_clean();
check( array() === $GLOBALS['test_link_calls'] && false !== strpos( $page, 'Link Barrie and London About Us pages' ), 'Loading the admin page must not create links.' );

$_SERVER['REQUEST_METHOD'] = 'POST';
$GLOBALS['test_valid_nonce'] = false;
ob_start();
try {
	pilkington_broadcast_hero_link_admin_page();
	throw new RuntimeException( 'The admin action must reject an invalid nonce.' );
} catch ( RuntimeException $error ) {
	check( 'Invalid nonce.' === $error->getMessage() && array() === $GLOBALS['test_link_calls'], 'Invalid nonces must not create links.' );
}
ob_end_clean();

$GLOBALS['test_valid_nonce'] = true;
ob_start();
pilkington_broadcast_hero_link_admin_page();
$page = ob_get_clean();
check( 2 === count( $GLOBALS['test_link_calls'] ) && false !== strpos( $page, 'Reload to verify both links' ), 'A confirmed admin action must request links and require fresh verification.' );
$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
pilkington_broadcast_hero_link_admin_page();
$page = ob_get_clean();
check( 2 === substr_count( $page, 'already linked' ) && false === strpos( $page, '<button>' ), 'Verified links must no longer offer the linking action.' );

$php_log = tempnam( sys_get_temp_dir(), 'pilkington-php-log-' );
check( false !== $php_log, 'Unable to create the PHP error log.' );
$previous_error_log = ini_set( 'error_log', $php_log );
check( unlink( $test_log ) && rmdir( $test_log_dir ), 'Unable to prepare the log failure test.' );
check( false !== file_put_contents( $test_log_dir, 'block directory creation' ), 'Unable to block the log directory.' );
pilkington_broadcast_hero_log( 'Test failure fallback.' );
check( unlink( $test_log_dir ) && mkdir( $test_log_dir ), 'Unable to prepare the log write failure test.' );
check( mkdir( $test_log ), 'Unable to block the log file.' );
pilkington_broadcast_hero_log( 'Test write failure fallback.' );
$fallback_log = file_get_contents( $php_log );
ini_set( 'error_log', $previous_error_log );
unlink( $php_log );
check( false !== strpos( $fallback_log, 'Test failure fallback.' ), 'The original message must reach the PHP error log.' );
check( false !== strpos( $fallback_log, 'unable to create the dedicated log directory.' ), 'Directory creation failures must reach the PHP error log.' );
check( false !== strpos( $fallback_log, 'Test write failure fallback.' ), 'The original message must reach the PHP error log when writing fails.' );
check( false !== strpos( $fallback_log, 'unable to write to the dedicated log file.' ), 'Log write failures must reach the PHP error log.' );

echo "Hero pilot tests passed.\n";
