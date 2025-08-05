<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Ylt_AI_Analysis
{

    private $label_db_order = [
        "color_fading",
        "recommended_treatment",
        "lasting_washes",
        "pre_post_treatment",
        "density",
        "color",
        "damage",
        "texture",
        "straightness",
        "smoothness",
        "shine",
    ];
    private $labels = [
        'color_fading',
        'lasting_washes',
        'pre_post_treatment',
        'density',
        'color',
        'damage',
        'texture',
        'straightness',
        'smoothness',
        'shine',
        'recommended_treatment',
    ];

    public function index(WP_REST_Request $request)
    {
        global $wpdb;
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $query = $request->get_query_params();
        $paged = isset($query["page"]) ? intval($query["page"]) : 1;
        $per_page = isset($query["per_page"]) ? intval($query["per_page"]) : 15;
        $offset = ($paged - 1) * $per_page;
        $sql = "SELECT id, name, status, mobile, before_recommended_treatment, selected_treatment, manual_before_density, manual_before_color, manual_before_texture
            FROM {$wpdb->prefix}ai_analysis
            WHERE salon_id = ".$salon_id . "
            ORDER BY id DESC
            LIMIT {$per_page} OFFSET {$offset}";
        $data = $wpdb->get_results($sql, ARRAY_A);
        $data = array_map(function($d) {
            $recommended_treatment = ylt_get_ai_product_mapping($d['manual_before_density'], $d['manual_before_color'], $d['manual_before_texture']);
            $recommended_treatment = $recommended_treatment == 'btx' ? 'BTX' : 'Nano Plastia';
            $value  = ylt_get_ai_mapping('recommended_treatment', $d['before_recommended_treatment']);
            $treatment = empty($d['selected_treatment']) || $d['selected_treatment'] == 'other' ? 'other' : $recommended_treatment;
            $d['before_recommended_treatment'] = empty($treatment) ? (!empty($value) ? explode('|', $value)[1] : '') : ucfirst($treatment);
            $d['status'] = ucfirst($d['status']);
            return $d;
        }, $data);

        $sql = "SELECT COUNT(id) FROM {$wpdb->prefix}ai_analysis WHERE salon_id = ".$salon_id;
        $total_reports = $wpdb->get_var($sql);
        wp_send_json([
            "total_pages" => ceil($total_reports/$per_page),
            "reports"    => $data,
        ]);
        wp_die();
    }

    public function store(WP_REST_Request $request)
    {
        global $wpdb;
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);

        if (empty($_FILES['file'])) {
            return new WP_Error('no_file', 'No file provided', ['status' => 400]);
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $file = $_FILES['file'];

        $upload = wp_handle_upload($file, ['test_form' => false]);

        if (isset($upload['error'])) {
            return new WP_Error('upload_error', $upload['error'], ['status' => 500]);
        }

        $attachment = [
            'post_mime_type' => $upload['type'],
            'post_title'     => sanitize_file_name($upload['file']),
            'post_content'   => '',
            'post_status'    => 'inherit',
        ];

        $attach_id = wp_insert_attachment($attachment, $upload['file']);
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
        wp_update_attachment_metadata($attach_id, $attach_data);

        $dateString = $_POST["dob"];
        $date = DateTime::createFromFormat('d/m/Y', $dateString);
        $dob = $date->format('Y-m-d');

        $ai_data = [
            "salon_id" => $salon_id,
            "salon_member_id" => $user_id,
            "before_attachment_id" => $attach_id,
            "status" => 'incomplete',
            "name" => $_POST["name"],
            "email" => $_POST["email"],
            "mobile" => $_POST["mobile"],
            "dob" => $dob,
            "gender" => $_POST["gender"],
        ];
        foreach ($_POST['predictions'] as $k => $v) {
            $ai_data['before_' . $this->label_db_order[$k]] = $v;
        }

        $wpdb->insert($wpdb->prefix . 'ai_analysis', $ai_data);
        $ai_analysis_id = $wpdb->insert_id;
        $response = [
            "success" => true,
            "analysis_id" => $ai_analysis_id
        ];
        wp_send_json($response);
        wp_die();
    }

    public function view(WP_REST_Request $request)
    {
        global $wpdb;
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $analysis_id = $request->get_url_params()['id'];

        $sql = "SELECT * FROM {$wpdb->prefix}ai_analysis WHERE id = {$analysis_id}";
        $data = $wpdb->get_row($sql, ARRAY_A);
        $report['selected_treatment'] = empty($data['selected_treatment']) ? '' : $data['selected_treatment'];
        $report['other_treatment'] = $data['other_treatment'];
        $report['before'] = [];
        foreach ($this->labels as $label) {
            if($label === 'pre_post_treatment' || $label === 'color_fading' || $label === 'lasting_washes' || $label === 'recommended_treatment') {
                continue;
            }
            $mapping = $label === 'recommended_treatment' ? ylt_get_ai_mapping($label, $data['before_' . $label]) : ylt_get_ai_mapping($label, $data['manual_before_' . $label]);
            $mapping = explode("|", $mapping);
            $report['before'][$label] = [
                "label" => $mapping[0],
                "value" => $mapping[1],
                "text" => $mapping[2],
            ];
        }

        $recommended_treatment = ylt_get_ai_product_mapping($data['manual_before_density'], $data['manual_before_color'], $data['manual_before_texture']);

        $report['before']['business_recommended_treatment'] = [
            "label" => "Product Recommendation",
            "value" => $recommended_treatment === 'nano' ? "Nano Plastia" : "BTX",
            "text" => $recommended_treatment === 'nano' ? "Nano Plastia" : "BTX",
        ];

        $btx_suggested_products = get_field('btx_treatment_products', 'option');
        $nano_suggested_products = get_field('nano_treatment_products', 'option');
        $primary_product = $recommended_treatment === 'nano' ? wc_get_product($nano_suggested_products['primary_recommended_product']) : wc_get_product($btx_suggested_products['primary_recommended_product']);
        $secondary = $recommended_treatment === 'nano' ? $nano_suggested_products['secondary_recommended_products'] : $btx_suggested_products['secondary_recommended_products'];
        $report['recommended_product']['primary'] = [
            'id' => $primary_product->get_id(),
            'slug' => $primary_product->get_slug(),
            'image' => wp_get_attachment_url( $primary_product->get_image_id() ),
            'name' => $primary_product->get_name(),
            'description' => $primary_product->get_short_description(),
            'additional_desc' => $recommended_treatment === 'nano' ? $nano_suggested_products['primary_product_desc'] : $btx_suggested_products['primary_product_desc'],
        ];
        $report['recommended_product']['secondary'] = [];
        foreach($secondary as $id) {
            $product = wc_get_product($id);
            $report['recommended_product']['secondary'][] = [
                'id' => $product->get_id(),
                'slug' => $product->get_slug(),
                'image' => wp_get_attachment_url( $product->get_image_id() ),
                'name' => $product->get_name()
            ];
        }

        $primary_product = $recommended_treatment === 'nano' ? wc_get_product($nano_suggested_products['primary_alternate_product']) : wc_get_product($btx_suggested_products['primary_alternate_product']);
        $secondary = $recommended_treatment === 'nano' ? $nano_suggested_products['secondary_alternate_products'] : $btx_suggested_products['secondary_alternate_products'];
        $report['alternate_product'] = [];
        if(!empty($primary_product)) {
            $report['alternate_product']['primary'] = [
                'id' => $primary_product->get_id(),
                'slug' => $primary_product->get_slug(),
                'image' => wp_get_attachment_url( $primary_product->get_image_id() ),
                'name' => $primary_product->get_name(),
                'description' => $primary_product->get_short_description(),
                'additional_desc' => $recommended_treatment === 'nano' ? $nano_suggested_products['primary_alternate_product_desc'] : $btx_suggested_products['primary_alternate_product_desc'],
            ];
            $report['alternate_product']['secondary'] = [];
            foreach($secondary as $id) {
                $product = wc_get_product($id);
                $report['alternate_product']['secondary'][] = [
                    'id' => $product->get_id(),
                    'slug' => $product->get_slug(),
                    'image' => wp_get_attachment_url( $product->get_image_id() ),
                    'name' => $product->get_name()
                ];
            }
        }
        $report['media'] = wp_get_attachment_url($data['before_attachment_id']);
        $report['name'] = $data['name'];

        wp_send_json($report);
        wp_die();
    }

    public function get_before_result(WP_REST_Request $request)
    {
        global $wpdb;
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $analysis_id = $request->get_url_params()['id'];

        $sql = "SELECT * FROM {$wpdb->prefix}ai_analysis WHERE id = {$analysis_id}";
        $data = $wpdb->get_row($sql, ARRAY_A);
        $report['before'] = [];
        $report['ai_prediction'] = [
            "color_fading" => $data["before_color_fading"],
            "recommended_treatment" => $data["before_recommended_treatment"],
            "lasting_washes" => $data["before_lasting_washes"],
            "pre_post_treatment" => $data["before_pre_post_treatment"],
            "density" => $data["before_density"],
            "color" => $data["before_color"],
            "damage" => $data["before_damage"],
            "texture" => $data["before_texture"],
            "straightness" => $data["before_straightness"],
            "smoothness" => $data["before_smoothness"],
            "shine" => $data["before_shine"],
        ];
        foreach ($this->labels as $label) {
            if($label === 'pre_post_treatment' || $label === 'color_fading' || $label === 'lasting_washes' || $label === 'recommended_treatment') {
                continue;
            }
            $mapping = ylt_get_ai_mapping($label, $data['before_' . $label]);
            $mapping = explode("|", $mapping);
            $report['before'][$label] = [
                "label" => $mapping[0],
                "value" => $mapping[1],
                "text" => $mapping[2],
            ];
        }

        $recommended_treatment = ylt_get_ai_product_mapping($data['before_density'], $data['before_color'], $data['before_texture']);

        $report['before']['business_recommended_treatment'] = [
            "label" => "Product Recommendation",
            "value" => $recommended_treatment === 'nano' ? "Nano Plastia" : "BTX",
            "text" => $recommended_treatment === 'nano' ? "Nano Plastia" : "BTX",
        ];

        $btx_suggested_products = get_field('btx_treatment_products', 'option');
        $nano_suggested_products = get_field('nano_treatment_products', 'option');
        $primary_product = $recommended_treatment === 'nano' ? wc_get_product($nano_suggested_products['primary_recommended_product']) : wc_get_product($btx_suggested_products['primary_recommended_product']);
        $secondary = $recommended_treatment === 'nano' ? $nano_suggested_products['secondary_recommended_products'] : $btx_suggested_products['secondary_recommended_products'];
        $report['recommended_product']['primary'] = [
            'id' => $primary_product->get_id(),
            'slug' => $primary_product->get_slug(),
            'image' => wp_get_attachment_url( $primary_product->get_image_id() ),
            'name' => $primary_product->get_name(),
            'description' => $recommended_treatment === 'nano' ? $nano_suggested_products['primary_product_desc'] : $btx_suggested_products['primary_product_desc'],
        ];
        $report['recommended_product']['secondary'] = [];
        foreach($secondary as $id) {
            $product = wc_get_product($id);
            $report['recommended_product']['secondary'][] = [
                'id' => $product->get_id(),
                'slug' => $product->get_slug(),
                'image' => wp_get_attachment_url( $product->get_image_id() ),
                'name' => $product->get_name()
            ];
        }

        $primary_product = $recommended_treatment === 'nano' ? wc_get_product($nano_suggested_products['primary_alternate_product']) : wc_get_product($btx_suggested_products['primary_alternate_product']);
        $secondary = $recommended_treatment === 'nano' ? $nano_suggested_products['secondary_alternate_products'] : $btx_suggested_products['secondary_alternate_products'];
        $report['alternate_product'] = [];
        if(!empty($primary_product)) {
            $report['alternate_product']['primary'] = [
                'id' => $primary_product->get_id(),
                'slug' => $primary_product->get_slug(),
                'image' => wp_get_attachment_url( $primary_product->get_image_id() ),
                'name' => $primary_product->get_name(),
                'description' => $primary_product->get_short_description(),

            ];
            $report['alternate_product']['secondary'] = [];
            foreach($secondary as $id) {
                $product = wc_get_product($id);
                $report['alternate_product']['secondary'][] = [
                    'id' => $product->get_id(),
                    'slug' => $product->get_slug(),
                    'image' => wp_get_attachment_url( $product->get_image_id() ),
                    'name' => $product->get_name()
                ];
            }
        }
        $report['media'] = wp_get_attachment_url($data['before_attachment_id']);
        $report['name'] = $data['name'];
        $report['mobile'] = $data['mobile'];
        $report['dob'] = $data['dob'];
        $report['email'] = $data['email'];
        $report['gender'] = ucfirst($data['gender']);
        $birthDate = new DateTime($data['dob']);
        $today = new DateTime();
        $report['age'] = $birthDate->diff($today)->y;
        $report['all_mappings'] = [];
        $all_labels = ylt_get_ai_mapping('all', 0);
        foreach($all_labels as $label => $values) {
            foreach($values as $val) {
                $report['all_mappings'][$label][] = [
                    'key' => explode('|', $val)[1],
                    'value' => explode('|', $val)[2],
                ];
            }
        }

        wp_send_json($report);
        wp_die();
    }

    public function get_after_result(WP_REST_Request $request)
    {
        global $wpdb;
        $user_id = get_current_user_id();
        $analysis_id = $request->get_url_params()['id'];

        $sql = "SELECT * FROM {$wpdb->prefix}ai_analysis WHERE id = {$analysis_id}";
        $data = $wpdb->get_row($sql, ARRAY_A);
        $report['after'] = [];
        $report['ai_prediction'] = [
            "color_fading" => $data["after_color_fading"],
            "lasting_washes" => $data["after_lasting_washes"],
            "pre_post_treatment" => $data["after_pre_post_treatment"],
            "density" => $data["after_density"],
            "color" => $data["after_color"],
            "damage" => $data["after_damage"],
            "texture" => $data["after_texture"],
            "straightness" => $data["after_straightness"],
            "smoothness" => $data["after_smoothness"],
            "shine" => $data["after_shine"],
        ];
        foreach ($this->labels as $label) {
            $mapping = ylt_get_ai_mapping($label, $data['after_' . $label]);
            $mapping = explode("|", $mapping);
            $report['after'][$label] = [
                "label" => $mapping[0],
                "value" => $mapping[1],
                "text" => $mapping[2],
            ];
        }

        $report['media'] = wp_get_attachment_url($data['after_attachment_id']);
        $report['selected_treatment'] = empty($data['selected_treatment']) ? '' : $data['selected_treatment'];
        $report['name'] = $data['name'];
        $report['mobile'] = $data['mobile'];
        $report['dob'] = $data['dob'];
        $report['email'] = $data['email'];
        $report['gender'] = ucfirst($data['gender']);
        $birthDate = new DateTime($data['dob']);
        $today = new DateTime();
        $report['age'] = $birthDate->diff($today)->y;
        $report['all_mappings'] = [];
        $all_labels = ylt_get_ai_mapping('all', 0);
        foreach($all_labels as $label => $values) {
            foreach($values as $val) {
                $report['all_mappings'][$label][] = [
                    'key' => explode('|', $val)[1],
                    'value' => explode('|', $val)[2],
                ];
            }
        }
        wp_send_json($report);
        wp_die();
    }

    public function update_before_result(WP_REST_Request $request) {
        global $wpdb;
        $post = $request->get_body();
        $params = $request->get_url_params();
        $post = json_decode($post, true);
        $sql = "SELECT id, before_density, before_color, before_damage, before_texture, before_straightness, before_smoothness, before_shine
        FROM {$wpdb->prefix}ai_analysis
        WHERE id = ". $params['id'];
        $row = $wpdb->get_row($sql, ARRAY_A);
        $keys = [
            "density",
            "color",
            "damage",
            "texture",
            "straightness",
            "smoothness",
            "shine",
        ];
        foreach($keys as $k) {
            $data['manual_before_'.$k] = isset($post[$k]) ? $post[$k] : $row['before_'.$k];
        }
        $wpdb->update($wpdb->prefix."ai_analysis", $data, ["id" => $params['id']]);
        wp_send_json(['success' => true]);
        wp_die();
    }

    public function update_after_result(WP_REST_Request $request) {
        global $wpdb;
        $post = $request->get_body();
        $params = $request->get_url_params();
        $post = json_decode($post, true);
        $sql = "SELECT id, after_density, after_color, after_damage, after_texture, after_straightness, after_smoothness, after_shine
        FROM {$wpdb->prefix}ai_analysis
        WHERE id = ". $params['id'];
        $row = $wpdb->get_row($sql, ARRAY_A);
        $keys = [
            "density",
            "color",
            "damage",
            "texture",
            "straightness",
            "smoothness",
            "shine",
        ];
        $data = [];
        if(!empty($post['other_treatment'])) {
            $data['selected_treatment'] = 'other';
            $data['other_treatment'] = $post['other_treatment'];
        }
        foreach($keys as $k) {
            $data['manual_after_'.$k] = isset($post[$k]) ? $post[$k] : $row['after_'.$k];
        }
        $wpdb->update($wpdb->prefix."ai_analysis", $data, ["id" => $params['id']]);
        wp_send_json(['success' => true]);
        wp_die();
    }

    public function update_analysis_treatment(WP_REST_Request $request)
    {
        global $wpdb;
        $post = json_decode($request->get_body(), true);
        $params = $request->get_url_params();
        $sql = "SELECT id, manual_before_color, manual_before_damage, manual_before_texture
        FROM {$wpdb->prefix}ai_analysis WHERE id = ".$params["id"];
        $analysis = $wpdb->get_row($sql, ARRAY_A);

        $recommended_treatment = ylt_get_ai_product_mapping($analysis['manual_before_density'], $analysis['manual_before_color'], $analysis['manual_before_texture']);
        $btx_suggested_products = get_field('btx_treatment_products', 'option');
        $nano_suggested_products = get_field('nano_treatment_products', 'option');
        if($post['selected_treatment'] === 'alternate') {
            $primary_product = $recommended_treatment === 'nano' ? $nano_suggested_products['primary_alternate_product'] : $btx_suggested_products['primary_alternate_product'];
            $secondary = $recommended_treatment === 'nano' ? $nano_suggested_products['secondary_alternate_products'] : $btx_suggested_products['secondary_alternate_products'];
        }
        if($post['selected_treatment'] === 'recommended') {
            $primary_product = $recommended_treatment === 'nano' ? $nano_suggested_products['primary_recommended_product'] : $btx_suggested_products['primary_recommended_product'];
            $secondary = $recommended_treatment === 'nano' ? $nano_suggested_products['secondary_recommended_products'] : $btx_suggested_products['secondary_recommended_products'];
        }
        $update = [
            'selected_treatment' => $post['selected_treatment'],
            'primary_product_id' => $primary_product,
            'secondary_product_ids' => serialize($secondary),
        ];
        $wpdb->update($wpdb->prefix."ai_analysis", $update, ["id" => $params['id']]);
        wp_send_json(['success' => true]);
        wp_die();
    }

    public function update(WP_REST_Request $request)
    {
        global $wpdb;
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $analysis_id = $request->get_url_params()['id'];

        if (empty($_FILES['file'])) {
            return new WP_Error('no_file', 'No file provided', ['status' => 400]);
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $file = $_FILES['file'];

        $upload = wp_handle_upload($file, ['test_form' => false]);

        if (isset($upload['error'])) {
            return new WP_Error('upload_error', $upload['error'], ['status' => 500]);
        }

        $attachment = [
            'post_mime_type' => $upload['type'],
            'post_title'     => sanitize_file_name($upload['file']),
            'post_content'   => '',
            'post_status'    => 'inherit',
        ];

        $attach_id = wp_insert_attachment($attachment, $upload['file']);
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
        wp_update_attachment_metadata($attach_id, $attach_data);

        $ai_data = [
            "after_attachment_id" => $attach_id,
            "status" => 'complete',
        ];
        foreach ($_POST['predictions'] as $k => $v) {
            $ai_data['after_' . $this->label_db_order[$k]] = $v;
        }

        $ai_analysis_id = $wpdb->update($wpdb->prefix . 'ai_analysis', $ai_data, [
            'id' => $analysis_id,
            'salon_id' => $salon_id
        ]);
        $response = [
            "success" => true,
            "analysis_id" => $analysis_id
        ];
        wp_send_json($response);
        wp_die();
    }

    public function compare(WP_REST_Request $request)
    {
        global $wpdb;
        $user_id = get_current_user_id();
        $salon_id = get_user_meta($user_id, 'ylt_salon_id', true);
        $analysis_id = $request->get_url_params()['id'];

        $sql = "SELECT * FROM {$wpdb->prefix}ai_analysis_review WHERE analysis_id = {$analysis_id}";
        $feedback_data = $wpdb->get_row($sql, ARRAY_A);

        $sql = "SELECT * FROM {$wpdb->prefix}ai_analysis WHERE id = {$analysis_id}";
        $data = $wpdb->get_row($sql, ARRAY_A);
        $report = [];
        $recommended_treatment = ylt_get_ai_product_mapping($data['manual_before_density'], $data['manual_before_color'], $data['manual_before_texture']);
        $data['before_recommended_treatment'] = $recommended_treatment === 'btx' ? 0 : 1;
        foreach ($this->labels as $label) {
            $keys = ["color_fading", "recommended_treatment", "lasting_washes", "pre_post_treatment"];
            $before_label = in_array($label, $keys) ? 'before_'.$label : 'manual_before_'.$label;

            $mapping = ylt_get_ai_mapping($label, $data[$before_label]);
            $mapping = explode("|", $mapping);
            if ($label == 'damage' || $label == 'texture') {
                $is_improved = $data['after_' . $label] < $data[$before_label];
            } else {
                $is_improved = $data['after_' . $label] > $data[$before_label];
            }
            $report['before'][$label] = [
                "label" => $mapping[0],
                "value" => $mapping[1],
                "text" => $mapping[2],
                'is_improved' => $is_improved,
            ];

            $after_label = in_array($label, $keys) ? 'after_'.$label : 'manual_after_'.$label;
            $mapping = ylt_get_ai_mapping($label, $data[$after_label]);
            $mapping = explode("|", $mapping);
            $report['after'][$label] = [
                "label" => $mapping[0],
                "value" => $mapping[1],
                "text" => $mapping[2],
                'is_improved' => $is_improved,
            ];
        }
        $report['media']['before'] = wp_get_attachment_url($data['before_attachment_id']);
        $report['media']['after'] = wp_get_attachment_url($data['after_attachment_id']);
        $report['name'] = $data['name'];
        $report['selected_treatment'] = $data['selected_treatment'];
        $report['other_treatment'] = empty($data['other_treatment']) ? '' : $data['other_treatment'];
        $primary_product = empty($data['primary_product_id']) ? [] : wc_get_product($data['primary_product_id']);
        $secondary_products = empty($data['secondary_product_ids']) ? [] : unserialize($data['secondary_product_ids']);
        $report['primary_product'] = [];
        $report['secondary_products'] = [];
        if( !empty($primary_product) ) {
            $report['primary_product'] = [
                'id' => $primary_product->get_id(),
                'slug' => $primary_product->get_slug(),
                'image' => wp_get_attachment_url( $primary_product->get_image_id() ),
                'name' => $primary_product->get_name(),
                'description' => $primary_product->get_short_description(),
            ];
        }
        foreach($secondary_products as $p) {
            $product = wc_get_product($p);
            $report['secondary_products'][] = [
                'id' => $product->get_id(),
                'slug' => $product->get_slug(),
                'image' => wp_get_attachment_url( $product->get_image_id() ),
                'name' => $product->get_name(),
                'description' => $product->get_short_description(),
            ];
        }
        $report["feedback"] = empty($feedback_data) ? [] : $feedback_data;
        wp_send_json($report);
        wp_die();
    }

    public function get_business_recommended_treatment(WP_REST_Request $request)
    {
        $post = json_decode($request->get_body(), true);
        $treatment = ylt_get_ai_product_mapping($post['density'], $post['color'], $post['texture']);
        $mapping = ylt_get_ai_mapping('recommended_treatment', $treatment === 'btx' ? 0 : 1);
        $mapping = explode("|", $mapping);
        $response = [
            "label" => $mapping[0],
            "value" => $mapping[1],
            "text" => $mapping[2],
        ];
        wp_send_json($response);
        wp_die();
    }

    public function feedback(WP_REST_Request $request)
    {
        global $wpdb;
        $post = json_decode($request->get_body(), true);
        $user_id = get_current_user_id();
        $analysis_id = $request->get_url_params()['id'];
        $sql = "SELECT id FROM {$wpdb->prefix}ai_analysis_review WHERE analysis_id = ".$analysis_id;
        $id = $wpdb->get_var($sql);

        $data = [];
        if(!empty($post['rating'])) {
            $data['rating'] = $post['rating'];
        }
        if(!empty($post['description'])) {
            $data['description'] = $post['description'];
        }
        if(!empty($data)) {
            $data['user_id'] = $user_id;
            $data['analysis_id'] = $analysis_id;
            if(empty($id)){
                $wpdb->insert($wpdb->prefix . 'ai_analysis_review', $data);
            } else {
                $wpdb->update($wpdb->prefix . 'ai_analysis_review', $data, ['analysis_id' => $analysis_id]);
            }
        }
        wp_send_json(["success" => true]);
        wp_die();
    }
}
