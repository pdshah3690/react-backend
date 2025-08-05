<?php
$credit_used = get_salon_pending_order_total($salon->ID);
$credit_used = empty($credit_used) ? 0 : $credit_used;
update_post_meta($salon->ID, 'credit_used', $credit_used);

$credit_limit = get_field('credit', $salon->ID);
$credit_limit = empty($credit_limit) ? 0 : $credit_limit;

?>
<div class="ylt-salon-stats-container">
    <div class="ylt-salon-stats-wrapper">
        <div class="ylt-salon-stats-main">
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
    </div>
</div>