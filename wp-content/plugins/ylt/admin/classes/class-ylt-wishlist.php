<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Ylt_Wishlist {

    /**
     * Get all wishlists for current user
     */
    public function get_wishlists($request)
    {
        try {
            $user = wp_get_current_user();
            $wishlists = YITH_WCWL()->get_wishlists(array(
                'user_id' => $user->ID,
                'orderby' => 'dateadded',
                'order' => 'DESC'
            ));

            $response = array();
            foreach ($wishlists as $wishlist) {
                $response = $this->prepare_wishlist_data($wishlist);
            }

            return new WP_REST_Response($response, 200);
        } catch (Exception $e) {
            return new WP_Error(
                'wishlist_error',
                $e->getMessage(),
                array('status' => 400)
            );
        }
    }

    /**
     * Get single wishlist
     */
    public function get_wishlist($request)
    {
        try {
            $token = $request->get_param('token');
            $wishlist = YITH_WCWL_Wishlist_Factory::get_wishlist($token);

            if (!$wishlist) {
                return new WP_Error(
                    'not_found',
                    'Wishlist not found',
                    array('status' => 404)
                );
            }

            return new WP_REST_Response(
                $this->prepare_wishlist_data($wishlist),
                200
            );
        } catch (Exception $e) {
            return new WP_Error(
                'wishlist_error',
                $e->getMessage(),
                array('status' => 400)
            );
        }
    }

    /**
     * Create new wishlist
     */
    public function create_wishlist($request)
    {
        try {
            $user = wp_get_current_user();
            $params = $request->get_json_params();

            $name = sanitize_text_field($params['name'] ?? '');
            $privacy = isset($params['privacy']) ? (int) $params['privacy'] : 0;

            if (empty($name)) {
                return new WP_Error(
                    'invalid_parameter',
                    'Wishlist name is required',
                    array('status' => 400)
                );
            }

            $wishlist = new YITH_WCWL_Wishlist();
            $wishlist->set_name($name);
            $wishlist->set_privacy($privacy);
            $wishlist->set_user_id($user->ID);
            $wishlist->set_date_added(current_time('mysql'));
            $wishlist->save();

            if (is_wp_error($wishlist)) {
                return new WP_Error(
                    'creation_failed',
                    $wishlist->get_error_message(),
                    array('status' => 400)
                );
            }

            return new WP_REST_Response(
                $this->prepare_wishlist_data($wishlist),
                201
            );
        } catch (Exception $e) {
            return new WP_Error(
                'wishlist_error',
                $e->getMessage(),
                array('status' => 400)
            );
        }
    }

    /**
     * Add product to wishlist
     */
    public function add_to_wishlist($request)
    {
        try {
            global $wpdb;
            $user_id = get_current_user_id();
            $params = $request->get_json_params();

            $product_id = isset($params['product_id']) ? (int) $params['product_id'] : 0;
            $quantity = isset($params['quantity']) ? (int) $params['quantity'] : 1;

            if (!$product_id) {
                return new WP_Error(
                    'invalid_parameter',
                    'Product ID is required',
                    array('status' => 400)
                );
            }

            $sql = "SELECT wishlist_token FROM {$wpdb->prefix}yith_wcwl_lists WHERE user_id = " . $user_id;
            $token = $wpdb->get_var($sql);
            if(empty($token)) {
                $wishlist = new YITH_WCWL_Wishlist();
                $wishlist->set_name("YLT Salon User Wishlist - ".$user_id);
                $wishlist->set_privacy(1);
                $wishlist->set_user_id($user_id);
                $wishlist->set_date_added(current_time('mysql'));
                $wishlist->save();
            } else {
                $wishlist = YITH_WCWL_Wishlist_Factory::get_wishlist($token);
            }
            if (!$wishlist) {
                return new WP_Error(
                    'not_found',
                    'Wishlist not found',
                    array('status' => 404)
                );
            }

            $item = new YITH_WCWL_Wishlist_Item();
            $item->set_wishlist_id( $wishlist->get_id() );
            $item->set_product_id( $product_id );
            $item->set_quantity( $quantity );
            $item->set_user_id( $wishlist->get_user_id() );
            $item->set_date_added( current_time('mysql') );

            $wishlist->add_item( $item );
            $added = $wishlist->save();

            if (is_wp_error($added)) {
                return new WP_Error(
                    'add_failed',
                    $added->get_error_message(),
                    array('status' => 400)
                );
            }

            return new WP_REST_Response(array(
                'message' => 'Product added successfully',
                'product_id' => $product_id,
                'wishlist_token' => $token,
                'wishlist' => $this->prepare_wishlist_data($wishlist)
            ), 200);
        } catch (Exception $e) {
            return new WP_Error(
                'wishlist_error',
                $e->getMessage(),
                array('status' => 400)
            );
        }
    }

    /**
     * Remove product from wishlist
     */
    public function remove_from_wishlist($request)
    {
        try {
            $token = $request->get_param('token');
            $item_id = (int) $request->get_param('item_id');

            $wishlist = YITH_WCWL_Wishlist_Factory::get_wishlist($token);
            if (!$wishlist) {
                return new WP_Error(
                    'not_found',
                    'Wishlist not found',
                    array('status' => 404)
                );
            }

            $wishlist->remove_item( $item_id );
            $removed = $wishlist->save();

            if (!$removed) {
                return new WP_Error(
                    'remove_failed',
                    'Failed to remove product from wishlist',
                    array('status' => 400)
                );
            }

            return new WP_REST_Response(array(
                'message' => 'Product removed successfully',
                'product_id' => $product_id,
                'wishlist_token' => $token,
                'wishlist' => $this->prepare_wishlist_data($wishlist)
            ), 200);
        } catch (Exception $e) {
            return new WP_Error(
                'wishlist_error',
                $e->getMessage(),
                array('status' => 400)
            );
        }
    }

    /**
     * Prepare wishlist data for API response
     */
    private function prepare_wishlist_data($wishlist)
    {
        $items = $wishlist->get_items();
        $items_data = array();

        foreach ($items as $item) {
            $product = $item->get_product();
            if ($product) {
                $items_data[] = array(
                    'id' => $item->get_id(),
                    'product_id' => $item->get_product_id(),
                    'quantity' => $item->get_quantity(),
                    'date_added' => $item->get_date_added(),
                    'product' => array(
                        'id' => $product->get_id(),
                        'name' => $product->get_name(),
                        'price' => $product->get_price(),
                        'regular_price' => $product->get_regular_price(),
                        'sale_price' => $product->get_sale_price(),
                        'image' => wp_get_attachment_url($product->get_image_id()),
                        'permalink' => $product->get_permalink(),
                        'sku' => $product->get_sku(),
                        'stock_status' => $product->get_stock_status(),
                        'in_stock' => $product->is_in_stock(),
                        'on_sale' => $product->is_on_sale(),
                    )
                );
            }
        }

        return array(
            'id' => $wishlist->get_id(),
            'token' => $wishlist->get_token(),
            'privacy' => $wishlist->get_privacy(),
            'user_id' => $wishlist->get_user_id(),
            'name' => $wishlist->get_name(),
            'date_added' => $wishlist->get_date_added(),
            'items_count' => count($items_data),
            'sharing_url' => $wishlist->get_url(),
            'is_default' => $wishlist->is_default(),
            'items' => $items_data
        );
    }

}