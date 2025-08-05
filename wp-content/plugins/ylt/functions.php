<?php
if (!defined('ABSPATH')) {
    exit;
}
use Tmeister\Firebase\JWT\JWT;
use Tmeister\Firebase\JWT\Key;

function formatDate(string $dateString): string {
    $date = new DateTime($dateString);
    $now = new DateTime();
    $yesterday = (clone $now)->modify('-1 day');

    if ($date->format('Y-m-d') === $now->format('Y-m-d')) {
        return $date->format('l \a\t h:ia');
    } elseif ($date->format('Y-m-d') === $yesterday->format('Y-m-d')) {
        return 'Yesterday at ' . $date->format('h:ia');
    } else {
        return $date->format('d-m-Y H:i:s');
    }
}

if(!function_exists("_dd")) {
	function _dd($data, $true = true) {
		echo "<pre>";
		print_r($data);
		echo "</pre>";
		if($true) {
			exit;
		}
	}
}

function ylt_create_woocommerce_notification($order_id, $type) {
    if (!$order_id) return;

    $order = wc_get_order($order_id);
    if (!$order) return;

    $user_id = $order->get_user_id();
    if (!$user_id) return;

    switch ($type) {
        case 'order_placed':
            $title = sprintf(__('New Order #%s Placed', 'adv-notifications'), $order->get_order_number());
            $content = sprintf(
                __('Your order #%s has been successfully placed. Total: %s', 'adv-notifications'),
                $order->get_order_number(),
                $order->get_formatted_order_total()
            );
            break;
        case 'order_status':
            $title = sprintf(__('Order #%s Status Updated', 'adv-notifications'), $order->get_order_number());
            $content = sprintf(
                __('Your order #%s status has been updated to: %s', 'adv-notifications'),
                $order->get_order_number(),
                wc_get_order_status_name($order->get_status())
            );
            break;
        default:
            return;
    }

    return ylt_store_notification($title, $content, array(
        'users' => array($user_id)
    ));
}

function ylt_store_notification($title, $content, $recipients = array()) {
    $notification = array(
        'post_title' => wp_strip_all_tags($title),
        'post_content' => wp_kses_post($content),
        'post_status' => 'publish',
        'post_type' => 'ylt_notification',
    );

    $notification_id = wp_insert_post($notification);

    if (!is_wp_error($notification_id)) {
        if (!empty($recipients['users'])) {
            update_post_meta($notification_id, '_ylt_recipient_users', $recipients['users']);
        }
    }

    return $notification_id;
}

function ylt_rest_permission_callback() {
    return is_user_logged_in();
}

function ylt_save_salon_history($data) {
    global $wpdb;
    $wpdb->insert($wpdb->prefix."salon_history", $data);
}

function ylt_get_salon_revenue($salon_id, $start_date = '', $end_date = '') {
    global $wpdb;
    $sql = "SELECT SUM(o.total_amount) as revenue, om.meta_key, om.meta_value
    FROM {$wpdb->prefix}wc_orders_meta as om
    INNER JOIN {$wpdb->prefix}wc_orders as o
    ON o.id = om.order_id AND om.meta_key = 'salon_id'
    INNER JOIN {$wpdb->prefix}posts as p
    ON p.ID = om.meta_value
    WHERE om.meta_value = {$salon_id} AND o.status = 'wc-completed'";
    if(!empty($start_date) && !empty($end_date)) {
        $sql .= " AND o.date_created_gmt >= '".date('Y-m-d', strtotime($start_date)). "' AND o.date_created_gmt <= '". date('Y-m-d', strtotime($end_date))."'";
    }
    $data = $wpdb->get_row($sql, ARRAY_A);
    $revenue = empty($data) ? 0 : $data['revenue'];
    return $revenue;
}

