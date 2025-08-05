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
 * @subpackage Ylt/admin/ajax
 * @author     Parth Shah <pdshah3690@gmail.com>
 */
class Ylt_Admin_Ajax
{

    public function create_salon_member()
    {
        $salon_id = $_POST['salon_id'];
        $post = $_POST;

        $is_email_exists = email_exists($post['email']);
        $is_mobile_exists = username_exists($_POST['contact_number']);

        $email_pattern = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
        $phone_pattern = '/^\d{10}$/';
        $password_pattern = '/^.{4,}$/';


        $today = new DateTime();
        $dob = new DateTime($post["dob"]);
        $age = $dob->diff($today)->y;
        $allowed_roles = ['salon_admin', 'salon_purchase_manager', 'salon_technician'];

        $error_msgs = [];
        $roles = get_editable_roles();
        if ($is_email_exists) {
            $error_msgs["email"] = "User already exists!";
        }
        if (!preg_match($email_pattern, $post["email"])) {
            $error_msgs["email"] = "Provide valid email address!";
        }
        if (!preg_match($phone_pattern, $post["contact_number"])) {
            $error_msgs["contact_number"] = "Provide valid contact number!";
        }
        if (empty($post["full_name"])) {
            $error_msgs["full_name"] = "Provide valid full name!";
        }
        if ($is_mobile_exists) {
            $error_msgs["contact_number"] = "Mobile number is already in use.";
        }
        if ($age > 100) {
            $error_msgs["dob"] = "Invalid date of birth!";
        }
        if ($age < 18) {
            $error_msgs["dob"] = "Age must be 18 years or above!";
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
            update_user_meta($new_user_id, "ylt_date_of_birth", $post["dob"]);
            update_user_meta($new_user_id, "ylt_gender", $post["gender"]);
            update_user_meta($new_user_id, "ylt_registration_date", date("Y-m-d"));
            wp_send_json(["success" => true, "user_id" => $new_user_id, "role" => $roles[$post["role"]]['name']]);
        } else {
            wp_send_json(["errors" => $error_msgs]);
        }
        wp_die();
    }

