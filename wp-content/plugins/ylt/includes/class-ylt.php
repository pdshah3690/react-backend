<?php

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://google.com
 * @since      1.0.0
 *
 * @package    Ylt
 * @subpackage Ylt/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Ylt
 * @subpackage Ylt/includes
 * @author     Parth Shah <pdshah3690@gmail.com>
 */
class Ylt
{

    /**
     * The loader that's responsible for maintaining and registering all hooks that power
     * the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Ylt_Loader    $loader    Maintains and registers all hooks for the plugin.
     */
    protected $loader;

    /**
     * The unique identifier of this plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      string    $plugin_name    The string used to uniquely identify this plugin.
     */
    protected $plugin_name;

    /**
     * The current version of the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      string    $version    The current version of the plugin.
     */
    protected $version;

    /**
     * Define the core functionality of the plugin.
     *
     * Set the plugin name and the plugin version that can be used throughout the plugin.
     * Load the dependencies, define the locale, and set the hooks for the admin area and
     * the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function __construct()
    {
        if (defined('YLT_VERSION')) {
            $this->version = YLT_VERSION;
        } else {
            $this->version = '1.0.0';
        }
        $this->plugin_name = 'ylt';

        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    /**
     * Load the required dependencies for this plugin.
     *
     * Include the following files that make up the plugin:
     *
     * - Ylt_Loader. Orchestrates the hooks of the plugin.
     * - Ylt_i18n. Defines internationalization functionality.
     * - Ylt_Admin. Defines all hooks for the admin area.
     * - Ylt_Public. Defines all hooks for the public side of the site.
     *
     * Create an instance of the loader which will be used to register the hooks
     * with WordPress.
     *
     * @since    1.0.0
     * @access   private
     */
    private function load_dependencies()
    {

        /**
         * The class responsible for orchestrating the actions and filters of the
         * core plugin.
         */
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-ylt-loader.php';

        /**
         * The class responsible for defining internationalization functionality
         * of the plugin.
         */
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-ylt-i18n.php';

        /**
         * The class responsible for defining all actions that occur in the admin area.
         */
        require_once plugin_dir_path(dirname(__FILE__)) . 'admin/class-ylt-admin.php';

        /**
         * The class responsible for defining all actions that occur in the public-facing
         * side of the site.
         */
        require_once plugin_dir_path(dirname(__FILE__)) . 'public/class-ylt-public.php';

        require_once plugin_dir_path(dirname(__FILE__)) . 'admin/classes/class-ylt-admin-ajax.php';

        $this->loader = new Ylt_Loader();
    }

    /**
     * Define the locale for this plugin for internationalization.
     *
     * Uses the Ylt_i18n class in order to set the domain and to register the hook
     * with WordPress.
     *
     * @since    1.0.0
     * @access   private
     */
    private function set_locale()
    {

        $plugin_i18n = new Ylt_i18n();

        $this->loader->add_action('plugins_loaded', $plugin_i18n, 'load_plugin_textdomain');
    }

