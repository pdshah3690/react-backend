<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Ylt_Salon_User
{

    private $role_map = [
        'salon_admin' => 'Admin',
        'salon_purchase_manager' => 'PM',
        'salon_technician' => 'Tech',
        'admin' => 'salon_admin',
        'pm' => 'salon_purchase_manager',
        'tech' => 'salon_technician',
    ];

    public function me(WP_REST_Request $request)
    {
        $user_id = get_current_user_id();
        $user = wp_get_current_user();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $salon_name = get_the_title($salon_id);
        $salon_info = get_fields($salon_id, false);
        $salon_info["credit"] = empty($salon_info["credit"]) ? 0 : $salon_info["credit"];
        $credit_used = get_post_meta($salon_id, 'credit_used', true) ? get_post_meta($salon_id, 'credit_used', true) : 0;
        $available_limit = $salon_info["credit"] - $credit_used;
        $salon_info['available_limit'] = $available_limit;
        $args = array(
            'status' => ['wc-pending'],
            'meta_query' => [
                [
                    'key' => 'salon_id',
                    'value' => $salon_id
                ]
            ],
        );
        $total_pending_orders = wc_get_orders($args);
        $data = [
            "email" => $user->data->user_email,
            "full_name" => get_user_meta($user_id, "ylt_full_name", true),
            "contact_number" => get_user_meta($user_id, "ylt_contact_number", true),
            "date_of_birth" => get_user_meta($user_id, "ylt_date_of_birth", true),
            "gender" => get_user_meta($user_id, "ylt_gender", true),
            "role" => $this->role_map[$user->roles[0]],
            "registration_date" => get_user_meta($user_id, "ylt_registration_date", true),
            'salon_name' => $salon_name,
            "pending_orders_count" => count($total_pending_orders),
        ];
        $response = $salon_info;
        $response["user_id"] = $user_id;
        wp_send_json(array_merge($data, $response));
        wp_die();
    }

    public function loyalty_status(WP_REST_Request $request)
    {
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $is_loyalty_enable = get_field('enable_loyalty_benefits', $salon_id);
        wp_send_json(['is_loyalty_enable' => $is_loyalty_enable]);
        wp_die();
    }

    public function loyalty(WP_REST_Request $request)
    {
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $is_loyalty_enable = get_field('enable_loyalty_benefits', $salon_id);
        if ($is_loyalty_enable) {
            $loyalty_program_id = get_field('current_loyalty_program', $salon_id);
            $loyalty_data = get_fields($loyalty_program_id);
            $revenue = ylt_get_salon_revenue($salon_id, $loyalty_data['start_date'], $loyalty_data['end_date']);
            $eligible_package = [];
            $boost_for_package = [];
            foreach ($loyalty_data['discount_packages'] as $package) {
                if ($package['minimum_revenue'] < $revenue) {
                    $eligible_package = $package;
                } else {
                    $boost_for_package = $package;
                    break;
                }
            }
            $response = [
                "start_date" => date('jS M Y', strtotime($loyalty_data['start_date'])),
                "end_date" => date('jS M Y', strtotime($loyalty_data['end_date'])),
                "salon_revenue" => number_format($revenue, 2, '.', ','),
                "eligible_for_package" => $eligible_package,
                "boost_for_package" => $boost_for_package,
            ];
            wp_send_json($response);
            wp_die();
        }
    }

    public function orders(WP_REST_Request $request)
    {
        global $wpdb;
        $params = $request->get_params();
        $per_page = $params['per_page'];
        $page = isset($params['page']) ? intval($params['page']) : 1;
        $offset = ($page - 1) * $per_page;
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);

        $sql = "SELECT COUNT(o.id) as total
            FROM {$wpdb->prefix}wc_orders as o
            INNER JOIN {$wpdb->prefix}wc_orders_meta as om
            ON o.id = om.order_id AND om.meta_key = 'salon_id'
            WHERE om.meta_value = {$salon_id}
            ORDER BY o.id DESC";
        $total_orders = $wpdb->get_var($sql);

        $sql = "SELECT o.id, o.status, o.date_created_gmt, o.customer_id, o.total_amount
            FROM {$wpdb->prefix}wc_orders as o
            INNER JOIN {$wpdb->prefix}wc_orders_meta as om
            ON o.id = om.order_id AND om.meta_key = 'salon_id'
            WHERE om.meta_value = {$salon_id}
            ORDER BY o.id DESC
            LIMIT {$per_page} OFFSET {$offset}";
        $data = $wpdb->get_results($sql, ARRAY_A);
        $orders = [];
        foreach ($data as $o) {
            $name = get_user_meta($o['customer_id'], 'ylt_full_name', true);
            $orders[] = [
                "id" => $o['id'],
                "amount" => number_format($o['total_amount'], 2, '.', ','),
                "placed_by" => $name,
                "date" => date("d/m/Y", strtotime($o["date_created_gmt"])),
                "status" => str_replace("wc-", "", $o['status']),
                "payment_status" => $o['status'] == 'wc-processing' ? 'completed' : str_replace("wc-", "", $o['status']),
            ];
        }
        $response = [
            "total_orders" => ceil($total_orders / $per_page),
            "orders"    => $orders,
        ];
        wp_send_json($response);
        wp_die();
    }

    public function process_payment(WP_REST_Request $request)
    {
        require_once 'class-ylt-phonepe.php';
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $post = json_decode($request->get_body(), true);
        $params = $request->get_url_params();
        $order_id = $params['order_id'];
        $key = $params['key'];
        $order = wc_get_order($order_id);
        $redirect_url = $post['redirect_url'] . "/checkout/payment/confirm/" . $order_id;
        try {
            if ($order->get_order_key() === $key) {
                $pay_now_discount = get_field('pay_now_discount', $salon_id);
                if ($pay_now_discount > 0) {
                    $discount_amount = $order->get_subtotal() * ($pay_now_discount / 100);
                    $item = new WC_Order_Item_Fee();
                    $item->set_name('Pay now Discount');
                    $item->set_amount(-$discount_amount);
                    $item->set_total(-$discount_amount);
                    $order->add_item($item);
                    $order->calculate_totals();
                }
                $phonepe = new YLT_PhonePe();
                $response = $phonepe->checkout($order, $redirect_url);
                $order->update_meta_data('salon_id', $salon_id);
                $order->update_status('on-hold', __('Awaiting pay later payment', 'woocommerce'));
                $order->update_meta_data('_pay_later_api_request', 'yes');
                $order->update_meta_data('_phonepe_order_id', $response['orderId']);
                $order->set_payment_method('ylt_phonepe');
                $order->set_payment_method_title('PhonePe');
                $order->save();
                return $response;
            } else {
                return new WP_Error('invalid_key', 'Invalid order', array('status' => 400));
            }
        } catch (Exception $e) {
            _dd($e);
        }
    }

    public function process_pay_later_order(WP_REST_Request $request)
    {
        require_once 'class-ylt-phonepe.php';
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $post = json_decode($request->get_body(), true);
        $params = $request->get_url_params();
        $order_id = $params['order_id'];
        $order = wc_get_order($order_id);
        $redirect_url = $post['redirect_url'] . "/checkout/payment/confirm/" . $order_id;
        try {
            $phonepe = new YLT_PhonePe();
            $response = $phonepe->checkout($order, $redirect_url);
            $order->update_meta_data('salon_id', $salon_id);
            $order->update_meta_data('_pay_later_api_request', 'yes');
            $order->update_meta_data('_phonepe_order_id', $response['orderId']);
            $order->set_payment_method('pay_later');
            $order->set_payment_method_title('Pay Later');
            $order->save();
            return $response;
        } catch (Exception $e) {
            _dd($e);
        }
    }

    public function update_order_status(WP_REST_Request $request)
    {
        require_once 'class-ylt-phonepe.php';
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $post = json_decode($request->get_body(), true);
        $params = $request->get_url_params();
        $order_id = $params['order_id'];
        $key = $params['key'];
        $order = wc_get_order($order_id);
        try {
            if ($order->get_order_key() === $key) {
                $merchant_id = "YLT_" . $order_id;
                $phonepe = new YLT_PhonePe();
                $response = $phonepe->order_status($merchant_id);
                if ($response['state'] === 'COMPLETED') {
                    $order->update_status('completed', __('Payment completed', 'woocommerce'));
                    $order->save();
                    return ['success' => true];
                }
                if ($response['state'] === 'PENDING') {
                    $order->update_status('failed', __('Payment pending', 'woocommerce'));
                    $order->save();
                    return ['success' => false];
                }
                if ($response['state'] === 'FAILED') {
                    $order->update_status('failed', __('Payment failed', 'woocommerce'));
                    $order->save();
                    return ['success' => false];
                }
            } else {
                return new WP_Error('invalid_key', 'Invalid order', array('status' => 400));
            }
        } catch (Exception $e) {
            _dd($e);
        }
    }

    public function update_pay_later_order_status(WP_REST_Request $request)
    {
        require_once 'class-ylt-phonepe.php';
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $params = $request->get_url_params();
        $order_id = $params['order_id'];
        $order = wc_get_order($order_id);
        try {
            $merchant_id = "YLT_" . $order_id;
            $phonepe = new YLT_PhonePe();
            $response = $phonepe->order_status($merchant_id);
            if($response['state'] === 'COMPLETED') {
                $order->update_status('completed', __( 'Payment completed', 'woocommerce' ));
                $order->save();
                return ['success' => true];
            }
            if ($response['state'] === 'PENDING') {
                $order->update_status('pending', __('Payment pending', 'woocommerce'));
                $order->save();
                return ['success' => false];
            }
            if ($response['state'] === 'FAILED') {
                $order->update_status('failed', __('Payment failed', 'woocommerce'));
                $order->save();
                return ['success' => false];
            }
        } catch (Exception $e) {
            _dd($e);
        }
    }


    public function create_support_ticket(WP_REST_Request $request)
    {
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $post = json_decode($request->get_body(), true);
        $title = "New support request from salon - " . get_the_title($salon_id);
        $data = [
            'post_title'    => wp_strip_all_tags($title),
            'post_status'   => 'publish',
            'post_author'   => 1,
            'post_type' => 'support-ticket'
        ];

        $ticket_id = wp_insert_post($data);
        update_field('full_name', $post['name'], $ticket_id);
        update_field('email', $post['email'], $ticket_id);
        update_field('contact_number', $post['contactNumber'], $ticket_id);
        update_field('description', $post['description'], $ticket_id);
        update_field('salon', $salon_id, $ticket_id);
        wp_send_json(['success' => true]);
        wp_die();
    }

    public function index($request)
    {
        $query = $request->get_query_params();
        $user_id = get_current_user_id();
        $user = wp_get_current_user();
        $role = 'salon_admin';
        $can_modify = in_array($role, $user->roles);
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);


        $paged = isset($query["page"]) ? intval($query["page"]) : 1; // Current page
        $per_page = isset($query["per_page"]) ? intval($query["per_page"]) : 2; // Users per page
        $offset = ($paged - 1) * $per_page; // Calculate offset

        $args = [
            'meta_key' => 'ylt_salon_id',
            'meta_value' => $salon_id,
            'exclude' => [$user_id],
            'number'     => $per_page, // Users per page
            'offset'     => $offset, // Skip previous pages
        ];
        if (!empty($query["role"])) {
            $args["role"] = $this->role_map[$query["role"]];
        }
        if (!empty($query["q"])) {
            $args['meta_query'] = [[
                'key' => 'ylt_full_name',
                'value' => $query["q"],
                'compare' => 'LIKE'
            ]];
        }
        $query = new WP_User_Query($args);
        $data = $query->get_results($args);
        $users = [];
        foreach ($data as $d) {
            $user_role = empty($d->roles) ? "" : array_shift(array_values($d->roles));
            $users[] = [
                "id" => $d->ID,
                "role" => empty($d->roles) ? 'Deactivated' : $this->role_map[$user_role],
                "full_name" => get_user_meta($d->ID, 'ylt_full_name', true),
                "is_deleted" => empty($d->roles) ? true : false,
            ];
        }
        $response = [
            'users' => $users,
            'total_pages' => ceil($query->get_total() / $per_page),
            'current_page' => $paged,
            'can_modify' => $can_modify,
        ];
        wp_send_json($response);
        wp_die();
    }

    public function store($request)
    {
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $post = json_decode($request->get_body(), true);

        $is_email_exists = email_exists($post['email']);
        $is_mobile_exists = username_exists($post['contact_number']);
        $pattern = '/^\d{10}$/';
        $email_pattern = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
        $password_pattern = '/^.{4,}$/';

        $today = new DateTime();
        $dob = new DateTime($post["date_of_birth"]);
        $age = $dob->diff($today)->y;
        $allowed_roles = ['salon_purchase_manager', 'salon_technician'];

        $error_msgs = [];
        if ($is_email_exists) {
            $error_msgs["email"] = "User already exists!";
        }
        if (!preg_match($email_pattern, $post["email"])) {
            $error_msgs["email"] = "Provide valid email address!";
        }
        if (empty($post["full_name"])) {
            $error_msgs["full_name"] = "Provide valid full name!";
        }
        if (!preg_match($pattern, $post["contact_number"])) {
            $error_msgs["contact_number"] = "Provide valid contact number!";
        }
        if ($is_mobile_exists) {
            $error_msgs["contact_number"] = "This contact number is already in use!";
        }
        if ($age > 100) {
            $error_msgs["date_of_birth"] = "Invalid date of birth!";
        }
        if ($age < 18) {
            $error_msgs["date_of_birth"] = "Age must be 18 years or above!";
        }
        if (!in_array($post["role"], $allowed_roles)) {
            $error_msgs["role"] = "Provide valid user role!";
        }
        if (!preg_match($password_pattern, $post["password"])) {
            $error_msgs["password"] = "Password is too short!";
        }
        if (empty($error_msgs)) {
            $new_user_id = wp_create_user($post["contact_number"], $post["password"], $post["email"]);
            $user = get_user_by('id', $new_user_id);
            $user->set_role($post["role"]);

            update_user_meta($new_user_id, "ylt_salon_id", $salon_id);
            update_user_meta($new_user_id, "ylt_full_name", $post["full_name"]);
            update_user_meta($new_user_id, "ylt_contact_number", $post["contact_number"]);
            update_user_meta($new_user_id, "ylt_date_of_birth", $post["date_of_birth"]);
            update_user_meta($new_user_id, "ylt_gender", $post["gender"]);
            update_user_meta($new_user_id, "ylt_registration_date", date("Y-m-d"));
            wp_send_json(["success" => true]);
        } else {
            wp_send_json(["errors" => $error_msgs]);
        }
        wp_die();
    }

    public function view($request)
    {
        $auth_user_id = get_current_user_id();
        $params = $request->get_params();
        $user_id = $params["id"];
        $auth_salon_id = get_user_meta($auth_user_id, 'ylt_salon_id', true);
        $user_salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $user = get_user_by('id', $user_id);

        $error_msgs = [];
        if ($auth_salon_id !== $user_salon_id) {
            $error_msgs['invalid_access'] = "Invalid Access!";
        }
        if (empty($user)) {
            $error_msgs['user'] = "User not found!";
        }

        if (empty($error_msgs)) {
            $user_role = empty($user->roles) ? "" : array_shift(array_values($user->roles));
            $data = [
                "email" => $user->user_email,
                "full_name" => get_user_meta($user_id, "ylt_full_name", true),
                "contact_number" => get_user_meta($user_id, "ylt_contact_number", true),
                "date_of_birth" => get_user_meta($user_id, "ylt_date_of_birth", true),
                "gender" => get_user_meta($user_id, "ylt_gender", true),
                "role" => $user_role,
                "registration_date" => get_user_meta($user_id, "ylt_registration_date", true),
            ];
            wp_send_json($data);
        } else {
            wp_send_json(["errors" => $error_msgs]);
        }
        wp_die();
    }

    public function update($request)
    {
        $auth_user_id = get_current_user_id();
        $params = $request->get_params();
        $user_id = $params["id"];
        $post = json_decode($request->get_body(), true);
        $auth_salon_id = get_user_meta($auth_user_id, 'ylt_salon_id', true);
        $user_salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $user = get_user_by('id', $user_id);

        $pattern = '/^\d{10}$/';
        $today = new DateTime();
        $dob = new DateTime($post["date_of_birth"]);
        $age = $dob->diff($today)->y;
        $allowed_roles = ['salon_purchase_manager', 'salon_technician'];

        $error_msgs = [];
        if ($auth_salon_id !== $user_salon_id) {
            $error_msgs['invalid_access'] = "Invalid Access!";
        }
        if (empty($user)) {
            $error_msgs['user'] = "User not found!";
        }
        if (empty($post["full_name"])) {
            $error_msgs["full_name"] = "Provide valid full name!";
        }
        if (!preg_match($pattern, $post["contact_number"])) {
            $error_msgs["contact_number"] = "Provide valid contact number!";
        }
        if ($age < 18) {
            $error_msgs["date_of_birth"] = "Age must be 18 years or above!";
        }
        if ($age > 100) {
            $error_msgs["date_of_birth"] = "Invalid date of birth!";
        }
        if (!in_array($post["role"], $allowed_roles)) {
            $error_msgs["role"] = "Provide valid user role!";
        }
        if ($user->data->user_email !== $post["email"]) {
            $is_email_exists = email_exists($post['email']);
            if ($is_email_exists) {
                $error_msgs["email"] = "Email address is already in use!";
            }
        }
        if ($user->data->user_login !== $post["contact_number"]) {
            $is_mobile_exists = username_exists($post['contact_number']);
            if ($is_mobile_exists) {
                $error_msgs["contact_number"] = "Mobile number is already in use!";
            }
        }

        if (empty($error_msgs)) {
            $user_data = [
                'ID' => $user_id,
                'role' => $post["role"]
            ];
            wp_update_user($user_data);
            if ($user->data->user_email !== $post["email"]) {
                global $wpdb;
                $updated = $wpdb->update(
                    $wpdb->users,
                    [
                        'user_email' => $post['email'],
                    ],
                    ['ID' => $user_id],
                );
            }
            if ($user->data->user_login !== $post["contact_number"]) {
                global $wpdb;
                $updated = $wpdb->update(
                    $wpdb->users,
                    [
                        'user_login' => $post['contact_number'],
                    ],
                    ['ID' => $user_id],
                );
            }
            if (!empty($post['password'])) {
                wp_set_password($post['password'], $user_id);
            }
            update_user_meta($user_id, 'access_disabled', false);
            update_user_meta($user_id, "ylt_full_name", $post["full_name"]);
            update_user_meta($user_id, "ylt_contact_number", $post["contact_number"]);
            update_user_meta($user_id, "ylt_date_of_birth", $post["date_of_birth"]);
            update_user_meta($user_id, "ylt_gender", $post["gender"]);
            update_user_meta($user_id, "ylt_registration_date", $post["registration_date"]);
            wp_send_json(["success" => true]);
        } else {
            wp_send_json(["errors" => $error_msgs]);
        }
        wp_die();
    }

    public function deactivate($request)
    {
        $auth_user_id = get_current_user_id();
        $params = $request->get_params();
        $user_id = $params["id"];
        $auth_salon_id = get_user_meta($auth_user_id, 'ylt_salon_id', true);
        $user_salon_id = get_user_meta($user_id, 'ylt_salon_id', true);

        if ($auth_salon_id !== $user_salon_id) {
            return new WP_Error(
                'cannot_deactivate_admin',
                "Cannot deactivate other salon's member",
                array('status' => 403)
            );
        }
        if (user_can($user_id, 'administrator')) {
            return new WP_Error(
                'cannot_deactivate_admin',
                'Cannot deactivate administrator accounts',
                array('status' => 403)
            );
        }
        if ($auth_user_id === $user_id) {
            return new WP_Error(
                'cannot_deactivate_self',
                'Cannot deactivate your own account',
                array('status' => 403)
            );
        }

        global $wpdb;
        $wpdb->query('START TRANSACTION');
        try {
            $user = new WP_User($user_id);
            $user->remove_all_caps();
            $user->set_role('');

            update_user_meta($user_id, 'access_disabled', true);
            update_user_meta($user_id, 'deactivated_at', current_time('mysql'));
            update_user_meta($user_id, 'deactivated_by', $auth_user_id);
            $wpdb->query('COMMIT');
            wp_send_json([
                'success' => true,
                'message' => 'User successfully deactivated',
                'user_id' => $user_id
            ]);
            wp_die();
        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            return new WP_Error(
                'deactivation_failed',
                'Failed to deactivate user: ' . $e->getMessage(),
                array('status' => 500)
            );
        }
    }

    public function profile_update(WP_REST_Request $request)
    {
        $user_id = get_current_user_id();
        $post = json_decode($request->get_body(), true);
        $user = get_user_by('id', $user_id);

        $today = new DateTime();
        $dob = new DateTime($post["date_of_birth"]);
        $age = $dob->diff($today)->y;

        $error_msgs = [];
        if (empty($user)) {
            $error_msgs['user'] = "User not found!";
        }
        if (empty($post["full_name"])) {
            $error_msgs["full_name"] = "Provide valid full name!";
        }
        if ($age < 18) {
            $error_msgs["date_of_birth"] = "Age must be 18 years or above!";
        }
        if (empty($error_msgs)) {
            $user_data = [
                'ID' => $user_id
            ];
            $user = wp_update_user($user_data);
            update_user_meta($user_id, "ylt_full_name", $post["full_name"]);
            update_user_meta($user_id, "ylt_gender", $post["gender"]);
            update_user_meta($user_id, "ylt_date_of_birth", $post["date_of_birth"]);
            if (!empty($post['password'])) {
                wp_set_password($post['password'], $user_id);
            }
            wp_send_json(["success" => true]);
        } else {
            wp_send_json(["errors" => $error_msgs]);
        }
        wp_die();
    }

    public function clear_cart(WP_REST_Request $request)
    {
        global $wpdb;
        $user_id = get_current_user_id();
        delete_user_meta(get_current_user_id(), '_woocommerce_persistent_cart_' . get_current_blog_id());
        $wpdb->delete(
            $wpdb->prefix . 'woocommerce_sessions',
            ['session_key' => $user_id],
            ['%s']
        );
        return rest_ensure_response(['message' => 'Cart cleared successfully']);
    }

    public function get_product_sops(WP_REST_Request $request)
    {
        $args = [
            'post_type' => 'product',
            'meta_key'  => 'sop_pdf',
            'meta_value' => 0,
            'meta_compare' => '>='
        ];
        $products = new WP_Query($args);
        $data = [];
        foreach ($products->get_posts() as $product) {
            $data[] = [
                'name' => $product->post_title,
                'id' => $product->ID,
                'sop_images' => get_field('images', $product->ID),
                'sop_description' => get_field('sop_description', $product->ID),
                'sop_pdf' => get_field('sop_pdf', $product->ID),
            ];
        }
        wp_send_json($data);
        wp_die();
    }

    public function product_review(WP_REST_Request $request)
    {
        $user_id = get_current_user_id();
        $user_info = get_userdata($user_id);
        $params = $request->get_url_params();
        $post = json_decode($request->get_body(), true);
        $product_id = $params['product_id'];

        if (! $user_info) {
            return new WP_Error('invalid_user', 'User does not exist.');
        }

        // Prepare the comment data
        $commentdata = array(
            'comment_post_ID'      => $product_id,
            'comment_author'       => $user_info->user_email,
            'comment_author_email' => $user_info->user_email,
            'comment_content'      => $post['review_content'],
            'comment_type'         => 'review',
            'comment_parent'       => 0,
            'user_id'              => $user_id,
            'comment_approved'     => 1,
        );

        // Insert the comment
        $comment_id = wp_insert_comment($commentdata);

        if (! $comment_id) {
            return new WP_Error('comment_failed', 'Failed to add comment.');
        }

        // Add rating meta
        add_comment_meta($comment_id, 'rating', $post['ratings']);
        add_comment_meta($comment_id, 'verified', '1'); // Optional: mark as verified

        return ['success' => true];
    }

    public function get_product_review(WP_REST_Request $request)
    {
        $user_id = get_current_user_id();
        $params = $request->get_url_params();
        $product_id = $params['product_id'];
        $product = wc_get_product($product_id);
        $args = array(
            'user_id'      => $user_id,
            'post_id'      => $product->get_parent_id() ? $product->get_parent_id() : $product_id,
            'type'         => 'review',
            'number'       => 1,
            'order'        => 'DESC',
        );
        $comments = get_comments($args);
        $review['ratings'] = empty($comments) ? 0 : get_comment_meta($comments[0]->comment_ID, 'rating', true);
        $review['content'] = empty($comments) ? '' : $comments[0]->comment_content;
        $review['can_review'] = empty($comments);
        wp_send_json($review);
        wp_die();
    }

    public function get_coupons(WP_REST_Request $request)
    {
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $args = [
            'post_type' => 'shop_coupon',
            'posts_per_page'  => -1,
        ];
        $data = get_posts($args);
        $coupons = [];
        foreach ($data as $d) {
            $salon_ids = get_field('salon_id', $d->ID);
            if (empty($salon_ids) || in_array($salon_id, $salon_ids)) {
                $coupons[] = $d->post_title;
            }
        }
        wp_send_json($coupons);
        wp_die();
    }

    public function best_seller_products(WP_REST_Request $request)
    {
        $args = [
            'posts_per_page' => -1,
            'post_type' => 'product',
            'tax_query' => [
                [
                    'taxonomy' => 'promotion',
                    'field' => 'slug',
                    'terms' => 'best-selling-products',
                ]
            ],
            'fields' => 'ids'
        ];
        $products = get_posts($args);
        wp_send_json($products);
        wp_die();
    }

    public function revert_order_status(WP_REST_Request $request)
    {
        $params = $request->get_url_params();
        $order_id = $params['order_id'];
        $order = wc_get_order($order_id);
        if ($order->get_payment_method() === 'ylt_phonepe') {
            $order->update_status('checkout-draft', __('Customer closed payment popup.', 'woocommerce'));
            $order->delete_meta_data('salon_id');
            $order->delete_meta_data('pay_later_api_request');
            $order->delete_meta_data('_phonepe_order_id');
            $order->save();
        }
        if ($order->get_payment_method() === 'pay_later') {
            $order->update_status('pending', __('Customer cancelled payment popup.', 'woocommerce'));
        }
        wp_send_json(['success' => true]);
        wp_die();
    }
}
