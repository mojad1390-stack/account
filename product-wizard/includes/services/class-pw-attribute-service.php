<?php
/**
 * سرویس مدیریت ویژگی‌های ووکامرس.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Attribute_Service
 */
class PW_Attribute_Service {

	/**
	 * دریافت همه ویژگی‌ها به همراه مقادیر.
	 *
	 * @return array
	 */
	public static function get_all() {
		if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
			return array();
		}

		$output = array();

		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );

			$terms = array();
			if ( taxonomy_exists( $taxonomy ) ) {
				$term_list = get_terms(
					array(
						'taxonomy'   => $taxonomy,
						'hide_empty' => false,
					)
				);

				if ( ! is_wp_error( $term_list ) ) {
					foreach ( $term_list as $term ) {
						$terms[] = array(
							'id'    => $term->term_id,
							'name'  => $term->name,
							'slug'  => $term->slug,
							'count' => $term->count,
						);
					}
				}
			}

			$output[] = array(
				'id'       => (int) $attribute->attribute_id,
				'name'     => $attribute->attribute_label,
				'slug'     => $attribute->attribute_name,
				'taxonomy' => $taxonomy,
				'type'     => $attribute->attribute_type,
				'orderby'  => $attribute->attribute_orderby,
				'archives' => (bool) $attribute->attribute_public,
				'terms'    => $terms,
			);
		}

		return $output;
	}

	/**
	 * ایجاد یا ویرایش ویژگی.
	 *
	 * @param array $params پارامترها.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save( $params ) {
		if ( ! function_exists( 'wc_create_attribute' ) ) {
			return new WP_Error( 'pw_no_woo', __( 'ووکامرس فعال نیست.', 'product-wizard' ), array( 'status' => 400 ) );
		}

		if ( ! current_user_can( 'manage_product_terms' ) && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'pw_forbidden', __( 'دسترسی ندارید.', 'product-wizard' ), array( 'status' => 403 ) );
		}

		$id   = isset( $params['id'] ) ? (int) $params['id'] : 0;
		$name = isset( $params['name'] ) ? sanitize_text_field( $params['name'] ) : '';

		if ( '' === trim( $name ) ) {
			return new WP_Error( 'pw_no_name', __( 'نام ویژگی الزامی است.', 'product-wizard' ), array( 'status' => 400 ) );
		}

		$args = array(
			'name'         => $name,
			'slug'         => isset( $params['slug'] ) && $params['slug'] ? sanitize_title( $params['slug'] ) : sanitize_title( $name ),
			'type'         => isset( $params['type'] ) ? sanitize_key( $params['type'] ) : 'select',
			'order_by'     => isset( $params['orderby'] ) ? sanitize_key( $params['orderby'] ) : 'menu_order',
			'has_archives' => ! empty( $params['archives'] ),
		);

		if ( $id ) {
			$result = wc_update_attribute( $id, $args );
		} else {
			$result = wc_create_attribute( $args );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$attribute_id = is_numeric( $result ) ? (int) $result : $id;
		$taxonomy     = wc_attribute_taxonomy_name_by_id( $attribute_id );

		// افزودن مقادیر پیشنهادی.
		if ( ! empty( $params['terms'] ) && is_array( $params['terms'] ) ) {
			// ثبت تکسونومی در همین درخواست تا wp_insert_term کار کند.
			if ( ! taxonomy_exists( $taxonomy ) ) {
				register_taxonomy( $taxonomy, 'product', array( 'hierarchical' => false, 'public' => false ) );
			}

			foreach ( $params['terms'] as $term_name ) {
				$term_name = sanitize_text_field( is_array( $term_name ) ? ( $term_name['name'] ?? '' ) : $term_name );
				if ( '' === $term_name ) {
					continue;
				}
				if ( ! term_exists( $term_name, $taxonomy ) ) {
					wp_insert_term( $term_name, $taxonomy );
				}
			}
		}

		delete_transient( 'wc_attribute_taxonomies' );
		if ( function_exists( 'WC_Cache_Helper::invalidate_cache_group' ) ) {
			WC_Cache_Helper::invalidate_cache_group( 'woocommerce-attributes' );
		}

		return rest_ensure_response(
			array(
				'success'  => true,
				'id'       => $attribute_id,
				'taxonomy' => $taxonomy,
				'message'  => __( 'ویژگی ذخیره شد.', 'product-wizard' ),
			)
		);
	}

	/**
	 * حذف ویژگی.
	 *
	 * @param int $id شناسه.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function delete( $id ) {
		if ( ! function_exists( 'wc_delete_attribute' ) ) {
			return new WP_Error( 'pw_no_woo', __( 'ووکامرس فعال نیست.', 'product-wizard' ), array( 'status' => 400 ) );
		}

		if ( ! current_user_can( 'manage_product_terms' ) && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'pw_forbidden', __( 'دسترسی ندارید.', 'product-wizard' ), array( 'status' => 403 ) );
		}

		wc_delete_attribute( $id );
		delete_transient( 'wc_attribute_taxonomies' );

		return rest_ensure_response( array( 'success' => true, 'id' => $id ) );
	}

	/**
	 * افزودن مقدار (ترم) به یک ویژگی.
	 *
	 * @param string $taxonomy تکسونومی.
	 * @param string $name     نام.
	 * @return array|WP_Error
	 */
	public static function add_term( $taxonomy, $name ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return new WP_Error( 'pw_bad_tax', __( 'ویژگی یافت نشد.', 'product-wizard' ) );
		}

		$result = wp_insert_term( sanitize_text_field( $name ), $taxonomy );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$term = get_term( $result['term_id'], $taxonomy );

		return array(
			'id'   => $term->term_id,
			'name' => $term->name,
			'slug' => $term->slug,
		);
	}
}
