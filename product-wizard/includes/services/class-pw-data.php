<?php
/**
 * لایه داده: خواندن و نوشتن محصولات، نوشته‌ها، دسته‌ها و ویژگی‌ها.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Data
 */
class PW_Data {

	/**
	 * آمار داشبورد.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_stats() {
		$product_type = PW_Helpers::product_post_type();

		$posts    = wp_count_posts( 'post' );
		$products = 'post' !== $product_type ? wp_count_posts( $product_type ) : $posts;

		$stats = array(
			'posts'     => array(
				'publish' => (int) $posts->publish,
				'draft'   => (int) $posts->draft,
				'pending' => (int) $posts->pending,
			),
			'products'  => array(
				'publish' => (int) $products->publish,
				'draft'   => (int) $products->draft,
				'pending' => (int) $products->pending,
			),
			'hasWoo'    => PW_Helpers::has_woocommerce(),
			'terms'     => array(
				'categories' => (int) wp_count_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) ),
				'tags'       => (int) wp_count_terms( array( 'taxonomy' => 'post_tag', 'hide_empty' => false ) ),
			),
			'recent'    => array(),
			'lowStock'  => array(),
		);

		if ( PW_Helpers::has_woocommerce() ) {
			$stats['terms']['productCats'] = (int) wp_count_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
			$stats['terms']['attributes']  = count( wc_get_attribute_taxonomies() );
		}

		$recent = get_posts(
			array(
				'post_type'      => array_unique( array( 'post', $product_type ) ),
				'posts_per_page' => 8,
				'post_status'    => array( 'publish', 'draft', 'pending' ),
			)
		);

		foreach ( $recent as $post ) {
			$stats['recent'][] = PW_Helpers::format_post( $post );
		}

		/**
		 * فیلتر آمار داشبورد.
		 *
		 * @param array $stats آمار.
		 */
		return rest_ensure_response( apply_filters( 'pw_dashboard_stats', $stats ) );
	}

	/**
	 * لیست آیتم‌ها.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response
	 */
	public static function get_items( $request ) {
		$type   = sanitize_key( $request->get_param( 'type' ) );
		$search = sanitize_text_field( (string) $request->get_param( 'search' ) );
		$status = sanitize_key( (string) $request->get_param( 'status' ) );
		$page   = max( 1, (int) $request->get_param( 'page' ) );
		$per    = min( 50, max( 1, (int) $request->get_param( 'per' ) ) );

		if ( 'product' === $type ) {
			$type = PW_Helpers::product_post_type();
		}

		if ( ! post_type_exists( $type ) ) {
			$type = 'post';
		}

		$args = array(
			'post_type'      => $type,
			'posts_per_page' => $per,
			'paged'          => $page,
			'post_status'    => 'any' === $status ? array( 'publish', 'draft', 'pending', 'private', 'future' ) : $status,
			's'              => $search,
		);

		$term_id = (int) $request->get_param( 'term' );
		$tax     = sanitize_key( (string) $request->get_param( 'taxonomy' ) );
		if ( $term_id && $tax ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => $tax,
					'field'    => 'term_id',
					'terms'    => $term_id,
				),
			);
		}

		$query = new WP_Query( $args );
		$items = array();

		foreach ( $query->posts as $post ) {
			$items[] = PW_Helpers::format_post( $post );
		}

		return rest_ensure_response(
			array(
				'items' => $items,
				'total' => (int) $query->found_posts,
				'pages' => (int) $query->max_num_pages,
				'page'  => $page,
			)
		);
	}

	/**
	 * دریافت یک آیتم کامل برای ویرایش.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_item( $request ) {
		$id   = (int) $request['id'];
		$post = get_post( $id );

		if ( ! $post ) {
			return new WP_Error( 'pw_not_found', __( 'مورد یافت نشد.', 'product-wizard' ), array( 'status' => 404 ) );
		}

		if ( ! current_user_can( 'edit_post', $id ) ) {
			return new WP_Error( 'pw_forbidden', __( 'دسترسی ندارید.', 'product-wizard' ), array( 'status' => 403 ) );
		}

		$thumb_id = get_post_thumbnail_id( $id );

		$data = array(
			'id'        => $post->ID,
			'title'     => $post->post_title,
			'content'   => $post->post_content,
			'excerpt'   => $post->post_excerpt,
			'status'    => $post->post_status,
			'type'      => $post->post_type,
			'slug'      => $post->post_name,
			'date'      => $post->post_date,
			'thumbId'   => $thumb_id ? (int) $thumb_id : 0,
			'thumbUrl'  => $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'medium' ) : '',
			'terms'     => array(),
			'gallery'   => array(),
			'meta'      => array(),
		);

		foreach ( get_object_taxonomies( $post->post_type ) as $tax ) {
			$terms = wp_get_object_terms( $id, $tax, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terms ) ) {
				$data['terms'][ $tax ] = array_map( 'intval', $terms );
			}
		}

		if ( PW_Helpers::has_woocommerce() && 'product' === $post->post_type ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				$data['meta'] = array(
					'regularPrice'  => $product->get_regular_price(),
					'salePrice'     => $product->get_sale_price(),
					'sku'           => $product->get_sku(),
					'manageStock'   => $product->get_manage_stock(),
					'stock'         => $product->get_stock_quantity(),
					'stockStatus'   => $product->get_stock_status(),
					'weight'        => $product->get_weight(),
					'length'        => $product->get_length(),
					'width'         => $product->get_width(),
					'height'        => $product->get_height(),
					'shippingClass' => $product->get_shipping_class_id(),
					'virtual'       => $product->is_virtual(),
					'downloadable'  => $product->is_downloadable(),
					'productType'   => $product->get_type(),
				);

				$gallery = $product->get_gallery_image_ids();
				foreach ( $gallery as $gid ) {
					$data['gallery'][] = array(
						'id'  => (int) $gid,
						'url' => wp_get_attachment_image_url( $gid, 'thumbnail' ),
					);
				}

				$attrs = array();
				foreach ( $product->get_attributes() as $attr ) {
					if ( $attr->is_taxonomy() ) {
						$attrs[] = array(
							'taxonomy'  => $attr->get_name(),
							'terms'     => $attr->get_options(),
							'visible'   => $attr->get_visible(),
							'variation' => $attr->get_variation(),
						);
					} else {
						$attrs[] = array(
							'name'      => $attr->get_name(),
							'values'    => $attr->get_options(),
							'visible'   => $attr->get_visible(),
							'variation' => $attr->get_variation(),
							'custom'    => true,
						);
					}
				}
				$data['attributes'] = $attrs;
			}
		}

		/**
		 * فیلتر داده آیتم.
		 *
		 * @param array   $data داده.
		 * @param WP_Post $post پست.
		 */
		return rest_ensure_response( apply_filters( 'pw_get_item_data', $data, $post ) );
	}

	/**
	 * ذخیره آیتم (ایجاد یا ویرایش).
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save_item( $request ) {
		$params = $request->get_json_params();
		if ( empty( $params ) ) {
			$params = $request->get_params();
		}

		$id   = isset( $params['id'] ) ? (int) $params['id'] : 0;
		$type = isset( $params['type'] ) ? sanitize_key( $params['type'] ) : 'post';

		if ( 'product' === $type ) {
			$type = PW_Helpers::product_post_type();
		}

		if ( ! post_type_exists( $type ) ) {
			return new WP_Error( 'pw_bad_type', __( 'نوع محتوا نامعتبر است.', 'product-wizard' ), array( 'status' => 400 ) );
		}

		$title = isset( $params['title'] ) ? sanitize_text_field( $params['title'] ) : '';
		if ( '' === trim( $title ) ) {
			return new WP_Error( 'pw_no_title', __( 'عنوان الزامی است.', 'product-wizard' ), array( 'status' => 400 ) );
		}

		$status  = isset( $params['status'] ) ? sanitize_key( $params['status'] ) : PW_Settings::get( 'default_status', 'draft' );
		$allowed = array( 'draft', 'publish', 'pending', 'private' );
		if ( ! in_array( $status, $allowed, true ) ) {
			$status = 'draft';
		}

		if ( 'publish' === $status && ! current_user_can( 'publish_posts' ) ) {
			$status = 'pending';
		}

		$postarr = array(
			'post_type'    => $type,
			'post_title'   => $title,
			'post_content' => isset( $params['content'] ) ? wp_kses_post( $params['content'] ) : '',
			'post_excerpt' => isset( $params['excerpt'] ) ? wp_kses_post( $params['excerpt'] ) : '',
			'post_status'  => $status,
		);

		if ( ! empty( $params['slug'] ) ) {
			$postarr['post_name'] = sanitize_title( $params['slug'] );
		}

		if ( $id ) {
			if ( ! current_user_can( 'edit_post', $id ) ) {
				return new WP_Error( 'pw_forbidden', __( 'دسترسی ندارید.', 'product-wizard' ), array( 'status' => 403 ) );
			}
			$postarr['ID'] = $id;
			$result        = wp_update_post( $postarr, true );
		} else {
			$result = wp_insert_post( $postarr, true );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$id = (int) $result;

		// تصویر شاخص.
		if ( isset( $params['thumbId'] ) ) {
			$thumb = (int) $params['thumbId'];
			if ( $thumb > 0 ) {
				set_post_thumbnail( $id, $thumb );
			} else {
				delete_post_thumbnail( $id );
			}
		}

		// تکسونومی‌ها.
		if ( ! empty( $params['terms'] ) && is_array( $params['terms'] ) ) {
			foreach ( $params['terms'] as $taxonomy => $terms ) {
				$taxonomy = sanitize_key( $taxonomy );
				if ( ! taxonomy_exists( $taxonomy ) ) {
					continue;
				}

				$tax_obj = get_taxonomy( $taxonomy );
				if ( $tax_obj && $tax_obj->hierarchical ) {
					$terms = array_map( 'intval', (array) $terms );
				} else {
					$terms = array_map( 'sanitize_text_field', (array) $terms );
				}

				wp_set_object_terms( $id, $terms, $taxonomy, false );
			}
		}

		// داده‌های ووکامرس.
		if ( PW_Helpers::has_woocommerce() && 'product' === $type ) {
			PW_Product_Service::save_product_data( $id, $params );
		}

		// متاهای دلخواه.
		if ( ! empty( $params['customMeta'] ) && is_array( $params['customMeta'] ) ) {
			foreach ( $params['customMeta'] as $key => $value ) {
				$key = sanitize_key( $key );
				if ( $key && ! is_protected_meta( $key ) ) {
					update_post_meta( $id, $key, sanitize_text_field( $value ) );
				}
			}
		}

		/**
		 * پس از ذخیره آیتم.
		 *
		 * @param int   $id     شناسه.
		 * @param array $params پارامترها.
		 */
		do_action( 'pw_item_saved', $id, $params );

		return rest_ensure_response(
			array(
				'success' => true,
				'id'      => $id,
				'status'  => get_post_status( $id ),
				'link'    => get_permalink( $id ),
				'editUrl' => PW_Router::get_url( 'product' === $type ? 'product' : 'post', array( 'id' => $id ) ),
				'message' => __( 'با موفقیت ذخیره شد.', 'product-wizard' ),
			)
		);
	}

	/**
	 * حذف آیتم.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function delete_item( $request ) {
		$id = (int) $request['id'];

		if ( ! current_user_can( 'delete_post', $id ) ) {
			return new WP_Error( 'pw_forbidden', __( 'دسترسی ندارید.', 'product-wizard' ), array( 'status' => 403 ) );
		}

		$force = (bool) $request->get_param( 'force' );
		$done  = wp_delete_post( $id, $force );

		if ( ! $done ) {
			return new WP_Error( 'pw_delete_failed', __( 'حذف انجام نشد.', 'product-wizard' ), array( 'status' => 500 ) );
		}

		return rest_ensure_response( array( 'success' => true, 'id' => $id ) );
	}

	/**
	 * دریافت ترم‌ها.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response
	 */
	public static function get_terms( $request ) {
		$taxonomy = sanitize_key( (string) $request->get_param( 'taxonomy' ) );

		if ( $taxonomy ) {
			return rest_ensure_response( PW_Helpers::get_terms_tree( $taxonomy ) );
		}

		$post_type = sanitize_key( (string) $request->get_param( 'postType' ) );
		$post_type = $post_type ? $post_type : 'post';
		if ( 'product' === $post_type ) {
			$post_type = PW_Helpers::product_post_type();
		}

		return rest_ensure_response( PW_Helpers::get_taxonomies_for( $post_type ) );
	}

	/**
	 * ایجاد یا ویرایش ترم.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save_term( $request ) {
		$params = $request->get_json_params();
		if ( empty( $params ) ) {
			$params = $request->get_params();
		}

		$taxonomy = isset( $params['taxonomy'] ) ? sanitize_key( $params['taxonomy'] ) : '';
		$name     = isset( $params['name'] ) ? sanitize_text_field( $params['name'] ) : '';
		$id       = isset( $params['id'] ) ? (int) $params['id'] : 0;
		$parent   = isset( $params['parent'] ) ? (int) $params['parent'] : 0;
		$slug     = isset( $params['slug'] ) ? sanitize_title( $params['slug'] ) : '';
		$desc     = isset( $params['description'] ) ? sanitize_textarea_field( $params['description'] ) : '';

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return new WP_Error( 'pw_bad_tax', __( 'دسته‌بندی نامعتبر است.', 'product-wizard' ), array( 'status' => 400 ) );
		}

		$tax_obj = get_taxonomy( $taxonomy );
		if ( ! current_user_can( $tax_obj->cap->manage_terms ) ) {
			return new WP_Error( 'pw_forbidden', __( 'دسترسی ندارید.', 'product-wizard' ), array( 'status' => 403 ) );
		}

		if ( '' === trim( $name ) ) {
			return new WP_Error( 'pw_no_name', __( 'نام الزامی است.', 'product-wizard' ), array( 'status' => 400 ) );
		}

		$args = array(
			'parent'      => $parent,
			'description' => $desc,
		);

		if ( $slug ) {
			$args['slug'] = $slug;
		}

		if ( $id ) {
			$args['name'] = $name;
			$result       = wp_update_term( $id, $taxonomy, $args );
		} else {
			$result = wp_insert_term( $name, $taxonomy, $args );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$term = get_term( $result['term_id'], $taxonomy );

		return rest_ensure_response(
			array(
				'success' => true,
				'term'    => array(
					'id'     => $term->term_id,
					'name'   => $term->name,
					'slug'   => $term->slug,
					'parent' => $term->parent,
					'count'  => $term->count,
				),
			)
		);
	}

	/**
	 * حذف ترم.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function delete_term( $request ) {
		$id       = (int) $request['id'];
		$taxonomy = sanitize_key( (string) $request->get_param( 'taxonomy' ) );

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return new WP_Error( 'pw_bad_tax', __( 'دسته‌بندی نامعتبر است.', 'product-wizard' ), array( 'status' => 400 ) );
		}

		$tax_obj = get_taxonomy( $taxonomy );
		if ( ! current_user_can( $tax_obj->cap->delete_terms ) ) {
			return new WP_Error( 'pw_forbidden', __( 'دسترسی ندارید.', 'product-wizard' ), array( 'status' => 403 ) );
		}

		$result = wp_delete_term( $id, $taxonomy );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( array( 'success' => true, 'id' => $id ) );
	}

	/**
	 * دریافت ویژگی‌های ووکامرس.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_attributes() {
		return rest_ensure_response( PW_Attribute_Service::get_all() );
	}

	/**
	 * ذخیره ویژگی.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save_attribute( $request ) {
		$params = $request->get_json_params();
		if ( empty( $params ) ) {
			$params = $request->get_params();
		}

		return PW_Attribute_Service::save( $params );
	}

	/**
	 * حذف ویژگی.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function delete_attribute( $request ) {
		return PW_Attribute_Service::delete( (int) $request['id'] );
	}

	/**
	 * دریافت رسانه‌ها.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response
	 */
	public static function get_media( $request ) {
		$page   = max( 1, (int) $request->get_param( 'page' ) );
		$search = sanitize_text_field( (string) $request->get_param( 'search' ) );

		$query = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'image',
				'posts_per_page' => 24,
				'paged'          => $page,
				's'              => $search,
			)
		);

		$items = array();
		foreach ( $query->posts as $post ) {
			$items[] = array(
				'id'    => $post->ID,
				'title' => $post->post_title,
				'url'   => wp_get_attachment_image_url( $post->ID, 'medium' ),
				'full'  => wp_get_attachment_url( $post->ID ),
			);
		}

		return rest_ensure_response(
			array(
				'items' => $items,
				'pages' => (int) $query->max_num_pages,
			)
		);
	}
}
