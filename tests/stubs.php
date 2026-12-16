<?php
/**
 * Minimal WordPress and ACF stubs for the standalone test harness.
 *
 * Enough of WordPress to load real theme ACF registrations (vendored under
 * tests/fixtures/) and to run the plugin's pure logic outside a WordPress
 * install. This is not a WordPress test suite: it exercises discovery, schema,
 * mapping, editing, configuration and OAuth rules, which is where the
 * plugin's own bugs would live. `World::reset()` starts every suite clean.
 *
 * @package CinqWpMcp
 */

declare( strict_types = 1 );

define( 'ABSPATH', __DIR__ . '/' );
define( 'CINQ_WP_MCP_PATH', dirname( __DIR__ ) . '/' );
define( 'OBJECT', 'OBJECT' );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );

// phpcs:disable

/**
 * Everything the stubs remember, and how to forget it.
 */
final class World {

	/** @var array<string, array<string, mixed>> Field groups keyed by key. */
	public static array $groups = array();

	/** @var array<string, array<string, mixed>> Every field and layout sub field, keyed by key. */
	public static array $fields = array();

	/** @var array<string, array<string, mixed>> ACF options pages keyed by menu slug. */
	public static array $options_pages = array();

	/** @var bool Whether the loaded ACF has flexible content (Pro / SCF). */
	public static bool $flexible = true;

	/** @var array<string, mixed> ACF values keyed by "acf_id:meta_name". */
	public static array $values = array();

	/** @var array<int, array{type: string, title?: string}> Posts keyed by ID. */
	public static array $posts = array();

	/** @var array<string, mixed> Post meta keyed by "id:key". */
	public static array $meta = array();

	/** @var array<string, mixed> Options. */
	public static array $options = array();

	/** @var array<string, mixed> Transients. */
	public static array $transients = array();

	/** @var array<string, array<int, callable>> Filter callbacks keyed by hook. */
	public static array $filters = array();

	/** @var array<string, mixed> ACF form data. */
	public static array $form = array();

	/** @var array<int, string> Public post types. */
	public static array $post_types = array( 'page', 'post' );

	/** @var array<int, string> Post types with an archive. */
	public static array $archives = array();

	/** @var array<int, string> Private post types shown in the admin. */
	public static array $admin_post_types = array();

	/** @var array<string, array<string, string>> Page templates per post type. */
	public static array $page_templates = array();

	/** @var string Parent theme directory. */
	public static string $template_dir = '';

	/** @var string Child theme directory. */
	public static string $stylesheet_dir = '';

	/** @var array<string, string> Registered menu locations. */
	public static array $menu_locations = array();

	/** @var array<string, int> Menu assigned per location. */
	public static array $assigned_menus = array();

	/** @var array<int, string> Public taxonomies with an admin screen. */
	public static array $taxonomies = array( 'category', 'post_tag' );

	/** @var array<int, string> Private taxonomies with an admin screen. */
	public static array $admin_taxonomies = array();

	/** @var array<int, array<string, mixed>> Terms keyed by ID. */
	public static array $terms = array();

	/** @var array<string, array<string, mixed>> Settings shown at /wp/v2/settings: REST schema keyed by name, value in $options. */
	public static array $settings = array();

	/** @var array<string, int> Wrapper so `instanceof` works on posts. */
	public static array $by_type = array();

