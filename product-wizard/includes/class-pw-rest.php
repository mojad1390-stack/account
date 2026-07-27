<?php
/**
 * مسیرهای REST API.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Rest
 */
class PW_Rest {

	/**
	 * فضای نام.
	 */
	const REST_NAMESPACE = 'product-wizard/v1';

	/**
	 * راه‌اندازی.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * بررسی دسترسی پایه.
	 *
	 * @return bool
	 */
	public static function check_permission() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * ثبت مسیرها.
	 *
	 * @return void
	 */
	public function register_routes() {
		// مسیرهای هسته.
		register_rest_route(
			self::REST_NAMESPACE,
			'/stats',
			array(
				'methods'             => 'GET',
				'callback'            => array( 'PW_Data', 'get_stats' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/items',
			array(
				'methods'             => 'GET',
				'callback'            => array( 'PW_Data', 'get_items' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
				'args'                => array(
					'type'   => array( 'default' => 'post' ),
					'search' => array( 'default' => '' ),
					'status' => array( 'default' => 'any' ),
					'page'   => array( 'default' => 1 ),
					'per'    => array( 'default' => 12 ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/item/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( 'PW_Data', 'get_item' ),
					'permission_callback' => array( __CLASS__, 'check_permission' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( 'PW_Data', 'delete_item' ),
					'permission_callback' => array( __CLASS__, 'check_permission' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( 'PW_Data', 'save_item' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/terms',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( 'PW_Data', 'get_terms' ),
					'permission_callback' => array( __CLASS__, 'check_permission' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( 'PW_Data', 'save_term' ),
					'permission_callback' => array( __CLASS__, 'check_permission' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/terms/(?P<id>\d+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( 'PW_Data', 'delete_term' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/attributes',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( 'PW_Data', 'get_attributes' ),
					'permission_callback' => array( __CLASS__, 'check_permission' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( 'PW_Data', 'save_attribute' ),
					'permission_callback' => array( __CLASS__, 'check_permission' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/attributes/(?P<id>\d+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( 'PW_Data', 'delete_attribute' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/media',
			array(
				'methods'             => 'GET',
				'callback'            => array( 'PW_Data', 'get_media' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
			)
		);

		// مسیرهای ماژول‌ها.
		foreach ( PW_Modules::all() as $module ) {
			foreach ( $module->get_rest_routes() as $route ) {
				$cap = isset( $route['capability'] ) ? $route['capability'] : $module->get_capability();

				register_rest_route(
					self::REST_NAMESPACE,
					'/' . ltrim( $route['route'], '/' ),
					array(
						'methods'             => isset( $route['methods'] ) ? $route['methods'] : 'GET',
						'callback'            => $route['callback'],
						'args'                => isset( $route['args'] ) ? $route['args'] : array(),
						'permission_callback' => static function () use ( $cap ) {
							return current_user_can( $cap );
						},
					)
				);
			}
		}

		/**
		 * ثبت مسیرهای اضافی.
		 *
		 * @param string $namespace فضای نام.
		 */
		do_action( 'pw_register_rest_routes', self::REST_NAMESPACE );
	}
}
