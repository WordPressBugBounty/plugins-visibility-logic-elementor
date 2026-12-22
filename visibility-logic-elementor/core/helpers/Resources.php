<?php

namespace Stax\VisibilityLogic;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

final class Resources extends Singleton {

	/**
	 * @param $plugin_slug
	 *
	 * @return bool
	 */
	public function is_plugin_active( $plugin_slug ) {
		$active_plugins = apply_filters( 'active_plugins', get_option( 'active_plugins' ) );

		foreach ( $active_plugins as $plugin ) {
			if ( $plugin === $plugin_slug ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param $plugin_path
	 *
	 * @return bool
	 */
	public function is_plugin_installed( $plugin_path ) {
		$plugins = get_plugins();

		return isset( $plugins[ $plugin_path ] );
	}

	/**
	 * Load template
	 *
	 * @param $name
	 * @param array $args
	 * @param bool  $echo
	 *
	 * @return false|string|void
	 */
	public static function load_template( $name, $args = [], $echo = true ) {
		if ( ! $name ) {
			return;
		}

		extract( $args );

		ob_start();
		include STAX_VISIBILITY_PATH . trim( $name ) . '.php';

		if ( $echo ) {
			echo ob_get_clean();
		} else {
			return ob_get_clean();
		}
	}

	/**
	 * Get plugin slug
	 *
	 * @return string
	 */
	public static function get_slug() {
		return STAX_VISIBILITY_SLUG_PREFIX . 'addons';
	}

	/**
	 * Check if current page is
	 *
	 * @param $page
	 *
	 * @return bool
	 */
	public static function is_current_page( $page ) {
		$page = STAX_VISIBILITY_SLUG_PREFIX . $page;

		return isset( $_GET['page'] ) && $_GET['page'] === $page;
	}

	/**
	 * Get all visibility options
	 *
	 * @param boolean $with_pro
	 * @return array
	 */
	public static function get_all_widget_options( $with_pro = true ) {
		$options = [
			'user-role'    => [
				'name'  => __( 'User Role', 'visibility-logic-elementor' ),
				'pro'   => false,
				'class' => STAX_VISIBILITY_CORE_SETTINGS_PATH . 'UserRoleVisibility.php',
			],
			'user-meta'    => [
				'name'  => __( 'User Meta', 'visibility-logic-elementor' ),
				'pro'   => false,
				'class' => STAX_VISIBILITY_CORE_SETTINGS_PATH . 'UserMetaVisibility.php',
			],
			'date-time'    => [
				'name'  => __( 'Date & Time', 'visibility-logic-elementor' ),
				'pro'   => false,
				'class' => STAX_VISIBILITY_CORE_SETTINGS_PATH . 'DateTimeVisibility.php',
			],
			'browser-type' => [
				'name'  => __( 'Browser Type', 'visibility-logic-elementor' ),
				'pro'   => false,
				'class' => STAX_VISIBILITY_CORE_SETTINGS_PATH . 'BrowserTypeVisiblity.php',
			],
			'device-type'  => [
				'name'  => __( 'Device Type', 'visibility-logic-elementor' ),
				'pro'   => false,
				'class' => STAX_VISIBILITY_CORE_SETTINGS_PATH . 'DeviceTypeVisibility.php',
			],
			'acf'          => [
				'name'  => __( 'ACF Field', 'visibility-logic-elementor' ),
				'pro'   => false,
				'class' => STAX_VISIBILITY_CORE_SETTINGS_PATH . 'AcfVisibility.php',
			],

		];

		if ( $with_pro ) {
			$options = array_merge(
				$options,
				self::get_pro_widget_options()
			);
		}

		$options = apply_filters( 'stax/visibility/options', $options );

		$disabled_options = get_option( '_stax_visibility_disabled_options', [] );

		foreach ( $options as $slug => $option ) {
			$options[ $slug ]['status'] = ! isset( $disabled_options[ $slug ] );
		}

		return $options;
	}

	/**
	 * Get pro widget options
	 *
	 * @return array
	 */
	/**
	 * The answer of a condition that cannot be checked safely (a blocked value, a missing plugin): the one that
	 * hides the element, whatever the rule says (Show: not met, Hide: met).
	 *
	 * @param array $settings Element settings.
	 *
	 * @return bool
	 */
	public static function hiding_answer( $settings ) {
		return empty( $settings[ Singleton::SECTION_PREFIX . 'show_hide' ] );
	}

	/**
	 * User fields and meta keys a visibility rule may not read (credentials and secrets): a rule could otherwise
	 * be used to find out their values.
	 *
	 * @param string $key Field or meta key.
	 *
	 * @return bool
	 */
	public static function is_protected_field( $key ) {
		$key   = strtolower( (string) $key );
		$exact = [ 'user_pass', 'user_activation_key' ];
		$parts = [ 'password', 'passwd', 'secret', 'token', 'api_key', 'apikey', 'private_key', 'two_factor', 'totp', 'backup_codes' ];

		$protected = in_array( $key, $exact, true );

		foreach ( $parts as $part ) {
			$protected = $protected || false !== strpos( $key, $part );
		}

		/**
		 * Whether a field is protected from visibility rules.
		 *
		 * @param bool   $protected Protected.
		 * @param string $key       Field or meta key.
		 */
		return (bool) apply_filters( 'stax/visibility/protected_field', $protected, $key );
	}

	/**
	 * Element setting keys that switch on a Visibility Logic Pro condition.
	 *
	 * @return string[]
	 */
	public static function pro_condition_switches() {
		$switches = [];

		foreach ( [ 'ip_referrer', 'geo_location', 'advanced_user_meta', 'post', 'archive', 'conditional_tags', 'dynamic_conditions', 'woocommerce_users', 'edd_users', 'query_string', 'language', 'advanced_acf' ] as $condition ) {
			$switches[] = Singleton::SECTION_PREFIX . $condition . '_enabled';
		}

		return $switches;
	}

	public static function get_pro_widget_options() {
		return [
			'ip-referrer'        => [
				'name' => __( 'IP & Referrer', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
			'geo-location'       => [
				'name' => __( 'Geo Location', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
			'advanced-user-meta' => [
				'name' => __( 'Advanced User Meta', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
			'post-page'          => [
				'name' => __( 'Post & Page', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
			'archive'            => [
				'name' => __( 'Archive Pages', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
			'conditional-tags'   => [
				'name' => __( 'Conditional Tags', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
			'dynamic-conditions' => [
				'name' => __( 'Dynamic Conditions', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
			'woocommerce-users'  => [
				'name' => __( 'WooCommerce Users', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
			'edd-users'          => [
				'name' => __( 'EDD Users', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
			'fallback'           => [
				'name' => __( 'Fallback', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
			'query-string'       => [
				'name' => __( 'URL Parameters', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
			'language'           => [
				'name' => __( 'Language (WPML/Polylang)', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
			'advanced-acf'       => [
				'name' => __( 'Advanced ACF', 'visibility-logic-elementor' ),
				'pro'  => true,
			],
		];
	}

	/**
	 * Get user roles
	 *
	 * @return void
	 */
	public static function get_user_roles() {
		global $wp_roles;

		if ( ! isset( $wp_roles ) ) {
			$wp_roles = new \WP_Roles();
		}
		$all_roles      = $wp_roles->roles;
		$editable_roles = apply_filters( 'editable_roles', $all_roles );

		$data = [
			'ecl-guest' => 'Guests',
			'ecl-user'  => 'Logged in users',
		];

		foreach ( $editable_roles as $k => $role ) {
			$data[ $k ] = $role['name'];
		}

		return $data;
	}

	/**
	 * Get borwser type
	 *
	 * @return string
	 */
	/**
	 * Get device type based on User-Agent
	 *
	 * @return string desktop|tablet|mobile
	 */
	public static function get_device_type() {
		if ( ! isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return 'desktop';
		}

		$ua = $_SERVER['HTTP_USER_AGENT'];

		// Tablet detection (must come before mobile - some tablets contain "Mobile" in UA)
		$tablet_patterns = [
			'iPad',
			'Android(?!.*Mobile)',  // Android without "Mobile" = tablet
			'Kindle',
			'Silk',
			'PlayBook',
			'Tablet',
			'Nexus 7',
			'Nexus 10',
			'KFAPWI',
			'SM-T',
			'GT-P',
		];

		foreach ( $tablet_patterns as $pattern ) {
			if ( preg_match( '/' . $pattern . '/i', $ua ) ) {
				return 'tablet';
			}
		}

		// Mobile detection
		$mobile_patterns = [
			'Mobile',
			'Android.*Mobile',
			'iPhone',
			'iPod',
			'Opera Mini',
			'Opera Mobi',
			'Windows Phone',
			'BlackBerry',
			'BB10',
			'webOS',
		];

		foreach ( $mobile_patterns as $pattern ) {
			if ( preg_match( '/' . $pattern . '/i', $ua ) ) {
				return 'mobile';
			}
		}

		return 'desktop';
	}

	/**
	 * Get browser type
	 *
	 * @return string
	 */
	public static function get_browser_type() {
		if ( ! isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return 'is_unknown';
		}

		$ua = $_SERVER['HTTP_USER_AGENT'];

		// Check Edge first (contains Chrome/Safari in UA string)
		if ( stripos( $ua, 'Edge' ) !== false || stripos( $ua, 'Edg/' ) !== false ) {
			return 'is_edge';
		}

		global $is_lynx, $is_gecko, $is_IE, $is_opera, $is_NS4, $is_safari, $is_chrome, $is_iphone;

		if ( $is_iphone ) {
			return 'is_iphone';
		}
		if ( stripos( $ua, 'Android' ) !== false ) {
			return 'is_android';
		}
		if ( $is_chrome ) {
			return 'is_chrome';
		}
		if ( $is_safari ) {
			return 'is_safari';
		}
		if ( $is_gecko ) {
			return 'is_gecko';
		}
		if ( $is_opera ) {
			return 'is_opera';
		}
		if ( $is_IE ) {
			return 'is_ie';
		}
		if ( $is_lynx ) {
			return 'is_lynx';
		}
		if ( $is_NS4 ) {
			return 'is_ns4';
		}

		return 'is_unknown';
	}
}