	/**
	 * Forgets everything, and clears the plugin's caches.
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$groups = self::$fields = self::$options_pages = self::$values = self::$posts = self::$meta = array();
		self::$options = self::$transients = self::$filters = self::$form = self::$page_templates = array();
		self::$menu_locations = self::$assigned_menus = self::$by_type = self::$terms = self::$settings = array();
		self::$taxonomies     = array( 'category', 'post_tag' );
		self::$admin_taxonomies = array();
		self::$flexible       = true;
		self::$post_types     = array( 'page', 'post' );
		self::$archives       = array();
		self::$admin_post_types = array();
		self::$template_dir   = '';
		self::$stylesheet_dir = '';

		$GLOBALS['wpdb']              = new WpdbStub();
		$GLOBALS['cinq_users']        = array();
		$GLOBALS['cinq_current_user'] = 0;

		\CinqWpMcp\Config\Config::flush();
		\CinqWpMcp\Acf\ZoneRegistry::flush();
		\CinqWpMcp\OAuth\TokenContext::clear();
	}

	/**
	 * Adds a post.
	 *
	 * @param int    $id   Post ID.
	 * @param string $type Post type.
	 * @return void
	 */
	public static function post( int $id, string $type ): void {
		self::$posts[ $id ]     = array( 'type' => $type );
		self::$by_type[ $type ] ??= $id;
	}

	/**
	 * Indexes a field list by key, through sub fields and layouts.
	 *
	 * @param array<int, mixed> $fields Fields.
	 * @return void
	 */
	public static function index( array $fields ): void {
		foreach ( $fields as $field ) {
			if ( ! is_array( $field ) || empty( $field['key'] ) ) {
				continue;
			}

			self::$fields[ $field['key'] ] = $field;
			self::index( $field['sub_fields'] ?? array() );

			foreach ( (array) ( $field['layouts'] ?? array() ) as $layout ) {
				self::index( $layout['sub_fields'] ?? array() );
			}
		}
	}
}

// --- ACF ------------------------------------------------------------------

class ACF {}

function acf_add_local_field_group( array $group ): void {
	World::$groups[ $group['key'] ] = $group;
	World::index( $group['fields'] ?? array() );
}

function acf_add_options_page( array $page ): void {
	$slug                         = (string) ( $page['menu_slug'] ?? '' );
	World::$options_pages[ $slug ] = $page + array(
		'post_id'    => 'options',
		'capability' => 'edit_posts',
	);
}

function acf_get_options_pages() {
	return World::$options_pages;
}

function acf_get_field( string $selector ) {
	if ( isset( World::$fields[ $selector ] ) ) {
		return World::$fields[ $selector ];
	}

	foreach ( World::$fields as $field ) {
		if ( ( $field['name'] ?? '' ) === $selector ) {
			return $field;
		}
	}

	return false;
}

function acf_get_fields( string $group_key ): array {
	return World::$groups[ $group_key ]['fields'] ?? array();
}

function acf_get_field_type( string $type ) {
	return 'flexible_content' === $type && World::$flexible ? new stdClass() : null;
}

/**
 * Returns the field groups matching a query, evaluating the rules ACF would.
 */
function acf_get_field_groups( array $args = array() ): array {
	if ( empty( $args ) ) {
		return array_values( World::$groups );
	}

	$matched = array();

	foreach ( World::$groups as $group ) {
		// ACF leaves an inactive group out of any filtered query.
		if ( isset( $group['active'] ) && ! $group['active'] ) {
			continue;
		}

		$location = (array) ( $group['location'] ?? array() );

		if ( empty( $location ) ) {
			if ( ! isset( $args['options_page'] ) ) {
				$matched[] = $group;
			}
			continue;
		}

		foreach ( $location as $rule_group ) {
			$ok = true;

			foreach ( (array) $rule_group as $rule ) {
				$param = $rule['param'] ?? '';
				$value = $rule['value'] ?? '';
				$equal = '==' === ( $rule['operator'] ?? '==' );

				switch ( $param ) {
					case 'options_page':
						$result = ( $args['options_page'] ?? null ) === $value;
						break;
					case 'post_type':
						$result = ( $args['post_type'] ?? null ) === $value;
						break;
					case 'taxonomy':
						$result = isset( $args['taxonomy'] ) && ( 'all' === $value || $args['taxonomy'] === $value );
						break;
					case 'page_template':
						$current = (string) ( isset( $args['post_id'] ) ? get_post_meta( $args['post_id'], '_wp_page_template', true ) : '' );
						$result  = ( '' === $current ? 'default' : $current ) === $value;
						break;
					case 'page_type':
						$result = ( $args['page_type'] ?? null ) === $value;
						break;
					default:
						$result = true;
				}

				if ( ! $equal ) {
					$result = ! $result;
				}

				if ( ! $result ) {
					$ok = false;
					break;
				}
			}

			if ( $ok ) {
				$matched[] = $group;
				continue 2;
			}
		}
	}

	return $matched;
}

