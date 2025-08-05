<?php
    global $wpdb;
    $sql = "SELECT * FROM {$wpdb->prefix}salon_history WHERE salon_id = ". $salon->ID . " ORDER BY id DESC";
    $history = $wpdb->get_results($sql, ARRAY_A);
?>
<div class="ylt-salon-history-container">
    <div class="ylt-salon-history-main">
        <div class="ylt-salon-history-wrapper">
            <table class="loyalty-salon-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Logs</th>
                        <th>Type</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($history as $h): ?>
                        <?php $user = get_user_by( 'id', $h['user_id'] ); ?>
                        <tr>
                            <td><?php echo $user->user_login; ?></td>
                            <td><?php echo $h["description"]; ?></td>
                            <td><?php echo $h["type"]; ?></td>
                            <td><?php echo date("d-m-Y, H:i a", strtotime($h["created_at"])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>