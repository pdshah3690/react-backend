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
class WC_Gateway_Pay_Later extends WC_Payment_Gateway {
    /**
     * Constructor for the gateway.
     */
    public function __construct() {
        $this->id                 = 'pay_later';
        $this->icon              = '';
        $this->has_fields        = false;
        $this->method_title      = 'Pay Later';
        $this->method_description = 'Allow customers to place orders and pay later.';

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
                'label'   => 'Enable Pay Later Payment',
                'default' => 'yes'
            ),
            'title' => array(
                'title'       => 'Title',
                'type'        => 'text',
                'description' => 'This controls the title which the user sees during checkout.',
                'default'     => 'Pay Later',
                'desc_tip'    => true,
            ),
            'description' => array(
                'title'       => 'Description',
                'type'        => 'textarea',
                'description' => 'Payment method description that the customer will see on your checkout.',
                'default'     => 'Pay for your order at a later date.',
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
        $order = wc_get_order( $order_id );
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $credit_used = get_post_meta($salon_id, 'credit_used', true);
        $credit_used = empty($credit_used) ? 0 : $credit_used;
        // Check if request is from Store API
        $is_store_api = defined( 'REST_REQUEST' ) && REST_REQUEST;

        $order->update_meta_data('salon_id', $salon_id);
        if ( $is_store_api ) {
            // Store API specific processing
            $order->update_status('pending', __( 'Awaiting pay later payment through Store API', 'woocommerce' ));
            $credit_used = $credit_used + $order->get_total();
            update_post_meta($salon_id, 'credit_used', $credit_used);

            return array(
                'result'   => 'success',
                'redirect' => '', // Store API handles redirect
                'payment_details' => array(
                    'payment_method_id' => $this->id,
                    'status'           => 'pending',
                    'message'          => __('Payment pending', 'woocommerce'),
                ),
            );
        } else {
            // Regular checkout processing
            $order->update_status('on-hold', __( 'Awaiting pay later payment', 'woocommerce' ));

            return array(
                'result'   => 'success',
                'redirect' => $this->get_return_url( $order )
            );
        }
    }

    /**
     * Store API specific order meta update
     *
     * @param WC_Order $order Order object.
     */
    public function store_api_update_order_meta( $order ) {
        if ( $this->id === $order->get_payment_method() ) {
            // Add any additional meta data for Store API orders
            $order->update_meta_data( '_pay_later_api_request', 'yes' );
            $order->save();
        }
    }
}