function acf_get_value( $post_id, array $field ) {
	return World::$values[ $post_id . ':' . $field['name'] ] ?? null;
}

function acf_update_value( $value, $post_id, array $field ): bool {
	World::$values[ $post_id . ':' . $field['name'] ] = $value;

	return true;
}

function acf_flush_value_cache( $post_id = 0, string $field_name = '' ): void {}

function get_field( string $selector, $post_id = 0, bool $format = true ) {
	$name = isset( World::$fields[ $selector ] ) ? World::$fields[ $selector ]['name'] : $selector;

	return World::$values[ $post_id . ':' . $name ] ?? null;
}

function update_field( string $selector, $value, $post_id = 0 ): bool {
	$name = isset( World::$fields[ $selector ] ) ? World::$fields[ $selector ]['name'] : $selector;

	World::$values[ $post_id . ':' . $name ] = $value;

	return true;
}

function acf_set_form_data( string $name, $value ): void {
	World::$form[ $name ] = $value;
}

function acf_get_form_data( string $name = '' ) {
	return World::$form[ $name ] ?? null;
}

function acf_maybe_get_POST( string $key, $default = null ) {
	return $default;
}

// --- Hooks ----------------------------------------------------------------

function add_filter( string $hook, $callback, int $priority = 10, int $args = 1 ): bool {
	World::$filters[ $hook ][] = $callback;

	return true;
}

function add_action( string $hook, $callback, int $priority = 10, int $args = 1 ): bool {
	return add_filter( $hook, $callback, $priority, $args );
}

function has_filter( string $hook, $callback = false ): bool {
	return ! empty( World::$filters[ $hook ] );
}

function apply_filters( string $hook, $value, ...$args ) {
	foreach ( World::$filters[ $hook ] ?? array() as $callback ) {
		$value = $callback( $value, ...$args );
	}

	return $value;
}

function do_action( string $hook, ...$args ): void {
	foreach ( World::$filters[ $hook ] ?? array() as $callback ) {
		$callback( ...$args );
	}
}

// --- WordPress ------------------------------------------------------------

function __( string $text, string $domain = '' ): string {
	return $text;
}

function _x( string $text, string $context = '', string $domain = '' ): string {
	return $text;
}

function wp_strip_all_tags( string $text ): string {
	return trim( (string) preg_replace( '/<[^>]*>/', '', $text ) );
}

function sanitize_text_field( string $text ): string {
	return trim( wp_strip_all_tags( $text ) );
}

function sanitize_title( string $text ): string {
	return strtolower( trim( (string) preg_replace( '/[^a-z0-9]+/i', '-', $text ), '-' ) );
}

function esc_url_raw( string $url ): string {
	return filter_var( $url, FILTER_VALIDATE_URL ) ? $url : '';
}

function esc_url( string $url ): string {
	return htmlspecialchars( esc_url_raw( $url ), ENT_QUOTES );
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES );
}

function wp_kses_post( string $html ): string {
	return $html;
}

function get_gmt_from_date( string $date_string, string $format = 'Y-m-d H:i:s' ): string {
	return gmdate( $format, (int) strtotime( $date_string . ' UTC' ) );
}

function wp_json_encode( $data, int $flags = 0 ) {
	return json_encode( $data, $flags );
}

function absint( $value ): int {
	return abs( (int) $value );
}

function wp_parse_args( $args, array $defaults = array() ): array {
	return array_merge( $defaults, (array) $args );
}

function untrailingslashit( string $value ): string {
	return rtrim( $value, '/\\' );
}

function get_bloginfo( string $show = '' ): string {
	return 'Test site';
}

