<?php
global $wpdb;
$status = empty($_GET['r_status']) ? "" : $_GET['r_status'];
$f_salon = empty($_GET['r_salon']) ? "" : $_GET['r_salon'];
$f_user = empty($_GET['r_user']) ? "" : $_GET['r_user'];
$where = "WHERE ";
$and = "";

// Build WHERE conditions
if (!empty($status)) {
    $where .= " status = '" . esc_sql($status) . "'";
    $and = " AND ";
}
if (!empty($f_salon)) {
    $where .= $and . " salon_id = " . intval($f_salon);
    $and = " AND ";
}
if (!empty($f_user)) {
    $where .= "{$and} salon_member_id = " . intval($f_user);
    $and = " AND ";
}

$sql = "SELECT * FROM {$wpdb->prefix}ai_analysis";
if (!empty($and)) {
    $sql .= " {$where}";
}
$sql .= " ORDER BY id DESC LIMIT 0, 100";
$reports = $wpdb->get_results($sql, ARRAY_A);

// Get filtered salon members based on selected salon AND status
$salon_members_args = [
    'role__in' => [
        "salon_admin",
        "salon_purchase_manager",
        "salon_technician",
    ]
];

if (!empty($f_salon)) {
    $salon_members_args['meta_query'] = [
        [
            'key' => 'ylt_salon_id',
            'value' => $f_salon,
            'compare' => '='
        ]
    ];
}

// If status is selected, only show users who have reports with that status
if (!empty($status)) {
    $user_ids_with_status_sql = "SELECT DISTINCT salon_member_id FROM {$wpdb->prefix}ai_analysis WHERE status = '" . esc_sql($status) . "'";
    if (!empty($f_salon)) {
        $user_ids_with_status_sql .= " AND salon_id = " . intval($f_salon);
    }
    $user_ids_with_status = $wpdb->get_col($user_ids_with_status_sql);

    if (!empty($user_ids_with_status)) {
        if (isset($salon_members_args['meta_query'])) {
            $salon_members_args['include'] = $user_ids_with_status;
        } else {
            $salon_members_args['include'] = $user_ids_with_status;
        }
    } else {
        $salon_members_args['include'] = [0]; // No users found with this status
    }
}

$salon_members = get_users($salon_members_args);

// Get filtered salons based on selected user AND status
$salons_args = [
    'post_type' => 'salon',
    'posts_per_page' => -1,
    'meta_query' => [[
        'key' => 'status',
        'value' => 'active'
    ]]
];

if (!empty($f_user)) {
    $user_salon_id = get_user_meta($f_user, 'ylt_salon_id', true);
    if ($user_salon_id) {
        $salons_args['include'] = [$user_salon_id];
    }
}

// If status is selected, only show salons that have reports with that status
if (!empty($status)) {
    $salon_ids_with_status_sql = "SELECT DISTINCT salon_id FROM {$wpdb->prefix}ai_analysis WHERE status = '" . esc_sql($status) . "'";
    if (!empty($f_user)) {
        $salon_ids_with_status_sql .= " AND salon_member_id = " . intval($f_user);
    }
    $salon_ids_with_status = $wpdb->get_col($salon_ids_with_status_sql);

    if (!empty($salon_ids_with_status)) {
        if (isset($salons_args['include'])) {
            $salons_args['include'] = array_intersect($salons_args['include'], $salon_ids_with_status);
        } else {
            $salons_args['include'] = $salon_ids_with_status;
        }
    } else {
        $salons_args['include'] = [0]; // No salons found with this status
    }
}

$salons = get_posts($salons_args);