    public function deactivate_salon_member()
    {
        global $wpdb;
        $wpdb->query('START TRANSACTION');
        try {
            $user = new WP_User($_POST["user_id"]);
            $user->remove_all_caps();
            $user->set_role('');

            update_user_meta($_POST["user_id"], 'access_disabled', true);
            update_user_meta($_POST["user_id"], 'deactivated_at', current_time('mysql'));
            update_user_meta($_POST["user_id"], 'deactivated_by', get_current_user_id());
            $wpdb->query('COMMIT');
            wp_send_json([
                'success' => true,
                'message' => 'User successfully deactivated',
                'user_id' => $_POST["user_id"]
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

    public function edit_salon_member()
    {
        $user = new WP_User($_POST["user_id"]);
        $member_roles = array_shift(array_values($user->roles));
        $data = [
            "id" => $user->ID,
            "email" => $user->data->user_email,
            "full_name" => get_user_meta($user->ID, "ylt_full_name", true),
            "contact_number" => get_user_meta($user->ID, "ylt_contact_number", true),
            "dob" => get_user_meta($user->ID, "ylt_date_of_birth", true),
            "gender" => get_user_meta($user->ID, "ylt_gender", true),
            "registration_date" => get_user_meta($user->ID, "ylt_registration_date", true),
            "role" => $member_roles,
        ];
        wp_send_json($data);
        wp_die();
    }

    public function update_salon_member()
    {
        global $wpdb;
        $phone_pattern = '/^\d{10}$/';
        $user = get_user_by('id', $_POST["user_id"]);
        $roles = get_editable_roles();
        $user->set_role($_POST["role"]);
        update_user_meta($_POST["user_id"], "ylt_full_name", $_POST["full_name"]);
        update_user_meta($_POST["user_id"], "ylt_date_of_birth", $_POST["dob"]);
        update_user_meta($_POST["user_id"], "ylt_gender", $_POST["gender"]);
        update_user_meta($_POST["user_id"], "ylt_registration_date", $_POST["registration_date"]);
        update_user_meta($_POST["user_id"], 'access_disabled', false);
        if (!empty($_POST['password'])) {
            wp_set_password($_POST['password'], $user->ID);
        }
        $error_msgs = [];
        if (!preg_match($phone_pattern, $_POST['contact_number'])) {
            $error_msgs["contact_number"] = "Provide valid contact number!";
        }
        if ($user->data->user_email !== $_POST["email"]) {
            $is_email_exists = email_exists($_POST['email']);
            if (empty($is_email_exists)) {
                $updated = $wpdb->update(
                    $wpdb->users,
                    [
                        'user_email' => $_POST['email'],
                    ],
                    ['ID' => $user->ID],
                );
            } else {
                $error_msgs["email"] = "This email is already in use!";
            }
        }
        if ($user->data->user_login !== $_POST["contact_number"]) {
            $is_mobile_exists = username_exists($_POST['contact_number']);
            if (empty($is_mobile_exists)) {
                update_user_meta($_POST["user_id"], "ylt_contact_number", $_POST["contact_number"]);
                $updated = $wpdb->update(
                    $wpdb->users,
                    [
                        'user_login' => $_POST['contact_number'],
                    ],
                    ['ID' => $user->ID],
                );
            } else {
                $error_msgs["contact_number"] = "Mobile number is already in use!";
            }
        }
        wp_send_json([
            "success" => true,
            "user_id" => $_POST["user_id"],
            "role" => empty($_POST["role"]) ? "Deactivated" : $roles[$_POST["role"]]['name'],
            "errors" => $error_msgs,
        ]);
        wp_die();
    }

    public function ylt_assign_loyalty_program()
    {
        if (wp_doing_ajax()) {
            $salon_ids = empty($_POST["salon_id"]) ? [] : $_POST["salon_id"];
            $loyalty_program_id = $_POST["loyalty_program_id"];
            $past_salons = get_post_meta($loyalty_program_id, 'assigned_salon_ids', true);
            $past_salons = empty($past_salons) ? [] : $past_salons;
            update_post_meta($loyalty_program_id, 'assigned_salon_ids', $salon_ids);
            foreach ($salon_ids as $id) {
                update_post_meta($id, 'current_loyalty_program', $loyalty_program_id);
            }
            foreach ($past_salons as $id) {
                if (!in_array($id, $salon_ids)) {
                    delete_post_meta($id, 'current_loyalty_program');
                }
            }
            wp_send_json(["success" => true]);
            wp_die();
        }
    }

    public function ylt_assign_sales_person()
    {
        if (wp_doing_ajax()) {
            global $wpdb;
            $sales_person_id = get_post_meta($_POST["salon_id"], "ylt_current_sales_person", true);
            $sales_person_id = empty($sales_person_id) ? 0 : $sales_person_id;
            update_post_meta($_POST["salon_id"], "ylt_current_sales_person", $_POST["sales_person_id"]);
            update_post_meta($_POST["salon_id"], "ylt_sales_person_time_stamp", current_time('mysql'));
            if ($_POST["sales_person_id"] == 0) {
                $data = [
                    "user_id" => get_current_user_id(),
                    "salon_id" => $_POST["salon_id"],
                    "description" => "Unassigned sales person",
                    "type" => "UNASSIGNED_SALES_PERSON",
                    "assigned_to_id" => 0,
                ];
            } elseif ($sales_person_id == 0 && $_POST["sales_person_id"] > 0) {
                $person = get_user_by('id', $_POST["sales_person_id"]);
                $data = [
                    "user_id" => get_current_user_id(),
                    "salon_id" => $_POST["salon_id"],
                    "description" => "Assigned sales person {$person->display_name} #" . $_POST["sales_person_id"],
                    "type" => "ASSIGN_NEW_SALES_PERSON",
                    "assigned_to_id" => $person->ID,
                ];
            } else {
                $person = get_user_by('id', $_POST["sales_person_id"]);
                $person2 = get_user_by('id', $sales_person_id);
                $data = [
                    "user_id" => get_current_user_id(),
                    "salon_id" => $_POST["salon_id"],
                    "description" => "Changed sales person FROM " . $person2->display_name . " #{$sales_person_id} to " . $person->display_name . " #" . $person->display_name,
                    "assigned_to_id" => $person->ID,
                    "type" => "UPDATE_SALES_PERSON"
                ];
            }
            ylt_save_salon_history($data);
            $sql = "SELECT * FROM {$wpdb->prefix}salon_history WHERE salon_id = " . $_POST['salon_id'] . " ORDER BY id DESC";
            $history = $wpdb->get_results($sql, ARRAY_A);
            $html = "";
            foreach ($history as $h) {
                $user = get_user_by('id', $h['user_id']);
                $html .= "<tr>";
                $html .= "<td>" . $user->display_name . "</td>";
                $html .= "<td>" . $h["description"] . "</td>";
                $html .= "<td>" . $h["type"] . "</td>";
                $html .= "<td>" . date("d-m-Y, H:i a", strtotime($h["created_at"])) . "</td>";
                $html .= "</tr>";
            }
            echo $html;
            wp_die();
        }
    }

    public function ylt_assign_demo_person()
    {
        if (wp_doing_ajax()) {
            global $wpdb;
            $demo_person_id = get_post_meta($_POST["salon_id"], "ylt_current_demo_person", true);
            $demo_person_id = empty($demo_person_id) ? 0 : $demo_person_id;
            if( $demo_person_id == $_POST["demo_person_id"] ) {
                // Do nothing...
                wp_die();
            }
            update_post_meta($_POST["salon_id"], "ylt_current_demo_person", $_POST["demo_person_id"]);
            update_post_meta($_POST["salon_id"], "ylt_demo_person_time_stamp", current_time('mysql'));
            if ($_POST["demo_person_id"] == 0) {
                $data = [
                    "user_id" => get_current_user_id(),
                    "salon_id" => $_POST["salon_id"],
                    "description" => "Unassigned demo person",
                    "type" => "UNASSIGNED_DEMO_PERSON",
                    "assigned_to_id" => 0,
                ];
            } elseif ($demo_person_id == 0 && $_POST["demo_person_id"] > 0) {
                $person = get_user_by('id', $_POST["demo_person_id"]);
                $data = [
                    "user_id" => get_current_user_id(),
                    "salon_id" => $_POST["salon_id"],
                    "description" => "Assigned demo person {$person->display_name} #" . $_POST["demo_person_id"],
                    "type" => "ASSIGN_NEW_DEMO_PERSON",
                    "assigned_to_id" => $person->ID,
                ];
            } else {
                $person = get_user_by('id', $_POST["demo_person_id"]);
                $person2 = get_user_by('id', $demo_person_id);

                $data = [
                    "user_id" => get_current_user_id(),
                    "salon_id" => $_POST["salon_id"],
                    "description" => "Changed demo person FROM " . $person2->display_name . " #{$demo_person_id} to " . $person->display_name . " #" . $person->display_name,
                    "type" => "UPDATE_DEMO_PERSON",
                    "assigned_to_id" => $person->ID,
                ];
            }
            ylt_save_salon_history($data);
            $sql = "SELECT * FROM {$wpdb->prefix}salon_history WHERE salon_id = " . $_POST['salon_id'] . " ORDER BY id DESC";
            $history = $wpdb->get_results($sql, ARRAY_A);
            $html = "";
            foreach ($history as $h) {
                $user = get_user_by('id', $h['user_id']);
                $html .= "<tr>";
                $html .= "<td>" . $user->display_name . "</td>";
                $html .= "<td>" . $h["description"] . "</td>";
                $html .= "<td>" . $h["type"] . "</td>";
                $html .= "<td>" . date("d-m-Y, H:i a", strtotime($h["created_at"])) . "</td>";
                $html .= "</tr>";
            }
            echo $html;
            wp_die();
        }
    }

    public function ylt_revenue_stats_filter()
    {
        if (wp_doing_ajax()) {
            global $wpdb;
            $salon_id = $_POST['salon_id'];
            $sql = "SELECT SUM(o.total_amount) as revenue, COUNT(o.id) as total_orders, om.meta_key, om.meta_value, o.status
                FROM {$wpdb->prefix}wc_orders_meta as om
                INNER JOIN {$wpdb->prefix}wc_orders as o
                ON o.id = om.order_id AND om.meta_key = 'salon_id' AND o.status != 'wc-failed'
                WHERE om.meta_value = {$salon_id}";
            if (!empty($_POST['start_date'])) {
                $sql .= " AND o.date_created_gmt >= '" . date("Y-m-d", strtotime($_POST['start_date'])) . "'";
            }
            if (!empty($_POST['end_date'])) {
                $sql .= " AND o.date_created_gmt <= '" . date("Y-m-d", strtotime($_POST['end_date'])) . "'";
            }
            $sql .= " GROUP BY o.status";

            $data = $wpdb->get_results($sql, ARRAY_A);
            $total_revenue = $pending_revenue = $captured_revenue = 0;
            $total_orders = $pending_orders = $completed_orders = 0;
            foreach ($data as $d) {
                $total_revenue = $total_revenue + $d['revenue'];
                $total_orders = $total_orders + $d['total_orders'];
                if ($d['status'] === 'wc-completed') {
                    $captured_revenue = $captured_revenue + $d['revenue'];
                    $completed_orders = $completed_orders + $d['total_orders'];
                } else {
                    $pending_revenue = $pending_revenue + $d['revenue'];
                    $pending_orders = $pending_orders + $d['total_orders'];
                }
            }
            $response = [
                "total_revenue" => $total_revenue,
                "pending_revenue" => $pending_revenue,
                "captured_revenue" => $captured_revenue,
                "total_orders" => $total_orders,
                "pending_orders" => $pending_orders,
                "completed_orders" => $completed_orders,
            ];
            wp_send_json($response);
            wp_die();
        }
    }

    public function ylt_filter_ai_reports()
    {
        if (wp_doing_ajax()) {
            global $wpdb;

            $salon_id = !empty($_POST['salon_id']) ? intval($_POST['salon_id']) : '';
            $user_id = !empty($_POST['user_id']) ? intval($_POST['user_id']) : '';
            $status = !empty($_POST['status']) ? sanitize_text_field($_POST['status']) : '';

            $response = [
                'salons' => [],
                'users' => [],
                'statuses' => []
            ];

            // Get filtered salon members
            $salon_members_args = [
                'role__in' => [
                    "salon_admin",
                    "salon_purchase_manager",
                    "salon_technician",
                ]
            ];

            if (!empty($salon_id)) {
                $salon_members_args['meta_query'] = [
                    [
                        'key' => 'ylt_salon_id',
                        'value' => $salon_id,
                        'compare' => '='
                    ]
                ];
            }

            if (!empty($status)) {
                // Get user IDs that have reports with this status
                $user_ids_sql = "SELECT DISTINCT salon_member_id FROM {$wpdb->prefix}ai_analysis WHERE status = %s";
                $params = [$status];
                if (!empty($salon_id)) {
                    $user_ids_sql .= " AND salon_id = %d";
                    $params[] = $salon_id;
                }
                $user_ids = $wpdb->get_col($wpdb->prepare($user_ids_sql, ...$params));

                if (!empty($user_ids)) {
                    if (isset($salon_members_args['meta_query'])) {
                        $salon_members_args['include'] = $user_ids;
                    } else {
                        $salon_members_args['include'] = $user_ids;
                    }
                } else {
                    $salon_members_args['include'] = [0]; // No users found
                }
            }

            $salon_members = get_users($salon_members_args);
            foreach ($salon_members as $user) {
                $response['users'][] = [
                    'id' => $user->ID,
                    'name' => get_user_meta($user->ID, 'ylt_full_name', true)
                ];
            }

            // Get filtered salons
            $salons_args = [
                'post_type' => 'salon',
                'posts_per_page' => -1,
                'meta_query' => [[
                    'key' => 'status',
                    'value' => 'active'
                ]]
            ];

            if (!empty($user_id)) {
                $user_salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
                if ($user_salon_id) {
                    $salons_args['include'] = [$user_salon_id];
                }
            }

            if (!empty($status)) {
                // Get salon IDs that have reports with this status
                $salon_ids_sql = "SELECT DISTINCT salon_id FROM {$wpdb->prefix}ai_analysis WHERE status = %s";
                $params = [$status];
                if (!empty($user_id)) {
                    $salon_ids_sql .= " AND salon_member_id = %d";
                    $params[] = $user_id;
                }
                $salon_ids = $wpdb->get_col($wpdb->prepare($salon_ids_sql, ...$params));

                if (!empty($salon_ids)) {
                    if (isset($salons_args['include'])) {
                        $salons_args['include'] = array_intersect($salons_args['include'], $salon_ids);
                    } else {
                        $salons_args['include'] = $salon_ids;
                    }
                } else {
                    $salons_args['include'] = [0]; // No salons found
                }
            }

            $salons = get_posts($salons_args);
            foreach ($salons as $salon) {
                $response['salons'][] = [
                    'id' => $salon->ID,
                    'name' => $salon->post_title
                ];
            }

            // Get available statuses
            $status_sql = "SELECT DISTINCT status FROM {$wpdb->prefix}ai_analysis";
            $status_where_conditions = [];
            $status_params = [];

            if (!empty($salon_id)) {
                $status_where_conditions[] = "salon_id = %d";
                $status_params[] = $salon_id;
            }
            if (!empty($user_id)) {
                $status_where_conditions[] = "salon_member_id = %d";
                $status_params[] = $user_id;
            }

            if (!empty($status_where_conditions)) {
                $status_sql .= " WHERE " . implode(" AND ", $status_where_conditions);
                $status_sql = $wpdb->prepare($status_sql, ...$status_params);
            }

            $available_statuses = $wpdb->get_col($status_sql);
            $response['statuses'] = $available_statuses;

            wp_send_json($response);
            wp_die();
        }
    }

    public function ylt_get_salon_sales_demo_data()
    {
        if( wp_doing_ajax() ) {
            $salon_id = sanitize_text_field( $_POST['salon_id'] );
            $data = [
                "status" => get_field("status", $salon_id),
                "ylt_current_sales_person" => get_post_meta($salon_id, "ylt_current_sales_person", true),
                "ylt_current_demo_person" => get_post_meta($salon_id, "ylt_current_demo_person", true),
            ];
            wp_send_json( $data, 200 );
            wp_die();
        }
    }

    public function wp_ajax_update_salon_sales_demo_data()
    {
        if( wp_doing_ajax() ) {
            global $wpdb;
            $demo_person_id = get_post_meta($_POST["salon_id"], "ylt_current_demo_person", true);
            $demo_person_id = empty($demo_person_id) ? 0 : $demo_person_id;
            $_POST["demo_person_id"] = empty($_POST["demo_person_id"]) ? 0 : $_POST["demo_person_id"];
            if( $demo_person_id != $_POST["demo_person_id"] ) {
                update_post_meta($_POST["salon_id"], "ylt_current_demo_person", $_POST["demo_person_id"]);
                update_post_meta($_POST["salon_id"], "ylt_demo_person_time_stamp", current_time('mysql'));
                if ($_POST["demo_person_id"] == 0) {
                    $data = [
                        "user_id" => get_current_user_id(),
                        "salon_id" => $_POST["salon_id"],
                        "description" => "Unassigned demo person",
                        "type" => "UNASSIGNED_DEMO_PERSON",
                        "assigned_to_id" => 0,
                    ];
                } elseif ($demo_person_id == 0 && $_POST["demo_person_id"] > 0) {
                    $person = get_user_by('id', $_POST["demo_person_id"]);
                    $data = [
                        "user_id" => get_current_user_id(),
                        "salon_id" => $_POST["salon_id"],
                        "description" => "Assigned demo person {$person->display_name} #" . $_POST["demo_person_id"],
                        "type" => "ASSIGN_NEW_DEMO_PERSON",
                        "assigned_to_id" => $person->ID,
                    ];
                } else {
                    $person = get_user_by('id', $_POST["demo_person_id"]);
                    $person2 = get_user_by('id', $demo_person_id);

                    $data = [
                        "user_id" => get_current_user_id(),
                        "salon_id" => $_POST["salon_id"],
                        "description" => "Changed demo person FROM " . $person2->display_name . " #{$demo_person_id} to " . $person->display_name . " #" . $person->display_name,
                        "type" => "UPDATE_DEMO_PERSON",
                        "assigned_to_id" => $person->ID,
                    ];
                }
                ylt_save_salon_history($data);
            }

            $sales_person_id = get_post_meta($_POST["salon_id"], "ylt_current_sales_person", true);
            $sales_person_id = empty($sales_person_id) ? 0 : $sales_person_id;
            $_POST["sales_person_id"] = empty($_POST["sales_person_id"]) ? 0 : $_POST["sales_person_id"];
            if( $sales_person_id != $_POST["sales_person_id"]) {
                update_post_meta($_POST["salon_id"], "ylt_current_sales_person", $_POST["sales_person_id"]);
                update_post_meta($_POST["salon_id"], "ylt_sales_person_time_stamp", current_time('mysql'));
                if ($_POST["sales_person_id"] == 0) {
                    $data = [
                        "user_id" => get_current_user_id(),
                        "salon_id" => $_POST["salon_id"],
                        "description" => "Unassigned sales person",
                        "type" => "UNASSIGNED_SALES_PERSON",
                        "assigned_to_id" => 0,
                    ];
                } elseif ($sales_person_id == 0 && $_POST["sales_person_id"] > 0) {
                    $person = get_user_by('id', $_POST["sales_person_id"]);
                    $data = [
                        "user_id" => get_current_user_id(),
                        "salon_id" => $_POST["salon_id"],
                        "description" => "Assigned sales person {$person->display_name} #" . $_POST["sales_person_id"],
                        "type" => "ASSIGN_NEW_SALES_PERSON",
                        "assigned_to_id" => $person->ID,
                    ];
                } else {
                    $person = get_user_by('id', $_POST["sales_person_id"]);
                    $person2 = get_user_by('id', $sales_person_id);
                    $data = [
                        "user_id" => get_current_user_id(),
                        "salon_id" => $_POST["salon_id"],
                        "description" => "Changed sales person FROM " . $person2->display_name . " #{$sales_person_id} to " . $person->display_name . " #" . $person->display_name,
                        "assigned_to_id" => $person->ID,
                        "type" => "UPDATE_SALES_PERSON"
                    ];
                }
                ylt_save_salon_history($data);
            }

            update_field('status', $_POST['status'], $_POST['salon_id']);
            update_field('salon_note', $_POST['salon_note'], $_POST['salon_id']);
            wp_die();
        }
    }

}