function home_url( string $path = '' ): string {
	return 'https://example.test' . $path;
}

function admin_url( string $path = '' ): string {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}

function rest_url( string $path = '' ): string {
	return 'https://example.test/wp-json/' . ltrim( $path, '/' );
}

function get_template_directory(): string {
	return World::$template_dir;
}

function get_stylesheet_directory(): string {
	return '' === World::$stylesheet_dir ? World::$template_dir : World::$stylesheet_dir;
}

function get_option( string $name, $default = false ) {
	if ( 'page_on_front' === $name ) {
		return World::$options['page_on_front'] ?? 0;
	}

	return World::$options[ $name ] ?? $default;
}

function update_option( string $name, $value, $autoload = null ): bool {
	World::$options[ $name ] = $value;

	return true;
}

function get_transient( string $name ) {
	return World::$transients[ $name ] ?? false;
}

function set_transient( string $name, $value, int $expiration = 0 ): bool {
	World::$transients[ $name ] = $value;

	return true;
}

function get_post_types( array $args = array(), string $output = 'names' ): array {
	if ( 'names' === $output ) {
		return array_combine( World::$post_types, World::$post_types );
	}

	$objects = array();

	foreach ( World::$post_types as $type ) {
		$object                        = new stdClass();
		$object->name                  = $type;
		$object->labels                = new stdClass();
		$object->labels->singular_name = ucfirst( $type );
		$object->label                 = ucfirst( $type ) . 's';
		$object->has_archive           = in_array( $type, World::$archives, true );
		$objects[ $type ]              = $object;
	}

	return $objects;
}

function post_type_exists( string $type ): bool {
	return in_array( $type, World::$post_types, true ) || in_array( $type, World::$admin_post_types, true );
}

function get_post_type_object( string $type ): ?stdClass {
	if ( ! post_type_exists( $type ) ) {
		return null;
	}

	$object                        = new stdClass();
	$object->name                  = $type;
	$object->public                = in_array( $type, World::$post_types, true );
	$object->show_ui               = true;
	$object->labels                = new stdClass();
	$object->labels->singular_name = ucfirst( $type );

	return $object;
}

function is_post_type_hierarchical( string $type ): bool {
	return 'page' === $type;
}

/**
 * Even IDs not registered as posts are attachments, so media references resolve.
 */
function get_post_type( $post_id = 0 ) {
	$post_id = (int) $post_id;

	if ( isset( World::$posts[ $post_id ] ) ) {
		return World::$posts[ $post_id ]['type'];
	}

	if ( $post_id > 0 && 0 === $post_id % 2 ) {
		return 'attachment';
	}

	return false;
}

function get_post( $post_id = 0 ) {
	$post_id = (int) $post_id;

	if ( ! isset( World::$posts[ $post_id ] ) ) {
		return null;
	}

	$post            = new WP_Post();
	$post->ID        = $post_id;
	$post->post_type = World::$posts[ $post_id ]['type'];

	return $post;
}

function get_posts( array $args = array() ): array {
	$post_type = (string) ( $args['post_type'] ?? '' );

	return isset( World::$by_type[ $post_type ] ) ? array( World::$by_type[ $post_type ] ) : array();
}

function get_page_by_path( string $path, string $output = OBJECT, $post_type = 'page' ) {
	foreach ( World::$posts as $id => $post ) {
		if ( ( $post['slug'] ?? '' ) === $path ) {
			return get_post( $id );
		}
	}

	return null;
}

function get_post_meta( $post_id, string $key = '', bool $single = false ) {
	return World::$meta[ $post_id . ':' . $key ] ?? '';
}

function update_post_meta( $post_id, string $key, $value ): bool {
	World::$meta[ $post_id . ':' . $key ] = $value;

	return true;
}

function delete_post_meta( $post_id, string $key ): bool {
	unset( World::$meta[ $post_id . ':' . $key ] );

	return true;
}

