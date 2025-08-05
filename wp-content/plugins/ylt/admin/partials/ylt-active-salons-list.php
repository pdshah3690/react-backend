<?php
global $wpdb;
/**
 * Provide a admin area view for the plugin
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @link       https://google.com
 * @since      1.0.0
 *
 * @package    Ylt
 * @subpackage Ylt/admin/partials
 */
$salons = get_posts([
    "post_type" => "salon",
    "meta_key" => "status",
    "meta_value" => "active",
    "numberposts" => -1,
    "fields" => "ids"
]);
$assigned_salon_ids = get_post_meta($loyalty_program->ID, 'assigned_salon_ids', true);
$assigned_salon_ids = empty($assigned_salon_ids) ? [] : $assigned_salon_ids;
$sql = "SELECT SUM(o.total_amount) as revenue, om.meta_key, om.meta_value, p.post_title as salon_name
    FROM {$wpdb->prefix}wc_orders_meta as om
    INNER JOIN {$wpdb->prefix}wc_orders as o
    ON o.id = om.order_id AND om.meta_key = 'salon_id'
    INNER JOIN {$wpdb->prefix}posts as p
    ON p.ID = om.meta_value
    WHERE om.meta_value IN (". implode(",", $salons). ") AND o.status = 'wc-completed'
    GROUP BY om.meta_value";

$revenue_data = $wpdb->get_results($sql, ARRAY_A);
?>
<div class="ylt-loyalty-program-container">
    <div class="ylt-loyalty-program-main">
        <div class="ylt-loyalty-program-wrapper">
            <div class="loyalty-actions">
                <button id="assign_loyalty_program" type="button" class="button button-primary">Update</button>
            </div>
            <table class="loyalty-salon-table">
                <thead>
                    <tr>
                        <th class="w-20"><input type="checkbox" id="select_all"></th>
                        <th class="w-100 text-center">Salon ID</th>
                        <th>Salon Name</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($revenue_data as $r): ?>
                    <tr>
                        <td class="w-20">
                            <input type="checkbox" class="salon_loyalty" value="<?php echo $r["meta_value"]; ?>" <?php checked(in_array( $r["meta_value"], $assigned_salon_ids ), 1); ?>>
                        </td>
                        <td class="w-100 text-center"><a href="<?php echo get_edit_post_link($r["meta_value"]); ?>"><?php echo $r["meta_value"]; ?></a></td>
                        <td><?php echo $r["salon_name"]; ?></td>
                        <td>₹<?php echo number_format($r["revenue"], 2, '.', ','); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>