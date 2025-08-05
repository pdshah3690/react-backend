<?php
/**
 * PhonePe Payment Api Handler
 *
 * @package YLT
 * @category Payment Api Handler
 * @author Parth Shah
 */
class YLT_PhonePe {

    private $env;

    private $client_id;

    private $client_secret;

    private $version;

    public $api_base;

    private $token;

    public function __construct()
    {
        $this->env = get_field('payment_mode', 'option');
        $credentials = $this->env === 'uat' ? get_field('sandbox_details', 'option') : get_field('production_details', 'option');
        $this->client_id = $credentials['client_id'];
        $this->client_secret = $credentials['client_secret'];
        $this->version = $credentials['version'];
        $this->api_base = $this->env === 'uat' ? 'https://api-preprod.phonepe.com/apis/' : 'https://api.phonepe.com/apis/';
        $this->token = get_option('phonepe_oauth_token');
    }

    public function checkout($order, $redirect_url)
    {
        if(empty($this->token) || time() > $this->token['expires_at']) {
            $this->verify_token();
        }
        $endpoint = $this->env === 'uat' ? 'pg-sandbox/checkout/v2/pay' : 'pg/checkout/v2/pay';
        $data = [
            "merchantOrderId" => "YLT_".$order->get_id(),
            "amount" => $order->get_total() * 100,
            "paymentFlow" => [
                "type" => "PG_CHECKOUT",
                "message" => "YLT Pay now",
                "merchantUrls" => [
                    "redirectUrl" => $redirect_url
                ]
            ]
        ];
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'O-Bearer '. $this->token['access_token'],
        ];
        $response = $this->_post($endpoint, json_encode($data), $headers);
        return $response;
    }

    public function order_status($merchant_id)
    {
        if(empty($this->token) || time() > $this->token['expires_at']) {
            $this->verify_token();
        }
        $endpoint = $this->env === 'uat' ? 'pg-sandbox/checkout/v2/order/' . $merchant_id . '/status' : 'pg/checkout/v2/order/' . $merchant_id . '/status';
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'O-Bearer '. $this->token['access_token'],
        ];
        $response = $this->_get($endpoint, $headers);
        return $response;
    }

    public function verify_token()
    {
        $endpoint = $this->env === 'uat' ? 'pg-sandbox/v1/oauth/token' : 'identity-manager/v1/oauth/token';
        $data = [
            "client_id" => $this->client_id,
            "client_secret" => $this->client_secret,
            "client_version" => $this->version,
            "grant_type" => 'client_credentials',
        ];
        $headers = ['Content-Type' => 'application/x-www-form-urlencoded'];
        $response = $this->_post($endpoint, $data, $headers);
        $this->token = $response;
        update_option('phonepe_oauth_token', $response);
    }

    private function _get($endpoint, $headers = [])
    {
        $url = $this->api_base . $endpoint;
        $response = wp_remote_get($url, [
            'headers' => $headers,
            'timeout' => 2000,
        ]);
        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        return $body;
    }

    private function _post($endpoint, $data = [], $headers = [])
    {
        $url = $this->api_base . $endpoint;
        $response = wp_remote_post($url, [
            'headers' => $headers,
            'body' => $data,
            'timeout' => 2000,
        ]);
        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        return $body;
    }
}