function get_term( $term_id, string $taxonomy = '' ) {
	$term          = new WP_Term();
	$term->term_id = (int) $term_id;

	foreach ( World::$terms[ (int) $term_id ] ?? array() as $key => $value ) {
		$term->$key = $value;
	}

	return $term;
}

function get_taxonomies( array $args = array(), string $output = 'names' ): array {
	if ( 'objects' !== $output ) {
		return array_combine( World::$taxonomies, World::$taxonomies );
	}

	$objects = array();

	foreach ( World::$taxonomies as $taxonomy ) {
		$object             = new stdClass();
		$object->name       = $taxonomy;
		$object->label      = ucfirst( $taxonomy );
		$objects[ $taxonomy ] = $object;
	}

	return $objects;
}

function get_taxonomy( string $taxonomy ) {
	if ( ! in_array( $taxonomy, array_merge( World::$taxonomies, World::$admin_taxonomies ), true ) ) {
		return false;
	}

	$object          = new stdClass();
	$object->name    = $taxonomy;
	$object->show_ui = true;

	return $object;
}

function get_term_link( $term, string $taxonomy = '' ) {
	return 'https://example.test/' . $term->taxonomy . '/' . $term->slug . '/';
}

function wp_update_term( int $term_id, string $taxonomy, array $args = array() ) {
	if ( isset( $args['slug'] ) && 'taken' === $args['slug'] ) {
		return new WP_Error( 'duplicate_term_slug', 'The slug "taken" is already in use.' );
	}

	World::$terms[ $term_id ] = array_merge( World::$terms[ $term_id ] ?? array(), $args );

	return array( 'term_id' => $term_id, 'term_taxonomy_id' => $term_id );
}

function get_term_by( string $field, string $value, string $taxonomy = '' ) {
	if ( 'known-term' !== $value ) {
		return false;
	}

	$term          = new WP_Term();
	$term->term_id = 99;

	return $term;
}

function attachment_url_to_postid( string $url ): int {
	return str_contains( $url, 'in-library' ) ? 42 : 0;
}

function wp_http_validate_url( string $url ) {
	return filter_var( $url, FILTER_VALIDATE_URL ) ? $url : false;
}

function wp_get_theme() {
	return new class() {
		public function get_page_templates( $post = null, string $post_type = 'page' ): array {
			return World::$page_templates[ $post_type ] ?? array();
		}
	};
}

function get_nav_menu_locations(): array {
	return World::$assigned_menus;
}

function get_registered_nav_menus(): array {
	return World::$menu_locations;
}

function get_current_screen() {
	return null;
}

function is_wp_error( $thing ): bool {
	return $thing instanceof WP_Error;
}

class WP_Error {
	public string $code;
	public string $message;
	public $data;

	public function __construct( string $code = '', string $message = '', $data = null ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}

	public function get_error_message(): string {
		return $this->message;
	}

	public function get_error_code(): string {
		return $this->code;
	}

	public function get_error_data() {
		return $this->data;
	}
}

class WP_Post {
	public int $ID           = 0;
	public string $post_type = 'page';
}

class WP_Term {
	public int $term_id = 0;
	public string $taxonomy = '';
	public string $name = '';
	public string $slug = '';
	public string $description = '';
	public int $parent = 0;
	public int $count = 0;
}

/**
 * In-memory `$wpdb`, enough for the OAuth store: insert, conditional update,
 * and lookups by token hash or client ID.
 */
final class WpdbStub {
	public string $prefix = 'wp_';

	/** @var array<string, array<int, array<string, mixed>>> */
	public array $tables = array();

	public function insert( string $table, array $row ): int {
		$row['id']                = count( $this->tables[ $table ] ?? array() ) + 1;
		$row['used_at']         ??= null;
		$row['revoked']         ??= 0;
		$this->tables[ $table ][] = $row;

		return 1;
	}

