<?php
    global $wpdb;
    $user = wp_get_current_user();

    $all_states = get_states();
    $grade = empty($_GET['grade']) ? "" : $_GET['grade'];
    $status = empty($_GET['status']) ? "" : $_GET['status'];
    $q_state = empty($_GET['state']) ? "" : $_GET['state'];
    $start_date = empty($_GET["start_date"]) ? "" : $_GET["start_date"];
    $end_date = empty($_GET["end_date"]) ? "" : $_GET["end_date"];
    $s = empty($_GET["salon_id"]) ? 0 : $_GET["salon_id"];

    $args = [
        "post_type" => "salon",
        "posts_per_page" => -1,
    ];
    $all_salons = get_posts($args);
    if(!empty($s)) {
        $args["p"] = $s;
    }
    if(!empty($grade)) {
        $args['meta_query']['relation'] = 'AND';
        $args['meta_query'][] = [
            'key'     => 'grade',
            'value'   => $grade,
            'compare' => '='
        ];
    }
    if(!empty($q_state)) {
        $args['meta_query']['relation'] = 'AND';
        $args['meta_query'][] = [
            'key'     => 'billing_state',
            'value'   => $q_state,
            'compare' => '='
        ];
    }
    if(!empty($status)) {
        $args['meta_query']['relation'] = 'AND';
        $args['meta_query'][] = [
            'key'     => 'status',
            'value'   => $status,
            'compare' => '='
        ];
    }
    $salons = get_posts($args);
    $all_ids = [];

    $credit_used = 0;
    $credit_limit = 0;
    $total_revenue = 0;
    $captured_revenue = 0;
    $pending_revenue = 0;
    $total_orders = 0;
    $completed_orders = 0;
    $pending_orders = 0;

    foreach($salons as $salon) {
        $all_ids[] = $salon->ID;
        $salon_credit_used = get_post_meta($salon->ID, 'credit_used', true);
        $salon_credit_used = empty($salon_credit_used) ? 0 : $salon_credit_used;
        $credit_used = $credit_used + $salon_credit_used;

        $salon_credit_limit = get_field('credit', $salon->ID);
        $salon_credit_limit = empty($salon_credit_limit) ? 0 : $salon_credit_limit;
        $credit_limit = $credit_limit + $salon_credit_limit;
    }

    $data = [];
    if(!empty($salons)) {
        $stats_sql = "SELECT SUM(o.total_amount) as total_amount, COUNT(o.id) AS total_orders, om.meta_key, om.meta_value, o.status
            FROM wp_wc_orders_meta AS om
                INNER JOIN wp_wc_orders AS o
            ON o.id = om.order_id AND om.meta_key = 'salon_id' AND o.status != 'wc-failed'
            WHERE om.meta_value IN (".implode(',', $all_ids).")";
        if(!empty($_GET['start_date'])) {
            $stats_sql .= " AND o.date_created_gmt >= '". date("Y-m-d", strtotime($_GET['start_date'])) . "'";
        }
        if(!empty($_GET['end_date'])) {
            $stats_sql .= " AND o.date_created_gmt <= '". date("Y-m-d", strtotime($_GET['end_date'])) . "'";
        }
        $stats_sql .= " GROUP BY o.status";

        $data = $wpdb->get_results($stats_sql, ARRAY_A);
    }
    $total_revenue = $pending_revenue = $captured_revenue = 0;
    $total_orders = $pending_orders = $completed_orders = 0;
    foreach($data as $d) {
        $total_revenue = $total_revenue + $d['total_amount'];
        $total_orders = $total_orders + $d['total_orders'];
        if($d['status'] === 'wc-completed') {
            $captured_revenue = $captured_revenue + $d['total_amount'];
            $completed_orders = $completed_orders + $d['total_orders'];
        } else {
            $pending_revenue = $pending_revenue + $d['total_amount'];
            $pending_orders = $pending_orders + $d['total_orders'];
        }
    }

    $html = "<select name='status' style='width: 150px;'>";
    $html .= "<option value=''>Select Status</option>";
    $html .= "<option value='potential' ".selected($status, 'potential', false).">1. Potential - Identified lead, but not yet contacted</option>";
    $html .= "<option value='assigned' ".selected($status, 'assigned', false).">2. Assigned - Assigned to a sales person for his visit</option>";
    $html .= "<option value='in-conversation' ".selected($status, 'in-conversation', false).">3. In-conversation - Conversations are on-going for potential partnership</option>";
    $html .= "<option value='in-demo' ".selected($status, 'in-demo', false).">4. In-demo - Demo team is assigned to the salon</option>";
    $html .= "<option value='demo-completed' ".selected($status, 'demo-completed', false).">5. Demo-complete - Demo team has completed demo</option>";
    $html .= "<option value='active' ".selected($status, 'active', false).">6. Active - Salons that are actively doing business</option>";
    $html .= "<option value='declined' ".selected($status, 'declined', false).">7. Declined - Salon declined the partnership</option>";
    $html .= "<option value='inactive' ".selected($status, 'inactive', false).">8. Inactive - Salons that have discontinued business with YLT</option>";
    $html .= "<option value='blacklisted' ".selected($status, 'blacklisted', false).">9. Blacklisted - Salons that YLT has chosen not to do business with</option>";
    $html .= "</select>";

    $grade_html = "<select name='grade'>";
    $grade_html .= "<option value=''>Select Grade</option>";
    $grade_html .= "<option value='A+' ".selected($grade, 'A+', false).">A+</option>";
    $grade_html .= "<option value='A' ".selected($grade, 'A', false).">A</option>";
    $grade_html .= "<option value='B+' ".selected($grade, 'B+', false).">B+</option>";
    $grade_html .= "<option value='B' ".selected($grade, 'B', false).">B</option>";
    $grade_html .= "<option value='C+' ".selected($grade, 'C+', false).">C+</option>";
    $grade_html .= "<option value='C' ".selected($grade, 'C', false).">C</option>";
    $grade_html .= "<option value='D+' ".selected($grade, 'D+', false).">D+</option>";
    $grade_html .= "<option value='D' ".selected($grade, 'D', false).">D</option>";
    $grade_html .= "</select>";

    $q_salon = empty($_GET['salon_id']) ? "" : $_GET['salon_id'];
    $salon_html = "<select name='salon_id'>";
    $salon_html .= "<option value=''>Select Salon</option>";
    foreach($all_salons as $val) {
        $salon_html .= "<option value='".$val->ID."' ".selected($q_salon, $val->ID, false)." >".$val->post_title."</option>";
    }
    $salon_html .= "</select>";

    $args = [
        "role" => "ylt_sales_team",
        "number" => -1
    ];
    $query = new WP_User_Query($args);
    $sales_team = $query->get_results();

    $args = [
        "role" => "ylt_demo_team",
        "number" => -1
    ];
    $query = new WP_User_Query($args);
    $demo_team = $query->get_results();
