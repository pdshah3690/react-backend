<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://google.com
 * @since      1.0.0
 *
 * @package    Ylt
 * @subpackage Ylt/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Ylt
 * @subpackage Ylt/admin
 * @author     Parth Shah <pdshah3690@gmail.com>
 */
class Ylt_Admin
{

    /**
     * The ID of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $plugin_name    The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $version    The current version of this plugin.
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param      string    $plugin_name       The name of this plugin.
     * @param      string    $version    The version of this plugin.
     */
    public function __construct($plugin_name, $version)
    {

        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    /**
     * Register the stylesheets for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_styles()
    {

        /**
         * This function is provided for demonstration purposes only.
         *
         * An instance of this class should be passed to the run() function
         * defined in Ylt_Loader as all of the hooks are defined
         * in that particular class.
         *
         * The Ylt_Loader will then create the relationship
         * between the defined hooks and the functions defined in this
         * class.
         */

        wp_enqueue_style($this->plugin_name, plugin_dir_url(__FILE__) . 'css/ylt-admin.css', array(), $this->version, 'all');
    }

    /**
     * Register the JavaScript for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts()
    {

        /**
         * This function is provided for demonstration purposes only.
         *
         * An instance of this class should be passed to the run() function
         * defined in Ylt_Loader as all of the hooks are defined
         * in that particular class.
         *
         * The Ylt_Loader will then create the relationship
         * between the defined hooks and the functions defined in this
         * class.
         */

