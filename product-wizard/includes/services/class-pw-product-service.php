<?php
/**
 * سرویس ذخیره داده‌های محصول ووکامرس.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Product_Service
 */
class PW_Product_Service {

	/**
	 * ذخیره اطلاعات محصول.
	 *
	 * @param int   $id     شناسه محصول.
	 * @param array $params پارامترها.
	 * @return void
	 */
	public static function save_product_data( $id, $params ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		$meta = isset( $params['meta'] ) && is_array( $params['meta'] ) ? $params['meta'] : array();
		$type = isset( $meta['productType'] ) ? sanitize_key( $meta['productType'] ) : 'simple';

		$classname = WC_Product_Factory::get_product_classname( $id, $type );
		$product   = new $classname( $id );

		if ( isset( $meta['regularPrice'] ) ) {
			$product->set_regular_price( PW_Helpers::sanitize_price( $meta['regularPrice'] ) );
		}

		if ( isset( $meta['salePrice'] ) ) {
			$product->set_sale_price( PW_Helpers::sanitize_price( $meta['salePrice'] ) );
		}

		if ( isset( $meta['sku'] ) ) {
			$sku = sanitize_text_field( $meta['sku'] );
			try {
				$product->set_sku( $sku );
			} catch ( Exception $e ) {
				// SKU تکراری؛ نادیده گرفته می‌شود.
			}
		}

		if ( isset( $meta['manageStock'] ) ) {
			$product->set_manage_stock( (bool) $meta['manageStock'] );
		}

		if ( isset( $meta['stock'] ) && '' !== $meta['stock'] ) {
			$product->set_stock_quantity( (int) PW_Helpers::fix_numbers( $meta['stock'] ) );
		}

		if ( isset( $meta['stockStatus'] ) ) {
			$status = sanitize_key( $meta['stockStatus'] );
			if ( in_array( $status, array( 'instock', 'outofstock', 'onbackorder' ), true ) ) {
				$product->set_stock_status( $status );
			}
		}

		foreach ( array( 'weight', 'length', 'width', 'height' ) as $dim ) {
			if ( isset( $meta[ $dim ] ) ) {
				$setter = 'set_' . $dim;
				$product->$setter( PW_Helpers::sanitize_price( $meta[ $dim ] ) );
			}
		}

		if ( isset( $meta['virtual'] ) ) {
			$product->set_virtual( (bool) $meta['virtual'] );
		}

		if ( isset( $meta['downloadable'] ) ) {
			$product->set_downloadable( (bool) $meta['downloadable'] );
		}

		if ( isset( $meta['shippingClass'] ) && $meta['shippingClass'] ) {
			$product->set_shipping_class_id( (int) $meta['shippingClass'] );
		}

		// گالری تصاویر.
		if ( isset( $params['gallery'] ) && is_array( $params['gallery'] ) ) {
			$gallery = array();
			foreach ( $params['gallery'] as $item ) {
				$gid = is_array( $item ) ? ( isset( $item['id'] ) ? (int) $item['id'] : 0 ) : (int) $item;
				if ( $gid > 0 ) {
					$gallery[] = $gid;
				}
			}
			$product->set_gallery_image_ids( $gallery );
		}

		// ویژگی‌ها.
		if ( isset( $params['attributes'] ) && is_array( $params['attributes'] ) ) {
			$product->set_attributes( self::build_attributes( $params['attributes'] ) );
		}

		$product->save();

		/**
		 * پس از ذخیره محصول.
		 *
		 * @param WC_Product $product محصول.
		 * @param array      $params  پارامترها.
		 */
		do_action( 'pw_product_saved', $product, $params );
	}

	/**
	 * ساخت آرایه ویژگی‌های ووکامرس.
	 *
	 * @param array $input ورودی.
	 * @return array
	 */
	protected static function build_attributes( $input ) {
		$attributes = array();
		$position   = 0;

		foreach ( $input as $item ) {
			$attribute = new WC_Product_Attribute();
			$attribute->set_position( $position );
			$attribute->set_visible( isset( $item['visible'] ) ? (bool) $item['visible'] : true );
			$attribute->set_variation( isset( $item['variation'] ) ? (bool) $item['variation'] : false );

			$is_custom = ! empty( $item['custom'] ) || empty( $item['taxonomy'] );

			if ( ! $is_custom ) {
				$taxonomy = sanitize_key( $item['taxonomy'] );
				if ( ! taxonomy_exists( $taxonomy ) ) {
					continue;
				}

				$term_ids = array();
				foreach ( (array) $item['terms'] as $term ) {
					if ( is_numeric( $term ) ) {
						$term_ids[] = (int) $term;
					} else {
						$term_obj = get_term_by( 'name', sanitize_text_field( $term ), $taxonomy );
						if ( ! $term_obj ) {
							$new = wp_insert_term( sanitize_text_field( $term ), $taxonomy );
							if ( ! is_wp_error( $new ) ) {
								$term_ids[] = (int) $new['term_id'];
							}
						} else {
							$term_ids[] = (int) $term_obj->term_id;
						}
					}
				}

				if ( empty( $term_ids ) ) {
					continue;
				}

				$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
				$attribute->set_name( $taxonomy );
				$attribute->set_options( $term_ids );
			} else {
				$name = isset( $item['name'] ) ? sanitize_text_field( $item['name'] ) : '';
				if ( '' === $name ) {
					continue;
				}

				$values = array();
				foreach ( (array) ( isset( $item['values'] ) ? $item['values'] : array() ) as $value ) {
					$value = sanitize_text_field( $value );
					if ( '' !== $value ) {
						$values[] = $value;
					}
				}

				if ( empty( $values ) ) {
					continue;
				}

				$attribute->set_id( 0 );
				$attribute->set_name( $name );
				$attribute->set_options( $values );
			}

			$attributes[] = $attribute;
			$position++;
		}

		return $attributes;
	}
}