?>

<div class="ylt-salon-dash-container">
    <form method="get">
        <div class="ylt-revenue-stats-filter">
            <span>Filter By: </span>
            <span>Salon Name: <?php echo $salon_html; ?></span>
            <?php if(!in_array($user->roles[0], ['ylt_demo_team', 'ylt_sales_team'])) : ?>
                <span>Salon Grade: <?php echo $grade_html; ?></span>
            <?php endif; ?>
            <span>Salon Status: <?php echo $html; ?></span>
            <span>Salon State: <select name="state">
                <option value="">Select State</option>
                <?php foreach($all_states as $k => $state): ?>
                    <option value="<?php echo $k; ?>" <?php selected($q_state, $k) ; ?>><?php echo $state; ?></option>
                <?php endforeach;?>
            </select></span>
            <span><button type="submit" class="button button-primary">Filter</button></span>
        </div>
        <div class="ylt-revenue-stats-filter">
            <span>Filter By: </span>
            <span>Start Date: <input type="date" id="revenue_start_date" name="start_date" value="<?php echo $start_date; ?>" /></span>
            <span>End Date: <input type="date" id="revenue_end_date" name="end_date" value="<?php echo $end_date; ?>" /></span>
            <span><button type="submit" class="button button-primary">Filter</button></span>
        </div>
        <input type="hidden" name="page" value="salon-dashboard" />
    </form>
    <div class="ylt-salon-dash-wrapper">
        <div class="ylt-salon-dash-main">
            <div class="stat-card" style="background-color: #4166af;">
                <label><strong>Credit Limit</strong></label>
                <span>₹<?php echo number_format($credit_limit, 2, '.', ','); ?></span>
            </div>
            <div class="stat-card" style="background-color: #3c9346;">
                <label><strong>Available Credit</strong></label>
                <span>₹<?php echo number_format(($credit_limit - $credit_used), 2, '.', ','); ?></span>
            </div>
            <div class="stat-card" style="background-color: #f75454;">
                <label><strong>Credit Used</strong></label>
                <span>₹<?php echo number_format($credit_used, 2, '.', ','); ?></span>
            </div>
        </div>
        <div class="ylt-salon-dash-main">
            <div class="stat-card" style="background-color: #4166af;">
                <label><strong>Total Revenue</strong></label>
                <span id="total_revenue_span">₹<?php echo number_format($total_revenue, 2, '.', ','); ?></span>
            </div>
            <div class="stat-card" style="background-color: #3c9346;">
                <label><strong>Captured Revenue</strong></label>
                <span id="captured_revenue_span">₹<?php echo number_format($captured_revenue, 2, '.', ','); ?></span>
            </div>
            <div class="stat-card" style="background-color: #f75454;">
                <label><strong>Pending Revenue</strong></label>
                <span id="pending_revenue_span">₹<?php echo number_format($pending_revenue, 2, '.', ','); ?></span>
            </div>
        </div>
        <div class="ylt-salon-dash-main">
            <div class="stat-card" style="background-color: #4166af;">
                <label><strong>Total Orders</strong></label>
                <span id="total_orders_span"><?php echo number_format($total_orders, 0, '.', ','); ?></span>
            </div>
            <div class="stat-card" style="background-color: #3c9346;">
                <label><strong>Completed Orders</strong></label>
                <span id="completed_orders_span"><?php echo number_format($completed_orders, 0, '.', ','); ?></span>
            </div>
            <div class="stat-card" style="background-color: #f75454;">
                <label><strong>Pending Orders</strong></label>
                <span id="pending_orders_span"><?php echo number_format($pending_orders, 0, '.', ','); ?></span>
            </div>
        </div>
    </div>
    <div class="ylt-table-wrapper mt-10">
        <table class="mt-10">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Salon</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($salons as $salon): ?>
                    <tr>
                        <td class="text-center"><?php echo $salon->ID; ?></td>
                        <td><?php echo $salon->post_title; ?></td>
                        <td class="text-center">
                            <?php if(!in_array($user->roles[0], ['ylt_demo_team', 'ylt_sales_team'])) : ?>
                                <a href="<?php echo get_edit_post_link($salon->ID); ?>">View</a>
                            <?php else: ?>
                                <a class="ylt_salon_action" href="javascript:void(0);" data-salon_id="<?php echo $salon->ID; ?>" data-salon_title="<?php echo $salon->post_title; ?>">Edit</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div id="ylt-salon-edit-popup" class="ylt-salon-add-member-popup">
    <div class="ylt-popup-content">
        <span class="close-popup" id="close-edit-popup">&times;</span>
        <h2><span id="salon-title"></span> - Edit</h2>
        <div class="popup-form-wrapper">
            <div class="form-field">
                <label>Salon Status</label>
                <select name="salon_status" id="salon_status">
                    <option value="">Select Status</option>
                    <option value="Potential">1. Potential - Identified lead, but not yet contacted</option>
                    <option value="Assigned">2. Assigned - Assigned to a sales person for his visit</option>
                    <option value="In-conversation">3. In-conversation - Conversations are on-going for potential partnership</option>
                    <option value="In-demo">4. In-demo - Demo team is assigned to the salon</option>
                    <option value="Demo-completed">5. Demo-complete - Demo team has completed demo</option>
                    <option value="active">6. Active - Salons that are actively doing business</option>
                    <option value="Declined">7. Declined - Salon declined the partnership</option>
                    <option value="Inactive">8. Inactive - Salons that have discontinued business with YLT</option>
                    <option value="Blacklisted">9. Blacklisted - Salons that YLT has chosen not to do business with</option>
                </select>
                <span class="has-errros full_name"></span>
            </div>
            <div class="form-field">
                <label>Assign Sale Person</label>
                <select name="sales_team" id="sales_team">
                    <option value="">Select Sales Person</option>
                    <?php foreach($sales_team as $u): ?>
                        <option value="<?php echo $u->ID; ?>"><?php echo $u->display_name; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label>Assign Demo Person</label>
                <select name="demo_team" id="demo_team">
                    <option value="">Select Demo Person</option>
                    <?php foreach($demo_team as $u): ?>
                        <option value="<?php echo $u->ID; ?>"><?php echo $u->display_name; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label>Notes: </label>
                <textarea name="salon_note" id="salon_note" rows="10"></textarea>
            </div>
            <div class="form-field">
                <button id="ylt_salon_upd_action" type="button" class="button button-primary">Update</button>
            </div>
            <input type="hidden" id="edit_salon_id" value="" />
        </div>
    </div>
</div>

