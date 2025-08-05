<?php
global $wpdb;

$sql = "SELECT SUM(o.total_amount) as revenue, COUNT(o.id) as total_orders, om.meta_key, om.meta_value, o.status
FROM {$wpdb->prefix}wc_orders_meta as om
INNER JOIN {$wpdb->prefix}wc_orders as o
ON o.id = om.order_id AND om.meta_key = 'salon_id' AND o.status != 'wc-failed'
WHERE om.meta_value = {$salon->ID} GROUP BY o.status";

$data = $wpdb->get_results($sql, ARRAY_A);
$total_revenue = $pending_revenue = $captured_revenue = 0;
$total_orders = $pending_orders = $completed_orders = 0;
foreach($data as $d) {
    $total_revenue = $total_revenue + $d['revenue'];
    $total_orders = $total_orders + $d['total_orders'];
    if($d['status'] === 'wc-completed') {
        $captured_revenue = $captured_revenue + $d['revenue'];
        $completed_orders = $completed_orders + $d['total_orders'];
    } else {
        $pending_revenue = $pending_revenue + $d['revenue'];
        $pending_orders = $pending_orders + $d['total_orders'];
    }
}

?>
<div class="ylt-salon-stats-container">
    <div class="ylt-salon-stats-wrapper">
        <div class="ylt-revenue-stats-filter">
            <span>Filter By: </span>
            <span>Start Date: <input type="date" id="revenue_start_date" /></span>
            <span>End Date: <input type="date" id="revenue_end_date" /></span>
            <span><button type="button" class="button button-primary" id="filter-revenue">Filter</button></span>
        </div>
        <div class="ylt-salon-stats-main">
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
        <div class="ylt-salon-stats-main">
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
</div>