    /**
     * Register all of the hooks related to the admin area functionality
     * of the plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_admin_hooks()
    {

        $plugin_admin = new Ylt_Admin($this->get_plugin_name(), $this->get_version());
        // Bootstrap
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');
        $this->loader->add_action('init', $plugin_admin, 'ylt_register_order_status');
        $this->loader->add_action('init', $plugin_admin, 'register_products_taxonomy');
        $this->loader->add_action('init', $plugin_admin, 'ylt_add_pay_later_store_api_support');
        $this->loader->add_action('admin_menu', $plugin_admin, 'add_admin_menu_pages', 9999);
        $this->loader->add_action('rest_api_init', $plugin_admin, 'ylt_register_rest_apis');
        $this->loader->add_action('add_meta_boxes', $plugin_admin, 'add_salon_meta_boxes');
        $this->loader->add_action('add_meta_boxes', $plugin_admin, 'add_loyalty_program_meta_boxes');
        $this->loader->add_filter('authenticate', $plugin_admin, 'check_user_deactivation_status', 30, 3);
        $this->loader->add_action('admin_notices', $plugin_admin, 'show_deactivated_user_notice');
        $this->loader->add_action('woocommerce_new_order', $plugin_admin, 'ylt_handle_new_order');
        $this->loader->add_action('woocommerce_order_status_changed', $plugin_admin, 'ylt_handle_order_status_change', 10, 3);
        $this->loader->add_filter('wc_order_statuses', $plugin_admin, 'ylt_add_order_status', 10, 1);
        $this->loader->add_action('woocommerce_new_order', $plugin_admin, 'ylt_check_salon_credit_limit', 10, 1);
        $this->loader->add_action('woocommerce_store_api_checkout_update_order_meta', $plugin_admin, 'add_reorder_notification_meta', 10, 1);
        $this->loader->add_action('woocommerce_admin_order_item_headers', $plugin_admin, 'add_custom_order_item_headings', 10, 1);
        $this->loader->add_action('woocommerce_admin_order_item_values', $plugin_admin, 'add_custom_order_item_fields', 10, 3);
        $this->loader->add_action('woocommerce_update_order_item', $plugin_admin, 'save_custom_order_item_fields', 10, 2);
        $this->loader->add_action('check_pending_reorder_notifications', $plugin_admin, 'schedule_reorder_notifications');
        $this->loader->add_action('send_reorder_notification', $plugin_admin, 'send_reorder_notification_email', 10, 2);
        $this->loader->add_filter('woocommerce_coupon_is_valid', $plugin_admin, 'ylt_validate_salon_coupon', 10, 2);
        $this->loader->add_filter('woocommerce_payment_gateways', $plugin_admin, 'ylt_add_pay_later_gateway_class');
        $this->loader->add_action('plugins_loaded', $plugin_admin, 'ylt_pay_later_gateway_class');
        $this->loader->add_action('update_post_meta', $plugin_admin, 'ylt_track_salon_history', 10, 4);
        $this->loader->add_filter('manage_salon_posts_columns', $plugin_admin, 'ylt_add_salon_custom_columns', 10, 1);
        $this->loader->add_action('manage_salon_posts_custom_column', $plugin_admin, 'ylt_salon_custom_column_data', 10, 2);
        $this->loader->add_action('woocommerce_order_status_changed', $plugin_admin, 'ylt_recalculate_salon_credit_limit', 10, 3);
        $this->loader->add_filter('product_type_selector', $plugin_admin, 'remove_product_types');
        $this->loader->add_filter('jwt_auth_token_before_dispatch', $plugin_admin, 'overwrite_login_output', 10, 2);
        $this->loader->add_filter('parse_query', $plugin_admin, 'filter_salon_by_meta');
        $this->loader->add_action('restrict_manage_posts', $plugin_admin, 'my_author_filter');
        $this->loader->add_filter('manage_woocommerce_page_wc-orders_columns', $plugin_admin, 'ylt_add_order_custom_columns');
        $this->loader->add_action('manage_woocommerce_page_wc-orders_custom_column', $plugin_admin, 'ylt_add_custom_order_column_content', 10, 2);
        $this->loader->add_action('woocommerce_order_list_table_restrict_manage_orders', $plugin_admin, 'render_orders_filters');
        $this->loader->add_filter('woocommerce_order_list_table_prepare_items_query_args', $plugin_admin, 'parse_orders_filters', 10, 1);
        $this->loader->add_filter('login_redirect', $plugin_admin, 'ylt_redirect_handler', 10, 3);
        $this->loader->add_action('woocommerce_admin_order_data_after_payment_info', $plugin_admin, 'add_salon_info', 10, 1);
        $this->define_ajax_hooks();
    }

    public function define_ajax_hooks()
    {
        $ajax = new Ylt_Admin_Ajax();
        $this->loader->add_action('wp_ajax_create_salon_member', $ajax, 'create_salon_member');
        $this->loader->add_action('wp_ajax_deactivate_salon_member', $ajax, 'deactivate_salon_member');
        $this->loader->add_action('wp_ajax_edit_salon_member', $ajax, 'edit_salon_member');
        $this->loader->add_action('wp_ajax_update_salon_member', $ajax, 'update_salon_member');
        $this->loader->add_action('wp_ajax_assign_loyalty_program', $ajax, 'ylt_assign_loyalty_program');
        $this->loader->add_action('wp_ajax_assign_sales_person', $ajax, 'ylt_assign_sales_person');
        $this->loader->add_action('wp_ajax_assign_demo_person', $ajax, 'ylt_assign_demo_person');
        $this->loader->add_action('wp_ajax_revenue_stats_filter', $ajax, 'ylt_revenue_stats_filter');
        $this->loader->add_action('wp_ajax_ylt_filter_ai_reports', $ajax, 'ylt_filter_ai_reports');
        $this->loader->add_action('wp_ajax_get_salon_sales_demo_data', $ajax, 'ylt_get_salon_sales_demo_data');
        $this->loader->add_action('wp_ajax_update_salon_sales_demo_data', $ajax, 'wp_ajax_update_salon_sales_demo_data');
    }

    /**
     * Register all of the hooks related to the public-facing functionality
     * of the plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_public_hooks()
    {

        $plugin_public = new Ylt_Public($this->get_plugin_name(), $this->get_version());

        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_styles');
        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_scripts');
    }

    /**
     * Run the loader to execute all of the hooks with WordPress.
     *
     * @since    1.0.0
     */
    public function run()
    {
        $this->loader->run();
    }

    /**
     * The name of the plugin used to uniquely identify it within the context of
     * WordPress and to define internationalization functionality.
     *
     * @since     1.0.0
     * @return    string    The name of the plugin.
     */
    public function get_plugin_name()
    {
        return $this->plugin_name;
    }

    /**
     * The reference to the class that orchestrates the hooks with the plugin.
     *
     * @since     1.0.0
     * @return    Ylt_Loader    Orchestrates the hooks of the plugin.
     */
    public function get_loader()
    {
        return $this->loader;
    }

    /**
     * Retrieve the version number of the plugin.
     *
     * @since     1.0.0
     * @return    string    The version number of the plugin.
     */
    public function get_version()
    {
        return $this->version;
    }
}