	public function update( string $table, array $data, array $where ): int {
		$count = 0;

		foreach ( $this->tables[ $table ] ?? array() as $index => $row ) {
			if ( array_intersect_assoc( array_map( 'strval', $where ), array_map( 'strval', array_intersect_key( $row, $where ) ) ) == array_map( 'strval', $where ) ) {
				$this->tables[ $table ][ $index ] = array_merge( $row, $data );
				++$count;
			}
		}

		return $count;
	}

	public function prepare( string $query, ...$args ): array {
		return array( $query, $args );
	}

	public function get_row( array $prepared, string $output = OBJECT ) {
		list( $query, $args ) = $prepared;

		if ( str_contains( $query, 'WHERE token_hash' ) ) {
			foreach ( $this->tables[ $this->prefix . 'cinq_wp_mcp_tokens' ] ?? array() as $row ) {
				if ( $row['token_hash'] === $args[0] && $row['type'] === $args[1] ) {
					return $row;
				}
			}
		}

		if ( str_contains( $query, 'WHERE client_id' ) ) {
			foreach ( $this->tables[ $this->prefix . 'cinq_wp_mcp_clients' ] ?? array() as $row ) {
				if ( $row['client_id'] === $args[0] ) {
					return $row;
				}
			}
		}

		return null;
	}

	public function query( $prepared ) {
		list( $query, $args ) = is_array( $prepared ) ? $prepared : array( $prepared, array() );

		if ( str_contains( $query, 'SET used_at' ) ) {
			$table = $this->prefix . 'cinq_wp_mcp_tokens';

			foreach ( $this->tables[ $table ] ?? array() as $index => $row ) {
				if ( (int) $row['id'] === (int) $args[1] && null === $row['used_at'] ) {
					$this->tables[ $table ][ $index ]['used_at'] = $args[0];

					return 1;
				}
			}

			return 0;
		}

		return 0;
	}
}

// --- Users and REST -------------------------------------------------------

class WP_User {
	public int $ID = 0;
	public string $display_name = '';
	public array $caps = array();
}

/** @var array<int, WP_User> */
$GLOBALS['cinq_users'] = array();

function get_user_by( string $field, $value ) {
	return $GLOBALS['cinq_users'][ (int) $value ] ?? false;
}

function user_can( $user, string $capability ): bool {
	return $user instanceof WP_User && in_array( $capability, $user->caps, true );
}

function current_user_can( string $capability, ...$args ): bool {
	return user_can( $GLOBALS['cinq_users'][ $GLOBALS['cinq_current_user'] ?? 0 ] ?? null, $capability );
}

class WP_REST_Request {
	private array $params = array();

	public function __construct( private string $method = '', private string $route = '', array $attributes = array() ) {}

	public function get_method(): string {
		return $this->method;
	}

	public function set_body_params( array $params ): void {
		$this->params = $params;
	}

	public function get_params(): array {
		return $this->params;
	}

	public function get_param( string $key ) {
		return $this->params[ $key ] ?? null;
	}

	public function get_json_params() {
		return $this->params;
	}

	public function get_body_params(): array {
		return $this->params;
	}

	public function get_route(): string {
		return $this->route;
	}
}

class WP_HTTP_Response {
	public array $headers = array();

	public function __construct( public $data = null, public int $status = 200 ) {}

	public function header( string $key, string $value ): void {
		$this->headers[ $key ] = $value;
	}

	public function get_status(): int {
		return $this->status;
	}

	public function get_data() {
		return $this->data;
	}
}

class WP_REST_Response extends WP_HTTP_Response {
	public function is_error(): bool {
		return $this->status >= 400;
	}

	public function as_error(): WP_Error {
		return new WP_Error( (string) $this->data['code'], (string) $this->data['message'], $this->data['data'] ?? null );
	}
}

/**
 * Builds a POST request carrying body params, as a client sends it.
 *
 * @param array<string, mixed> $params Body params.
 * @return WP_REST_Request
 */
function rest_request( array $params ): WP_REST_Request {
	$request = new WP_REST_Request( 'POST' );
	$request->set_body_params( $params );

	return $request;
}

/**
 * Core's settings controller, reduced to the schema of World::$settings.
 */
