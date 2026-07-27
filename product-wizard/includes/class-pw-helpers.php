<?php
/**
 * توابع کمکی.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Helpers
 */
class PW_Helpers {

	/**
	 * آیا ووکامرس فعال است.
	 *
	 * @return bool
	 */
	public static function has_woocommerce() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * نماد واحد پول.
	 *
	 * @return string
	 */
	public static function get_currency_symbol() {
		if ( function_exists( 'get_woocommerce_currency_symbol' ) ) {
			return html_entity_decode( get_woocommerce_currency_symbol() );
		}
		return __( 'تومان', 'product-wizard' );
	}

	/**
	 * نوع پست محصول.
	 *
	 * @return string
	 */
	public static function product_post_type() {
		/**
		 * فیلتر نوع پست محصول.
		 *
		 * @param string $type نوع.
		 */
		return apply_filters( 'pw_product_post_type', self::has_woocommerce() ? 'product' : 'post' );
	}

	/**
	 * ساختار ساده یک پست برای JS.
	 *
	 * @param WP_Post $post پست.
	 * @return array
	 */
	public static function format_post( $post ) {
		$thumb_id = get_post_thumbnail_id( $post->ID );

		$data = array(
			'id'        => $post->ID,
			'title'     => $post->post_title ? $post->post_title : __( '(بدون عنوان)', 'product-wizard' ),
			'status'    => $post->post_status,
			'type'      => $post->post_type,
			'date'      => get_the_date( 'Y/m/d', $post ),
			'dateHuman' => human_time_diff( get_post_timestamp( $post ), current_time( 'timestamp' ) ),
			'excerpt'   => wp_trim_words( wp_strip_all_tags( $post->post_content ), 18 ),
			'thumb'     => $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'medium' ) : '',
			'author'    => get_the_author_meta( 'display_name', $post->post_author ),
			'link'      => get_permalink( $post ),
			'editUrl'   => PW_Router::get_url( 'post' === $post->post_type ? 'post' : 'product', array( 'id' => $post->ID ) ),
		);

		if ( self::has_woocommerce() && 'product' === $post->post_type ) {
			$product = wc_get_product( $post->ID );
			if ( $product ) {
				$data['price']       = $product->get_price();
				$data['priceHtml']   = wp_strip_all_tags( $product->get_price_html() );
				$data['sku']         = $product->get_sku();
				$data['stock']       = $product->get_stock_quantity();
				$data['stockStatus'] = $product->get_stock_status();
			}
		}

		/**
		 * فیلتر داده‌های پست.
		 *
		 * @param array   $data داده.
		 * @param WP_Post $post پست.
		 */
		return apply_filters( 'pw_format_post', $data, $post );
	}

	/**
	 * تبدیل اعداد فارسی به انگلیسی.
	 *
	 * @param string $value مقدار.
	 * @return string
	 */
	public static function fix_numbers( $value ) {
		$persian = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$arabic  = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
		$english = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );

		$value = str_replace( $persian, $english, (string) $value );
		$value = str_replace( $arabic, $english, $value );

		return $value;
	}

	/**
	 * پاک‌سازی قیمت.
	 *
	 * @param mixed $value مقدار.
	 * @return string
	 */
	public static function sanitize_price( $value ) {
		$value = self::fix_numbers( $value );
		$value = str_replace( array( ',', '،', ' ' ), '', $value );
		$value = preg_replace( '/[^0-9.\-]/', '', $value );
		return '' === $value ? '' : (string) $value;
	}

	/**
	 * دریافت لیست تکسونومی به صورت درختی.
	 *
	 * @param string $taxonomy تکسونومی.
	 * @return array
	 */
	public static function get_terms_tree( $taxonomy ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => 500,
			)
		);

		if ( is_wp_error( $terms ) ) {
			return array();
		}

		$output = array();
		foreach ( $terms as $term ) {
			$output[] = array(
				'id'     => $term->term_id,
				'name'   => $term->name,
				'slug'   => $term->slug,
				'parent' => $term->parent,
				'count'  => $term->count,
			);
		}

		return $output;
	}

	/**
	 * تکسونومی‌های مرتبط با یک نوع پست.
	 *
	 * @param string $post_type نوع پست.
	 * @return array
	 */
	public static function get_taxonomies_for( $post_type ) {
		$taxes  = get_object_taxonomies( $post_type, 'objects' );
		$output = array();

		foreach ( $taxes as $tax ) {
			if ( ! $tax->public && ! $tax->show_ui ) {
				continue;
			}

			if ( 0 === strpos( $tax->name, 'pa_' ) ) {
				continue; // ویژگی‌های ووکامرس جدا مدیریت می‌شوند.
			}

			$output[] = array(
				'name'         => $tax->name,
				'label'        => $tax->labels->name,
				'hierarchical' => $tax->hierarchical,
				'terms'        => self::get_terms_tree( $tax->name ),
			);
		}

		return $output;
	}
}