        wp_enqueue_script($this->plugin_name, plugin_dir_url(__FILE__) . 'js/ylt-admin.js', array('jquery'), $this->version, false);
    }

    /**
     * Register custom taxonomy for woocommerce products
     *
     * @since 1.0.0
     */
    public function register_products_taxonomy()
    {
        register_taxonomy(
            'concern',
            'product',
            array(
                'public' => true,
                'hierarchical' => true,
                'label' => 'Hair Concern',
                'query_var' => true,
                'show_in_rest' => true,
                'rewrite' => array(
                    'slug' => 'concern',
                    'with_front' => false
                )
            )
        );

        register_taxonomy(
            'promotion',
            'product',
            array(
                'public' => true,
                'hierarchical' => true,
                'label' => 'Promotion',
                'query_var' => true,
                'show_in_rest' => true,
                'rewrite' => array(
                    'slug' => 'promotion',
                    'with_front' => false
                )
            )
        );

        register_taxonomy(
            'hair-texture',
            'product',
            array(
                'public' => true,
                'hierarchical' => true,
                'label' => 'Hair Texture',
                'query_var' => true,
                'show_in_rest' => true,
                'rewrite' => array(
                    'slug' => 'hair-texture',
                    'with_front' => false
                )
            )
        );

        register_taxonomy(
            'hair-density',
            'product',
            array(
                'public' => true,
                'hierarchical' => true,
                'label' => 'Hair Density',
                'query_var' => true,
                'show_in_rest' => true,
                'rewrite' => array(
                    'slug' => 'hair-density',
                    'with_front' => false
                )
            )
        );

        register_taxonomy(
            'skin-concern',
            'product',
            array(
                'public' => true,
                'hierarchical' => true,
                'label' => 'Skin Concern',
                'query_var' => true,
                'show_in_rest' => true,
                'rewrite' => array(
                    'slug' => 'skin-concern',
                    'with_front' => false
                )
            )
        );

        register_taxonomy(
            'skin-type',
            'product',
            array(
                'public' => true,
                'hierarchical' => true,
                'label' => 'Skin Type',
                'query_var' => true,
                'show_in_rest' => true,
                'rewrite' => array(
                    'slug' => 'skin-type',
                    'with_front' => false
                )
            )
        );

        register_taxonomy(
            'ingredient',
            'product',
            array(
                'public' => true,
                'hierarchical' => true,
                'label' => 'Ingredients',
                'query_var' => true,
                'show_in_rest' => true,
                'rewrite' => array(
                    'slug' => 'ingredient',
                    'with_front' => false
                )
            )
        );

        register_taxonomy(
            'expected-skin-result',
            'product',
            array(
                'public' => true,
                'hierarchical' => true,
                'label' => 'Expected Skin Result',
                'query_var' => true,
                'show_in_rest' => true,
                'rewrite' => array(
                    'slug' => 'expected-skin-result',
                    'with_front' => false
                )
            )
        );

        register_taxonomy(
            'expected-hair-result',
            'product',
            array(
                'public' => true,
                'hierarchical' => true,
                'label' => 'Expected Hair Result',
                'query_var' => true,
                'show_in_rest' => true,
                'rewrite' => array(
                    'slug' => 'expected-hair-result',
                    'with_front' => false
                )
            )
        );
    }

    public function ylt_register_rest_apis()
    {
        $api_namespace = 'ylt/v1';
        require_once(plugin_dir_path(__FILE__) . 'classes/class-ylt-salon-user.php');
        require_once(plugin_dir_path(__FILE__) . 'classes/class-ylt-notifications.php');
        require_once(plugin_dir_path(__FILE__) . 'classes/class-ylt-wishlist.php');
        require_once(plugin_dir_path(__FILE__) . 'classes/class-ylt-ai-analysis.php');
        $ylt_salon_user = new Ylt_Salon_User();
        $ylt_notifications = new Ylt_Notifications();
        $ylt_wishlist = new Ylt_Wishlist();
        $ylt_ai_analysis = new Ylt_AI_Analysis();

        register_rest_route($api_namespace, '/salon/loyalty/status', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_salon_user, 'loyalty_status'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/salon/loyalty', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_salon_user, 'loyalty'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/salon/orders', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_salon_user, 'orders'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/orders/(?P<order_id>\d+)/revert', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_salon_user, 'revert_order_status'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/orders/(?P<order_id>\d+)/pay/(?P<key>[a-zA-Z0-9-_]+)', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_salon_user, 'process_payment'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/orders/(?P<order_id>\d+)/pay/(?P<key>[a-zA-Z0-9-_]+)/status', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_salon_user, 'update_order_status'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/pay-later/(?P<order_id>\d+)/pay', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_salon_user, 'process_pay_later_order'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/pay-later/(?P<order_id>\d+)/status', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_salon_user, 'update_pay_later_order_status'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/salon/ticket', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_salon_user, 'create_support_ticket'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/product/sop', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_salon_user, 'get_product_sops'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/product/(?P<product_id>\d+)/review', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_salon_user, 'product_review'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/product/review/(?P<product_id>\d+)', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_salon_user, 'get_product_review'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/salon/coupons', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_salon_user, 'get_coupons'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/salon/users', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_salon_user, 'index'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/salon/users/me', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_salon_user, 'me'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/salon/users/store', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_salon_user, 'store'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/salon/users/clear-cart', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_salon_user, 'clear_cart'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/salon/users/(?P<id>\d+)/view', [
            "methods" => "GET",
            "callback" => [$ylt_salon_user, "view"],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/salon/users/(?P<id>\d+)/update', [
            "methods" => "PUT",
            "callback" => [$ylt_salon_user, "update"],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/profile/update', [
            "methods" => "PUT",
            "callback" => [$ylt_salon_user, "profile_update"],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/salon/users/(?P<id>\d+)/deactivate', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_salon_user, 'deactivate'],
            'permission_callback' => 'ylt_rest_permission_callback',
            'args' => [
                'id' => [
                    'validate_callback' => function ($param) {
                        return is_numeric($param);
                    }
                ]
            ]
        ]);

        register_rest_route($api_namespace, '/notifications', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_notifications, 'ylt_get_notifications'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ));

        register_rest_route($api_namespace, '/notifications/mark-read', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_notifications, 'ylt_mark_notification_read'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ));

        register_rest_route($api_namespace, '/notifications/read-all', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_notifications, 'ylt_notification_read_all'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ));

        register_rest_route($api_namespace, '/notifications/unread-count', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_notifications, 'ylt_get_unread_count'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ));

        register_rest_route($api_namespace, '/wishlists', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_wishlist, 'get_wishlists'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ));

        // Get single wishlist
        register_rest_route($api_namespace, '/wishlists/(?P<token>[a-zA-Z0-9-]+)', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_wishlist, 'get_wishlist'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ));

        // Create wishlist
        register_rest_route($api_namespace, '/wishlists', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_wishlist, 'create_wishlist'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ));

        // Add product to wishlist
        register_rest_route($api_namespace, '/wishlists/items', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_wishlist, 'add_to_wishlist'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ));

        // Remove product from wishlist
        register_rest_route($api_namespace, '/wishlists/(?P<token>[a-zA-Z0-9-]+)/items/(?P<item_id>\d+)', array(
            'methods' => WP_REST_Server::DELETABLE,
            'callback' => [$ylt_wishlist, 'remove_from_wishlist'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ));

        register_rest_route($api_namespace, '/ai-analysis/index', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_ai_analysis, 'index'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/ai-analysis/store', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_ai_analysis, 'store'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/ai-analysis/update/(?P<id>\d+)', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_ai_analysis, 'update'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/ai-analysis/view/(?P<id>\d+)', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_ai_analysis, 'view'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/ai-analysis/before-result/(?P<id>\d+)', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_ai_analysis, 'get_before_result'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/ai-analysis/after-result/(?P<id>\d+)', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_ai_analysis, 'get_after_result'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/ai-analysis/before-result/(?P<id>\d+)', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_ai_analysis, 'update_before_result'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/ai-analysis/after-result/(?P<id>\d+)', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_ai_analysis, 'update_after_result'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/ai-analysis/save_treatment/(?P<id>\d+)', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_ai_analysis, 'update_analysis_treatment'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/ai-analysis/predict', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_ai_analysis, 'get_business_recommended_treatment'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/ai-analysis/comparison/(?P<id>\d+)', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_ai_analysis, 'compare'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/ai-analysis/feedback/(?P<id>\d+)', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$ylt_ai_analysis, 'feedback'],
            'permission_callback' => 'ylt_rest_permission_callback',
        ]);

        register_rest_route($api_namespace, '/best-seller-ids', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$ylt_salon_user, 'best_seller_products'],
            'permission_callback' => '__return_true',
        ]);
    }

    public function add_salon_meta_boxes()
    {
        add_meta_box(
            'salon-financial-info',
            __('Salon Credit Stats', 'textdomain'),
            array($this, 'render_salon_stats'),
            'salon',
            'advanced',
            'default'
        );

        add_meta_box(
            'salon-revenue-info',
            __('Salon Revenue Stats', 'textdomain'),
            array($this, 'render_salon_revenue_stats'),
            'salon',
            'advanced',
            'default'
        );

        add_meta_box(
            'salon-users-list',
            __('Salon Members List', 'textdomain'),
            array($this, 'render_salon_members'),
            'salon',
            'advanced',
            'default'
        );

        add_meta_box(
            'salon-conversion-history',
            __('Salon Conversion History', 'textdomain'),
            [$this, 'render_salon_conversion_history'],
            'salon',
            'advanced',
            'default'
        );

        add_meta_box(
            'salon-assigned-personnel',
            __('Salon Assigned Personnel', 'textdomain'),
            [$this, 'render_salon_assigned_personnel'],
            'salon',
            'advanced',
            'default'
        );
    }

    public function render_salon_members($salon)
    {
        include_once plugin_dir_path(__FILE__) . 'partials/ylt-salon-users-list.php';
    }

    public function render_salon_stats($salon)
    {
        include_once plugin_dir_path(__FILE__) . 'partials/ylt-salon-stats.php';
    }

    public function render_salon_revenue_stats($salon)
    {
        include_once plugin_dir_path(__FILE__) . 'partials/ylt-salon-revenue-stats.php';
    }

    public function render_salon_conversion_history($salon)
    {
        include_once plugin_dir_path(__FILE__) . 'partials/ylt-salon-conversion-history.php';
    }

    public function render_salon_assigned_personnel($salon)
    {
        include_once plugin_dir_path(__FILE__) . 'partials/ylt-salon-assigned-personnel.php';
    }


    public function ylt_track_salon_history($meta_id, $salon_id, $meta_key, $meta_value)
    {
        if (!empty($_POST) && $_POST["post_type"] === 'salon') {
            if ($meta_key == "status") {
                $old_status = get_field("status", $salon_id);
                $new_status = $meta_value;
                if ($new_status !== $old_status) {
                    $data = [
                        "user_id" => get_current_user_id(),
                        "salon_id" => $salon_id,
                        "type" => "STATUS_CHANGED",
                        "description" => "Salon status changed from " . $old_status . " to " . $new_status,
                        "assigned_to_id" => 0,
                    ];
                    ylt_save_salon_history($data);
                }
            }
        }
    }

    public function check_user_deactivation_status($user, $username, $password)
    {
        if ($user instanceof WP_User) {
            $is_disabled = get_user_meta($user->ID, 'access_disabled', true);
            if (in_array('administrator', $user->roles)) {
                return $user;
            }
            if (in_array('ylt_admin', $user->roles)) {
                return $user;
            }
            if (in_array('ylt_demo_team', $user->roles)) {
                return $user;
            }
            if (in_array('ylt_sales_team', $user->roles)) {
                return $user;
            }
            $salon_id = get_user_meta($user->ID, 'ylt_salon_id', true);
            $is_active_salon = strtolower(get_field("status", $salon_id));
            if ($is_disabled || empty($user->roles)) {
                return new WP_Error(
                    'account_deactivated',
                    'This account has been deactivated. Please contact an administrator.'
                );
            }
            if ($is_active_salon !== 'active' && !in_array('administrator', $user->roles)) {
                return new WP_Error(
                    'salon_deactivated',
                    'This salon has been deactivated. Please contact an administrator.'
                );
            }
        }
        return $user;
    }

    public function show_deactivated_user_notice()
    {
        $user_id = get_current_user_id();
        $is_disabled = get_user_meta($user_id, 'access_disabled', true);

        if ($is_disabled) {
            echo '<div class="error">
                <p><strong>Account Deactivated:</strong> Your account has been deactivated. Please contact an administrator.</p>
            </div>';
        }
    }

    public function ylt_handle_new_order($order_id)
    {
        ylt_create_woocommerce_notification($order_id, 'order_placed');
    }

    public function ylt_handle_order_status_change($order_id, $old_status, $new_status)
    {
        ylt_create_woocommerce_notification($order_id, 'order_status');
    }

    public function ylt_register_order_status()
    {
        register_post_status(
            'wc-approval-pending',
            array(
                'label'        => 'Salon Approval Pending',
                'public'    => true,
                'show_in_admin_all_list' => true,
                'show_in_admin_status_list' => true,
                'label_count'    => _n_noop('Salon Approval Pending (%s)', 'Salon Approval Pending (%s)')
            )
        );
    }

    public function ylt_add_order_status($order_statuses)
    {
        $order_statuses['wc-approval-pending'] =  _x('Salon Approval Pending', 'Order status', 'woocommerce');
        return $order_statuses;
    }

    public function ylt_check_salon_credit_limit($order_id, $order = null)
    {
        if (!$order) {
            $order = wc_get_order($order_id);
        }

        // Ensure order is from the admin panel
        if (is_admin() && isset($_POST["order_status"]) && $_POST["order_status"] === 'wc-approval-pending') {
            $user_id = isset($_POST["customer_user"]) ? intval($_POST["customer_user"]) : 0;

            if (!$user_id) return;

            $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
            $salon_credit_limit = get_field('credit', $salon_id);
            $salon_credit_used = empty(get_post_meta($salon_id, 'credit_used', 1)) ? 0 : get_post_meta($salon_id, 'credit_used', 1); // Fetch actual used credit if applicable

            // Get order total
            $order_total = $order->get_total();

            // Calculate remaining credit
            $remaining_credit = $salon_credit_limit - $salon_credit_used - $order_total;

            // If credit is insufficient, set order to "Failed"
            if ($remaining_credit < 0) {
                $_POST["customer_user"] = 'wc-failed';
                $order->update_status('failed', 'Salon does not have sufficient credit. You will need to increase the Credit Limit before placing this order.');
            } else {
                update_post_meta($salon_id, 'credit_used', $salon_credit_used + $order_total);
            }
        }
    }

    public function add_reorder_notification_meta($order)
    {
        $order->update_meta_data('reorder_notification', 'pending');
        $order->save();
    }

    public function add_custom_order_item_headings($order)
    {
        echo '<th>Send Reorder Notification After (days)</th>';
        echo '<th>Reorder Notification Status</th>';
    }

    public function add_custom_order_item_fields($product, $item, $item_id)
    {
        echo '<td class="item_cost" width="1%">';
        woocommerce_wp_text_input(array(
            'id' => 'send_after_days[' . $item_id . ']',
            'label' => __('', 'woocommerce'),
            'value' => wc_get_order_item_meta($item_id, '_send_after_days', true),
            'type' => 'number',
            'custom_attributes' => array('step' => '1', 'min' => '0')
        ));
        echo '</td>';

        echo '<td class="item_cost" width="1%">';
        woocommerce_wp_select(array(
            'id' => 'reorder_notification_status[' . $item_id . ']',
            'label' => __('', 'woocommerce'),
            'value' => wc_get_order_item_meta($item_id, '_reorder_notification_status', true),
            'options' => array(
                'pending' => __('Pending', 'woocommerce'),
                'scheduled' => __('Scheduled', 'woocommerce'),
                'sent' => __('Sent', 'woocommerce')
            )
        ));
        echo '</td>';
    }

    public function save_custom_order_item_fields($item_id, $data)
    {
        if (isset($_POST['send_after_days'][$item_id])) {
            wc_update_order_item_meta($item_id, '_send_after_days', intval($_POST['send_after_days'][$item_id]));
        }
        if (isset($_POST['reorder_notification_status'][$item_id])) {
            wc_update_order_item_meta($item_id, '_reorder_notification_status', sanitize_text_field($_POST['reorder_notification_status'][$item_id]));
        }
    }

    public function schedule_reorder_notifications()
    {
        $query = new WC_Order_Query([
            'status'     => 'completed',
            'limit'      => -1,
            'meta_query' => [
                [
                    'key'   => 'reorder_notification',
                    'value' => 'pending',
                    'compare' => '=',
                ],
            ],
        ]);

        $orders = $query->get_orders();

        foreach ($orders as $order) {
            $order_id = $order->get_id();
            $order = wc_get_order($order_id);

            foreach ($order->get_items() as $item_id => $item) {
                $send_after_days = wc_get_order_item_meta($item_id, '_send_after_days', true);
                $reorder_notification_status = wc_get_order_item_meta($item_id, '_reorder_notification_status', true);

                if ($send_after_days > 0 && $reorder_notification_status === 'pending') {
                    $schedule_time = strtotime("+{$send_after_days} days", strtotime($order->get_date_created()));
                    wp_schedule_single_event($schedule_time, 'send_reorder_notification', array($order_id, $item_id));
                    wc_update_order_item_meta($item_id, '_reorder_notification_status', 'scheduled');
                }
            }
            $order->update_meta_data('reorder_notification', 'scheduled');
            $order->save();
        }
    }

    public function send_reorder_notification_email($order_id, $item_id)
    {
        $order = wc_get_order($order_id);
        $item = $order->get_item($item_id);

        // Send the reorder notification email
        $to = get_option('admin_email');
        $subject = 'Reorder Notification';
        $message = 'Please reorder the following product: ' . $item->get_name();
        wp_mail($to, $subject, $message);

        // Update the reorder_notification_status to 'sent'
        wc_update_order_item_meta($item_id, '_reorder_notification_status', 'sent');

        // Check if all product notifications are sent
        $all_sent = true;
        foreach ($order->get_items() as $item) {
            $send_after_days = wc_get_order_item_meta($item->get_id(), '_send_after_days', true);
            $reorder_notification_status = wc_get_order_item_meta($item->get_id(), '_reorder_notification_status', true);

            if ($send_after_days > 0 && $reorder_notification_status !== 'sent') {
                $all_sent = false;
                break;
            }
        }

        if ($all_sent) {
            $order->update_meta_data('reorder_notification', 'sent');
            $order->save();
            // update_post_meta($order_id, 'reorder_notification', 'sent');
        }
    }

    public function ylt_validate_salon_coupon($is_valid, $coupon)
    {
        $coupon_id = $coupon->get_id();
        $salon_ids = get_field('salon_id', $coupon_id);
        if (empty($salon_ids)) {
            return true;
        }
        $user_id = get_current_user_id();
        $user_salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        return in_array($user_salon_id, $salon_ids);
    }

    public function ylt_add_pay_later_gateway_class($methods)
    {
        $methods[] = 'WC_Gateway_Pay_Later';
        $methods[] = 'WC_Gateway_YLT_PhonePe';
        return $methods;
    }

    public function ylt_pay_later_gateway_class()
    {
        require_once(plugin_dir_path(__FILE__) . 'classes/class-wc-payment-gateway-pay-later.php');
        require_once(plugin_dir_path(__FILE__) . 'classes/class-wc-payment-gateway-phonepe.php');
    }

    public function ylt_add_pay_later_store_api_support()
    {
        add_filter('woocommerce_store_api_checkout_schema_properties', function ($properties) {
            $properties['payment_method']['enum'][] = 'pay_later';
            return $properties;
        });
    }

    public function add_loyalty_program_meta_boxes()
    {
        add_meta_box(
            'salon-revenue-list',
            __('Active Salon List', 'textdomain'),
            array($this, 'render_active_salons'),
            'loyalty-program',
            'advanced',
            'default'
        );
    }

    public function render_active_salons($loyalty_program)
    {
        $loyalty_info = get_fields($loyalty_program->ID);
        include_once plugin_dir_path(__FILE__) . 'partials/ylt-active-salons-list.php';
    }

    function ylt_add_salon_custom_columns($columns)
    {
        $new_columns = [];
        $new_columns["cb"] = $columns["cb"];
        $new_columns['title'] = __('Name');
        $new_columns["location"] = __('Location');
        $new_columns["status"] = __('Status');
        $new_columns["grade"] = __('Grade');
        $new_columns["slab"] = __('Slab');
        $new_columns["pay_now"] = __('Pay Now %');
        $new_columns["credit_limit"] = __('Credit Limit');
        $new_columns["credit_used"] = __('Credit Used');
        $new_columns["sale_person"] = __('Sale Person');
        $new_columns["demo_person"] = __('Demo Person');
        return $new_columns;
    }

    function ylt_salon_custom_column_data($column, $salon_id)
    {
        if ($column == 'location') {
            $location = get_field('billing_city', $salon_id) . ', ' . get_field('billing_state', $salon_id) . ', ' . get_field('billing_postcode', $salon_id);
            echo esc_html($location);
        }
        if ($column == 'status') {
            $status = get_field('status', $salon_id);
            echo esc_html($status);
        }
        if ($column == 'grade') {
            $grade = get_field('grade', $salon_id);
            echo esc_html($grade);
        }
        if ($column == 'slab') {
            $slab = get_field('slab', $salon_id);
            echo esc_html($slab);
        }
        if ($column == 'pay_now') {
            $pay_now_discount = empty(get_field('pay_now_discount', $salon_id)) ? 0 : get_field('pay_now_discount', $salon_id);
            echo esc_html($pay_now_discount . '%');
        }
        if ($column == 'credit_limit') {
            $credit = empty(get_field('credit', $salon_id)) ? 0 : get_field('credit', $salon_id);
            echo "₹" . esc_html(number_format($credit, 2, '.', ','));
        }
        if ($column == 'credit_used') {
            $credit_used = empty(get_post_meta($salon_id, 'credit_used', true)) ? 0 : get_post_meta($salon_id, 'credit_used', true);
            echo "₹" . esc_html(number_format($credit_used, 2, '.', ','));
        }
        if ($column == 'sale_person') {
            $sale_person = get_post_meta($salon_id, 'ylt_current_sales_person', true);
            $sale_person_id = empty($sale_person) ? 0 : $sale_person;
            if ($sale_person_id > 0) {
                $time = get_post_meta($salon_id, 'ylt_sales_person_time_stamp', true);
                $sale_person = get_user_by('id', $sale_person_id);
                echo esc_html($sale_person->user_login) . "<br>";
                echo esc_html(!empty($time) ? date('d-m-Y H:i a', strtotime($time)) : '') . "<br>";
            }
        }
        if ($column == 'demo_person') {
            $demo_person = get_post_meta($salon_id, 'ylt_current_demo_person', true);
            $demo_person_id = empty($demo_person) ? 0 : $demo_person;
            if ($demo_person_id > 0) {
                $time = get_post_meta($salon_id, 'ylt_demo_person_time_stamp', true);
                $demo_person = get_user_by('id', $demo_person_id);
                echo empty($demo_person) ? "" : esc_html($demo_person->user_login) . "<br>";
                echo esc_html(!empty($time) ? date('d-m-Y H:i a', strtotime($time)) : '') . "<br>";
            }
        }
    }

    public function ylt_recalculate_salon_credit_limit($order_id, $old_status, $new_status)
    {
        if ($new_status === 'completed') {
            $order = wc_get_order($order_id);
            $salon_id = $order->get_meta('salon_id');
            $method = $order->get_payment_method();
            if ($method === 'pay_later') {
                $credit_used = get_post_meta($salon_id, 'credit_used', true);
                $credit_used = $credit_used - $order->get_total();
                update_post_meta($salon_id, 'credit_used', $credit_used);
            }
        }
    }

    public function remove_product_types($types)
    {
        unset($types['grouped']);
        unset($types['external']);
        return $types;
    }

    public function overwrite_login_output($data, $user)
    {
        $name = get_user_meta($user->ID, 'ylt_full_name', 1);
        $name = empty($name) ? '' : explode(' ', $name)[0];
        $data['full_name'] = $name;
        $role = 'salon_admin';
        $data['manage_members'] = in_array($role, $user->roles) ? 1 : 0;
        return $data;
    }

    public function add_admin_menu_pages()
    {
        add_menu_page(
            __( 'Key Metrics', 'textdomain' ),
            'key metrics',
            'edit_pages',
            'key-metrics',
            [$this, 'ai_analysis_reports_handler'],
            '',
            6
        );
        add_submenu_page(
            'key-metrics',
            'AI Analysis Reports',
            'AI Analysis Reports',
            'edit_pages',
            'ai-analysis-reports',
            [$this, 'ai_analysis_reports_handler']
        );
        add_submenu_page(
            'key-metrics',
            'Salon Dashboard',
            'Salon Dashboard',
            'edit_pages',
		    'salon-dashboard',
		    [$this, 'salon_master_dashboard_handler']
        );
        add_submenu_page(
            'key-metrics',
            'Teams Dashboard',
            'Teams Dashboard',
            'edit_pages',
		    'salon-tracker',
		    [$this, 'salon_tracker_handler']
        );

        $removed_menus = [];
        if ( current_user_can('ylt_admin') && !current_user_can('administrator') ) {
            $removed_menus = [
                'admin.php?page=cptui_manage_post_types',
                'admin.php?page=yith_wcwl_panel',
                'edit.php?post_type=acf-field-group',
                'tools.php',
                'edit.php',
                'edit-comments.php',
                'upload.php',
                'themes.php',
                'plugins.php',
                'options-general.php',
            ];
        }

        if ( current_user_can('ylt_demo_team') || current_user_can('ylt_sales_team') ) {
            $removed_menus = [
                'index.php',
                'edit.php?post_type=page',
                'edit.php?post_type=testimonial',
                'edit.php?post_type=ylt_notification',
                'edit.php?post_type=loyalty-program',
                'edit.php?post_type=faq',
                'edit.php?post_type=support-ticket',
                'edit.php?post_type=acf-field-group',
                'post-new.php?post_type=salon',
                'tools.php',
                'edit.php',
                'edit-comments.php',
                'upload.php',
                'themes.php',
                'plugins.php',
                'options-general.php',
                'admin.php?page=wc-admin&task=payments',
                'admin.php?page=wc-settings',
                'admin.php?page=wc-reports',
                'admin.php?page=cptui_manage_post_types',
                'admin.php?page=yith_wcwl_panel',
                'wc-admin&path=/analytics/overview',
                'wc-reports',
                'woocommerce-marketing',
                'ai-recommend-product-page-settings',
                'home-page-settings',
                'phonepe-settings',
                'privacy-policy-content',
                'terms-and-conditions-content'
            ];
            remove_submenu_page('edit.php?post_type=salon', 'post-new.php?post_type=salon');
        }
        foreach ($removed_menus as $menu) {
            remove_menu_page($menu);
        }
    }

    public function salon_master_dashboard_handler()
    {
        include_once plugin_dir_path( __FILE__ ) . 'partials/ylt-salon-dashboard.php';
    }

    public function ai_analysis_reports_handler()
    {
        include_once plugin_dir_path(__FILE__) . 'partials/ylt-ai-analysis-reports-list.php';
    }

    public function salon_tracker_handler()
    {
        include_once plugin_dir_path(__FILE__) . 'partials/ylt-salon-tracker.php';
    }

    public function filter_salon_by_meta($query)
    {
        global $pagenow;
        if (is_admin() && $pagenow === "edit.php" && $_GET['post_type'] === 'salon') {
            $meta_query = [];
            if (!empty($_GET['grade'])) {
                $meta_query['relation'] = 'AND';
                $meta_query[] = [
                    'key'     => 'grade',
                    'value'   => $_GET['grade'],
                    'compare' => '=',
                ];
            }
            if (!empty($_GET['status'])) {
                $meta_query['relation'] = 'AND';
                $meta_query[] = [
                    'key'     => 'status',
                    'value'   => $_GET['status'],
                    'compare' => '='
                ];
            }
            if ((!empty($_GET['state']))) {
                $meta_query['relation'] = 'AND';
                $meta_query[] = [
                    'key'     => 'billing_state',
                    'value'   => $_GET['state'],
                    'compare' => '='
                ];
            }
            if (!empty($meta_query)) {
                $query->set('meta_query', $meta_query);
            }
        }
    }

    public function my_author_filter()
    {
        $grade = empty($_GET['grade']) ? "" : $_GET['grade'];
        $status = empty($_GET['status']) ? "" : $_GET['status'];
        $state = empty($_GET['state']) ? "" : $_GET['state'];
        $screen = get_current_screen();
        if ($screen->id == 'edit-salon') {
            $html = "<select name='grade'>";
            $html .= "<option value=''>Select Grade</option>";
            $html .= "<option value='A+' " . selected($grade, 'A+', false) . ">A+</option>";
            $html .= "<option value='A' " . selected($grade, 'A', false) . ">A</option>";
            $html .= "<option value='B+' " . selected($grade, 'B+', false) . ">B+</option>";
            $html .= "<option value='B' " . selected($grade, 'B', false) . ">B</option>";
            $html .= "<option value='C+' " . selected($grade, 'C+', false) . ">C+</option>";
            $html .= "<option value='C' " . selected($grade, 'C', false) . ">C</option>";
            $html .= "<option value='D+' " . selected($grade, 'D+', false) . ">D+</option>";
            $html .= "<option value='D' " . selected($grade, 'D', false) . ">D</option>";
            $html .= "</select>";

            $html .= "<select name='status'>";
            $html .= "<option value=''>Select Status</option>";
            $html .= "<option value='potential' " . selected($status, 'potential', false) . ">1. Potential - Identified lead, but not yet contacted</option>";
            $html .= "<option value='assigned' " . selected($status, 'assigned', false) . ">2. Assigned - Assigned to a sales person for his visit</option>";
            $html .= "<option value='in-conversation' " . selected($status, 'in-conversation', false) . ">3. In-conversation - Conversations are on-going for potential partnership</option>";
            $html .= "<option value='in-demo' " . selected($status, 'in-demo', false) . ">4. In-demo - Demo team is assigned to the salon</option>";
            $html .= "<option value='demo-completed' " . selected($status, 'demo-completed', false) . ">5. Demo-complete - Demo team has completed demo</option>";
            $html .= "<option value='active' " . selected($status, 'active', false) . ">6. Active - Salons that are actively doing business</option>";
            $html .= "<option value='declined' " . selected($status, 'declined', false) . ">7. Declined - Salon declined the partnership</option>";
            $html .= "<option value='inactive' " . selected($status, 'inactive', false) . ">8. Inactive - Salons that have discontinued business with YLT</option>";
            $html .= "<option value='blacklisted' " . selected($status, 'blacklisted', false) . ">9. Blacklisted - Salons that YLT has chosen not to do business with</option>";
            $html .= "</select>";

            $states = get_states();
            $html .= "<select name='state'>";
            $html .= "<option value=''>Select State</option>";
            foreach ($states as $id => $s) {
                $html .= "<option value='" . $id . "' " . selected($state, $id, false) . ">" . $s . "</option>";
            }
            $html .= "</select>";

            echo $html;
        }
    }

    public function ylt_add_order_custom_columns($columns)
    {
        $new_columns = [
            "cb" => $columns['cb'],
            "order_number" => $columns['order_number'],
            "order_date" => $columns['order_date'],
            "order_status" => $columns['order_status'],
            "salon" => "Salon",
            "location" => "Location",
            "payment_method" => "Payment Type",
            "billing_address" => $columns['billing_address'],
            "shipping_address" => $columns['shipping_address'],
            "order_total" => $columns['order_total'],
            "wc_actions" => $columns['wc_actions'],
        ];
        return $new_columns;
    }

    public function ylt_add_custom_order_column_content($column, $order_id)
    {
        $order = wc_get_order($order_id);
        if (!$order) return;
        if ($column === 'payment_method') {
            echo $order->get_payment_method_title();
        }
        if ($column === 'salon') {
            $salon_id = $order->get_meta('salon_id');
            echo get_the_title( $salon_id );
        }
        if ($column === 'location') {
            $all_states = get_states();
            $s =  $order->get_billing_state();
            echo $all_states[$s];
        }
    }

    public function render_orders_filters()
    {
        $salon_id = empty($_GET['salon_id']) ? 0 : $_GET['salon_id'];
        $state = empty($_GET['state']) ? "" : $_GET['state'];
        $args = [
            'post_type' => 'salon',
            'posts_per_page' => -1,
            'meta_key' => 'status',
            'meta_value' => 'active',
        ];
        $salons = get_posts($args);

        $html = "<select name='salon_id'>";
        $html .= "<option value=''>Filter by Salon</option>";
        foreach($salons as $s) {
            $html .= "<option value='".$s->ID."' ".selected( $salon_id, $s->ID, false ).">".$s->post_title."</option>";
        }
        $html .= "</select>";

        $all_states = get_states();
        $html .= "<select name='state'>";
        $html .= "<option value=''>Filter by Location</option>";
        foreach($all_states as $k => $s) {
            $html .= "<option value='".$k."' ".selected( $state, $k, false ).">".$s."</option>";
        }
        $html .= "</select>";

        echo $html;
    }

    public function parse_orders_filters($q)
    {
        if(!empty($_GET['state'])) {
            $state = $_GET['state'];
            $q['billing_state'] = $state;
        }

        if(!empty($_GET['salon_id'])) {
            $salon_id = $_GET['salon_id'];
            $q['meta_query'][] = [
                'key'     => 'salon_id',
                'value'   => $salon_id,
                'compare' => '=',
            ];
        }
        return $q;

    }
    public function ylt_redirect_handler( $redirect_to, $request, $user ) {
        // Check if the user is an administrator
        if ( isset( $user->roles ) && is_array( $user->roles ) && (in_array( 'ylt_demo_team', $user->roles ) || in_array( 'ylt_sales_team', $user->roles )) ) {
            return admin_url('admin.php?page=salon-dashboard');
        }
        return $redirect_to;
    }

    public function add_salon_info($order)
    {
        $salon_id = $order->get_meta('salon_id');
        echo '<h2>Salon:- '.get_the_title($salon_id).'</h2>';
    }
}