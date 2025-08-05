<?php
/**
 * Pay Later Payment Gateway
 *
 * @package WooCommerce
 * @category Payment Gateways
 * @author Your Name
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

/**
 * Pay Later Payment Gateway
 */
class WC_Gateway_YLT_PhonePe extends WC_Payment_Gateway {
    /**
     * Constructor for the gateway.
     */
    public function __construct() {
        $this->id                 = 'ylt_phonepe';
        $this->icon              = '';
        $this->has_fields        = false;
        $this->method_title      = 'PhonePe';
        $this->method_description = 'Allow customers to place orders and pay now.';

        // Support for Store API
        $this->supports = array(
            'products',
            'refunds',
            'store_api', // Add support for Store API
        );

        // Load the settings
        $this->init_form_fields();
        $this->init_settings();

        // Define user set variables
        $this->title        = $this->get_option( 'title' );
        $this->description  = $this->get_option( 'description' );
        $this->enabled      = $this->get_option( 'enabled' );

        // Actions
        add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
        add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'store_api_update_order_meta' ), 10, 1 );
    }

    /**
     * Initialize Gateway Settings Form Fields
     */
    public function init_form_fields() {
        $this->form_fields = array(
            'enabled' => array(
                'title'   => 'Enable/Disable',
                'type'    => 'checkbox',
                'label'   => 'Enable Phonepe Payment',
                'default' => 'yes'
            ),
            'title' => array(
                'title'       => 'Title',
                'type'        => 'text',
                'description' => 'This controls the title which the user sees during checkout.',
                'default'     => 'Pay Now',
                'desc_tip'    => true,
            ),
            'description' => array(
                'title'       => 'Description',
                'type'        => 'textarea',
                'description' => 'Payment method description that the customer will see on your checkout.',
                'default'     => 'Pay now for your order.',
                'desc_tip'    => true,
            )
        );
    }

    /**
     * Process the payment through Store API
     *
     * @param int $order_id Order ID.
     * @return array
     */
    public function process_payment( $order_id ) {
        //
    }

    /**
     * Store API specific order meta update
     *
     * @param WC_Order $order Order object.
     */
    public function store_api_update_order_meta( $order ) {
        if ( $this->id === $order->get_payment_method() ) {
            // Add any additional meta data for Store API orders
            $order->update_meta_data( '_pay_now_api_request', 'yes' );
            $order->save();
        }
    }
}