class WP_REST_Settings_Controller {
	public function get_public_item_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => World::$settings,
		);
	}
}

/**
 * A value against a settings schema, the way rest_validate_value_from_schema()
 * judges it for the types the tests use.
 *
 * @param mixed                $value  Value.
 * @param array<string, mixed> $schema Schema.
 * @return bool
 */
function cinq_valid_setting( $value, array $schema ): bool {
	switch ( $schema['type'] ?? '' ) {
		case 'string':
			return is_string( $value );
		case 'boolean':
			return is_bool( $value );
		case 'object':
			if ( ! is_array( $value ) ) {
				return false;
			}

			foreach ( $value as $key => $item ) {
				$property = $schema['properties'][ $key ] ?? null;

				if ( null === $property || ! cinq_valid_setting( $item, $property ) ) {
					return false;
				}
			}

			return true;
	}

	return false;
}

/**
 * Dispatches /wp/v2/settings like core: manage_options, every param checked
 * before any is written, the whole response read back.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function rest_do_request( WP_REST_Request $request ): WP_REST_Response {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_REST_Response( array( 'code' => 'rest_forbidden', 'message' => 'Sorry, you are not allowed to do that.' ), 403 );
	}

	if ( 'POST' === $request->get_method() ) {
		foreach ( $request->get_params() as $name => $value ) {
			if ( isset( World::$settings[ $name ] ) && ! cinq_valid_setting( $value, World::$settings[ $name ] ) ) {
				return new WP_REST_Response( array( 'code' => 'rest_invalid_param', 'message' => 'Invalid parameter(s): ' . $name ), 400 );
			}
		}

		foreach ( $request->get_params() as $name => $value ) {
			if ( isset( World::$settings[ $name ] ) ) {
				update_option( $name, $value );
			}
		}
	}

	$data = array();

	foreach ( World::$settings as $name => $schema ) {
		$data[ $name ] = get_option( $name, $schema['default'] ?? null );
	}

	return new WP_REST_Response( $data );
}

// --- Autoloading ----------------------------------------------------------

spl_autoload_register(
	static function ( string $class_name ): void {
		$roots = array(
			'CinqWpMcp\\'      => dirname( __DIR__ ) . '/includes/',
			'WPCinquanteEtUn\\' => __DIR__ . '/fixtures/starter/includes/',
			'AgenceCinq\\'     => __DIR__ . '/fixtures/agencecinq/includes/',
		);

		foreach ( $roots as $prefix => $root ) {
			if ( ! str_starts_with( $class_name, $prefix ) ) {
				continue;
			}

			$path = $root . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';

			if ( is_readable( $path ) ) {
				require_once $path;
			}
		}
	}
);

World::reset();

function did_action( string $hook ): int {
	return 1;
}

function sanitize_textarea_field( $value ): string {
	return trim( strip_tags( (string) $value ) );
}

function wp_get_attachment_url( $attachment_id ) {
	return isset( World::$posts[ (int) $attachment_id ] ) ? 'https://example.test/uploads/' . (int) $attachment_id . '.jpg' : false;
}

function wp_get_attachment_metadata( $attachment_id ) {
	return array(
		'width'  => 1200,
		'height' => 675,
	);
}

function get_the_title( $post_id = 0 ): string {
	return (string) ( World::$posts[ (int) $post_id ]['title'] ?? '' );
}

function get_post_mime_type( $post_id = 0 ) {
	return isset( World::$posts[ (int) $post_id ] ) ? 'image/jpeg' : false;
}

function wp_update_post( $postarr = array(), bool $wp_error = false ) {
	$post_id = (int) ( $postarr['ID'] ?? 0 );

	if ( isset( $postarr['post_title'] ) ) {
		World::$posts[ $post_id ]['title'] = $postarr['post_title'];
	}

	if ( isset( $postarr['post_excerpt'] ) ) {
		World::$posts[ $post_id ]['excerpt'] = $postarr['post_excerpt'];
	}

	return $post_id;
}