function ylt_get_ai_mapping($label, $key) {
    $label_mappings = [
        "color_fading" => [
            'Color Fading|0|No fading, hair color is fully vibrant',
            'Color Fading|1|Color faded only 1 level',
            'Color Fading|2|Color faded 2 levels',
            'Color Fading|3|Color faded 3 levels',
            'Color Fading|4|Color faded 4 levels',
            'Color Fading|5|Color faded 5 levels',
        ],
        "recommended_treatment" => [
            'AI Recommended Treatment|BTX|BTX',
            'AI Recommended Treatment|Nano Plastia|Nano Plastia',
        ],
        "lasting_washes" => [
            'Lasting & Washes|Moderate lasting|3 - 4 months (36 - 48 washes)',
            'Lasting & Washes|Medium lasting|4 - 5 months (48 - 60 washes)',
            'Lasting & Washes|Lasting for a longer period|5 - 6 months (60 - 72 washes)',
            'Lasting & Washes|Lasting for a very long period|6 - 7 months (72 - 84 washes)',
        ],
        "pre_post_treatment" => [
            'Pre/Post Treatment|Before|Before',
            'Pre/Post Treatment|After|After',
        ],
        "density" => [
            'Density|Sparse|Few hair strands, significant scalp visibility.',
            'Density|Fine|Noticeable gaps between hair strands.',
            'Density|Medium|Moderate spacing between hair strands.',
            'Density|Thick|Hair strands are closely packed together.',
        ],
        "color" => [
            'Color|Virgin|Natural hair color or virgin hair',
            'Color|Henna|Henna colored hair',
            'Color|Boxed / Metallic|At home colored hair',
            'Color|Global / Highlights|At salon - professionally colored hair',
            'Color|Semi permanent colors|Hair with semi permanent fashion colors',
        ],
        "damage" => [
            'Damage|0|No visible damage, healthy hair.',
            'Damage|1 - 20%|Minimal damage, slight dryness or split ends.',
            'Damage|21 - 40%|Noticeable damage, mild frizz or dryness.',
            'Damage|41 - 60%|Significant damage, including visible frizz and dullness.',
            'Damage|61 - 80%|Extensive damage, breakage, and severe dryness.',
            'Damage|81 - 100%|Severe damage, extensive breakage, and extreme dryness.',
        ],
        "texture" => [
            'Texture|Straight|Hair lies flat with minimal or no waves.',
            "Texture|Wavy|Gentle waves with an 'S' shape.",
            'Texture|Curly|Defined curls with visible loops.',
            'Texture|Coily|Tight, zigzag curls or coils.',
        ],
        "straightness" => [
            'Straightness|0|No straightness, hair is fully curly or coily.',
            'Straightness|1 - 20%|Slight straightness, with predominantly wavy or curly hair.',
            'Straightness|21 - 40%|Minor straightness, mixed with waves or curls.',
            'Straightness|41 - 60%|Balanced straightness and waves or curls.',
            'Straightness|61 - 80%|Mostly straight, with slight waves or curls.',
            'Straightness|81 - 100%|Completely straight, no waves or curls.',
        ],
        "smoothness" => [
            'Smoothness|None|No smoothness, hair is extremely frizzy.',
            'Smoothness|Low|Limited smoothness, noticeable frizz.',
            'Smoothness|Medium|Balanced smoothness with some frizz.',
            'Smoothness|High|Completely smooth, no frizz.',
        ],
        "shine" => [
            'Shine|None|No shine, hair appears dull.',
            'Shine|Low|Minimal shine, mostly dull.',
            'Shine|Medium|Moderate shine, visible gloss.',
            'Shine|High|High shine, hair reflects light well.',
        ]
    ];
    if($label === 'all') {
        return $label_mappings;
    }
    return $label_mappings[$label][$key];
}