// Get available statuses based on current filters
$status_sql = "SELECT DISTINCT status FROM {$wpdb->prefix}ai_analysis";
$status_where_conditions = [];
if (!empty($f_salon)) {
    $status_where_conditions[] = "salon_id = " . intval($f_salon);
}
if (!empty($f_user)) {
    $status_where_conditions[] = "salon_member_id = " . intval($f_user);
}
if (!empty($status_where_conditions)) {
    $status_sql .= " WHERE " . implode(" AND ", $status_where_conditions);
}
$available_statuses = $wpdb->get_col($status_sql);
?>
<div class="ylt-container">
    <div class="ylt-wrapper">
        <div class="ylt-main">
            <div class="ylt-content">
                <h3>AI Analysis Reports </h3>
                <form method="get" id="filter-form">
                    <input type="hidden" name="page" value="ai-analysis-reports" />
                    <div class="report-filters">
                        <div class="filter-input">
                            <label>Salon:</label>
                            <select name="r_salon" id="salon-filter">
                                <option value="">Select Salon</option>
                                <?php foreach ($salons as $salon): ?>
                                    <option value="<?php echo $salon->ID; ?>" <?php selected($salon->ID, $f_salon); ?>><?php echo $salon->post_title; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-input">
                            <label>Submitted By:</label>
                            <select name="r_user" id="user-filter">
                                <option value="">Select User</option>
                                <?php foreach ($salon_members as $u): ?>
                                    <option value="<?php echo $u->ID; ?>" <?php selected($u->ID, $f_user); ?>><?php echo get_user_meta($u->ID, 'ylt_full_name', true); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-input">
                            <label>Status:</label>
                            <select name="r_status" id="status-filter">
                                <option value="">All</option>
                                <?php if (empty($available_statuses) || in_array('complete', $available_statuses)): ?>
                                    <option value="complete" <?php selected('complete', $status); ?>>Complete</option>
                                <?php endif; ?>
                                <?php if (empty($available_statuses) || in_array('incomplete', $available_statuses)): ?>
                                    <option value="incomplete" <?php selected('incomplete', $status); ?>>Incomplete</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="filter-input">
                            <button class="button button-primary" type="submit">Filter</button>
                            <button class="button" type="button" id="clear-filters">Clear</button>
                        </div>
                    </div>
                </form>
                <div class="ylt-table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Started On </th>
                                <th>Client Name</th>
                                <th>Email / Phone #</th>
                                <th>Date of Birth</th>
                                <th>Gender</th>
                                <th>Hair Treatment</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $report): ?>
                                <?php
                                $recommended_treatment = ylt_get_ai_product_mapping($report['manual_before_density'], $report['manual_before_color'], $report['manual_before_texture']);
                                $recommended_treatment = $recommended_treatment == 'btx' ? 'BTX' : 'Nano Plastia';
                                $value  = ylt_get_ai_mapping('recommended_treatment', $report['before_recommended_treatment']);
                                $treatment = empty($report['selected_treatment']) || $report['selected_treatment'] == 'other' ? 'other' : $recommended_treatment;
                                $hair_treatment = empty($treatment) ? (!empty($value) ? explode('|', $value)[1] : '') : ucfirst($treatment);
                                ?>
                                <?php $technician_name = get_user_meta($report['salon_member_id'], 'ylt_full_name', true); ?>
                                <tr>
                                    <td><?php echo date('F j, Y', strtotime($report['created_at'])); ?></td>
                                    <td><?php echo ucwords($report['name']); ?></td>
                                    <td><?php echo $report['email'] . "<br>" . $report['mobile']; ?></td>
                                    <td><?php echo date('F j, Y', strtotime($report['dob'])); ?></td>
                                    <td><?php echo ucwords($report['gender']); ?></td>
                                    <td><?php echo ucwords($hair_treatment); ?></td>
                                    <td class="text-center">
                                        <span class="badge badge-<?php echo $report['status']; ?>"><?php echo ucwords($report['status']); ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    jQuery(document).ready(function($) {
        // Update dropdowns dynamically on filter change
        $('#salon-filter, #user-filter, #status-filter').on('change', function() {
            var salon_id = $('#salon-filter').val();
            var user_id = $('#user-filter').val();
            var status = $('#status-filter').val();

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'ylt_filter_ai_reports',
                    salon_id: salon_id,
                    user_id: user_id,
                    status: status
                },
                success: function(response) {
                    // Update Salon dropdown
                    var $salon = $('#salon-filter');
                    var currentSalon = $salon.val();
                    $salon.empty().append('<option value="">Select Salon</option>');
                    $.each(response.salons, function(i, salon) {
                        $salon.append('<option value="' + salon.id + '"' + (salon.id == currentSalon ? ' selected' : '') + '>' + salon.name + '</option>');
                    });

                    // Update User dropdown
                    var $user = $('#user-filter');
                    var currentUser = $user.val();
                    $user.empty().append('<option value="">Select User</option>');
                    $.each(response.users, function(i, user) {
                        $user.append('<option value="' + user.id + '"' + (user.id == currentUser ? ' selected' : '') + '>' + user.name + '</option>');
                    });

                    // Update Status dropdown
                    var $status = $('#status-filter');
                    var currentStatus = $status.val();
                    $status.empty().append('<option value="">All</option>');
                    $.each(response.statuses, function(i, stat) {
                        var label = stat.charAt(0).toUpperCase() + stat.slice(1);
                        $status.append('<option value="' + stat + '"' + (stat == currentStatus ? ' selected' : '') + '>' + label + '</option>');
                    });
                }
            });
        });

        // Only submit form when clicking Filter
        $('#filter-form').on('submit', function() {
            // let the form submit as normal
        });

        $('#clear-filters').on('click', function() {
            window.location.href = window.location.pathname + '?page=ai-analysis-reports';
        });
    });
</script>
