<?php
    global $wpdb, $wp_roles;
    $user = empty($_GET['user']) ? "" : $_GET['user'];
    if(empty($_GET['user'])) {
        $args = [
            "role__in" => ["ylt_demo_team", "ylt_sales_team"],
            "number" => -1
        ];
        if(!empty($_GET['role'])) {
            $args["role__in"] = [$_GET['role']];
        }
        $query = new WP_User_Query($args);
        $sales_team = $query->get_results();
    } else {
        $user = $_GET['user'];
        $user_data = get_userdata($user);
        $meta_key = "";
        if(in_array("ylt_demo_team", $user_data->roles)) {
            $meta_key = "ylt_current_demo_person";
        }
        if(in_array("ylt_sales_team", $user_data->roles)) {
            $meta_key = "ylt_current_sales_person";
        }
        $salon_ids = get_posts([
            "post_type" => "salon",
            "posts_per_page" => -1,
            "meta_key" => $meta_key,
            "meta_value" => $user,
            "fields" => "ids",
        ]);

        $limit = count($salon_ids);
        $salon_ids = implode(",", $salon_ids);
        $history = [];
        if($limit) {
            $sql = "SELECT sh.*
                FROM {$wpdb->prefix}salon_history sh
                    INNER JOIN (
                        SELECT salon_id, MAX(id) AS max_id
                            FROM wp_salon_history
                            WHERE assigned_to_id = {$user}
                            AND salon_id IN (".$salon_ids.")
                            GROUP BY salon_id
                    ) latest ON sh.salon_id = latest.salon_id AND sh.id = latest.max_id ORDER BY sh.id DESC";
            $history = $wpdb->get_results($sql, ARRAY_A);
        }
    }
    $q_role = empty($_GET['role']) ? "" : $_GET['role'];
    $all_states = get_states();
    $role_html = "<select name='role'>";
    $role_html .= "<option value=''>Select Role</option>";
    $role_html .= "<option value='ylt_demo_team' ".selected($q_role, 'ylt_demo_team', false)." >YLT Demo Team</option>";
    $role_html .= "<option value='ylt_sales_team' ".selected($q_role, 'ylt_sales_team', false)." >YLT Sales Team</option>";
    $role_html .= "</select>";
?>
<div class="ylt-salon-dash-container">
    <form method="get">
        <div class="ylt-revenue-stats-filter">
            <span>Filter By: </span>
            <span>User Role: <?php echo $role_html; ?></span>
            <span><button type="submit" class="button button-primary">Filter</button></span>
        </div>
        <input type="hidden" name="page" value="salon-tracker" />
    </form>
    <div class="ylt-table-wrapper mt-10">
        <?php if(empty($_GET['user'])): ?>
        <table class="mt-10">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Team Member Name</th>
                    <th>Team Member Role</th>
                    <th>Number of Salons Assigned</th>
                    <th>Last Assigned Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($sales_team as $u): ?>
                    <?php $data = get_sales_person_stats($u); ?>
                    <tr>
                        <td><?php echo $u->ID; ?></td>
                        <td><?php echo $u->display_name; ?></td>
                        <td><?php echo $wp_roles->roles[$u->roles[0]]['name']; ?></td>
                        <td><?php echo $data['count']; ?></td>
                        <td><?php echo $data['date']; ?></td>
                        <td>
                            <a href="?page=salon-tracker&user=<?php echo $u->ID; ?>">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <a href="?page=salon-tracker"><< Back</a>
            <table class="mt-10">
                <thead>
                    <tr>
                        <th>Team Member Name</th>
                        <th>Team Member Role</th>
                        <th>Salon Name</th>
                        <th>Salon Address</th>
                        <th>Assigned Date</th>
                        <th>Assigned By (Name)</th>
                        <th>Assigned By (Role)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($history as $h): ?>
                        <?php
                            $state = get_field('billing_state', $h["salon_id"]);
                            $location = get_field('billing_city', $h['salon_id']) . ', ' . $all_states[$state] . ', ' . get_field('billing_postcode', $h['salon_id']);
                            $user = get_userdata($h['user_id']);
                            $team_member = get_userdata($h['assigned_to_id']);
                        ?>
                        <tr>
                            <td><?php echo get_the_author_meta( 'display_name', $h['assigned_to_id'] ); ?></td>
                            <td><?php echo $wp_roles->roles[$team_member->roles[0]]['name']; ?></td>
                            <td><?php echo get_the_title($h['salon_id']); ?></td>
                            <td><?php echo $location; ?></td>
                            <td><?php echo $h['created_at']; ?></td>
                            <td><?php echo get_the_author_meta( 'display_name', $h['user_id'] ); ?></td>
                            <td><?php echo $user->roles[0]; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