function ylt_get_ai_product_mapping($density, $color, $texture) {
    $key = $density.$color.$texture;
    $nano = ['000', '001', '002', '003', '010', '011', '012', '013', '040', '041', '042', '043', '100', '101', '102', '103', '110', '111', '112', '113', '140', '141', '142', '143', '200', '201', '202', '203', '210', '211', '212', '213', '240', '241', '242', '243', '300', '301', '302', '303', '310', '311', '312', '313', '340', '341', '342', '343'];
    $btx = ['020', '021', '022', '023', '030', '031', '032', '033',  '120', '121', '122', '123', '130', '131', '132', '133',  '220', '221', '222', '223', '230', '231', '232', '233',  '320', '321', '322', '323', '330', '331', '332', '333'];
    $is_nano = in_array($key, $nano);
    $is_btx = in_array($key, $btx);
    $type = '';
    if($is_nano) {
        $type = 'nano';
    }
    if($is_btx) {
        $type = 'btx';
    }
    return $type;
}

function get_states() {
    $states = [
        "AP" => "Andhra Pradesh",
        "AR" => "Arunachal Pradesh",
        "AS" => "Assam",
        "BR" => "Bihar",
        "CT" => "Chhattisgarh",
        "GA" => "Goa",
        "GJ" => "Gujarat",
        "HR" => "Haryana",
        "HP" => "Himachal Pradesh",
        "JK" => "Jammu and Kashmir",
        "JH" => "Jharkhand",
        "KA" => "Karnataka",
        "KL" => "Kerala",
        "LA" => "Ladakh",
        "MP" => "Madhya Pradesh",
        "MH" => "Maharashtra",
        "MN" => "Manipur",
        "ML" => "Meghalaya",
        "MZ" => "Mizoram",
        "NL" => "Nagaland",
        "OD" => "Odisha",
        "PB" => "Punjab",
        "RJ" => "Rajasthan",
        "SK" => "Sikkim",
        "TN" => "Tamil Nadu",
        "TS" => "Telangana",
        "TR" => "Tripura",
        "UK" => "Uttarakhand",
        "UP" => "Uttar Pradesh",
        "WB" => "West Bengal",
        "AN" => "Andaman and Nicobar Islands",
        "CH" => "Chandigarh",
        "DN" => "Dadra and Nagar Haveli",
        "DD" => "Daman and Diu",
        "DL" => "Delhi",
        "LD" => "Lakshadeep",
        "PY" => "Pondicherry (Puducherry)",
    ];
    return $states;
}

function get_sales_person_stats($user) {
    global $wpdb;
    $count = 0;
    $date = "";
    if(in_array("ylt_demo_team", $user->roles)) {
        $sql = "SELECT count(post_id) as assigned_salons
            FROM {$wpdb->prefix}postmeta
            WHERE meta_key = 'ylt_current_demo_person' AND meta_value = ".$user->ID;
        $count = $wpdb->get_var($sql);
    }
    if(in_array("ylt_sales_team", $user->roles)) {
        $sql = "SELECT count(post_id) as assigned_salons
            FROM {$wpdb->prefix}postmeta
            WHERE meta_key = 'ylt_current_sales_person' AND meta_value = ".$user->ID;
        $count = $wpdb->get_var($sql);
    }
    $sql = "SELECT created_at FROM {$wpdb->prefix}salon_history WHERE assigned_to_id = {$user->ID} ORDER BY id DESC LIMIT 0,1";
    $date = $wpdb->get_var($sql);
    return [
        "count" => $count,
        "date"  => $date,
    ];

}

function get_salon_pending_order_total($salon_id) {
    global $wpdb;
    $sql = "SELECT SUM(o.total_amount) as credit_used
    FROM {$wpdb->prefix}wc_orders_meta as om
    INNER JOIN {$wpdb->prefix}wc_orders as o
        ON o.id = om.order_id AND om.meta_key = 'salon_id' AND o.status = 'wc-pending'
    WHERE om.meta_value = {$salon_id} GROUP BY o.status";

    $credit_used = $wpdb->get_var($sql);
    return $credit_used;
}