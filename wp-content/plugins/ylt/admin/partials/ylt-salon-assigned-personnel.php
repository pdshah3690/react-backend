<?php
global $wpdb;
$current_sales_person = get_post_meta($salon->ID, 'ylt_current_sales_person', true);
$current_sales_person = empty($current_sales_person) ? 0 : $current_sales_person;

$current_demo_person = get_post_meta($salon->ID, 'ylt_current_demo_person', true);
$current_demo_person = empty($current_demo_person) ? 0 : $current_demo_person;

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
<div class="ylt-salon-history-container">
    <div class="ylt-salon-history-main">
        <div class="ylt-salon-history-wrapper">
            <div class="salon-assign-team">
                <div class="salon-assign-team-action">
                    <label>Assign Sale Person</label>
                    <div class="action-field-group">
                        <select id="sales-person-select">
                            <option value="0">Select Sales Person</option>
                            <?php foreach($sales_team as $u): ?>
                                <option value="<?php echo $u->ID; ?>" <?php selected($current_sales_person, $u->ID); ?>><?php echo $u->display_name; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button id="assign_sales_person" class="button button-primary" type="button">Assign Sales Person</button>
                    </div>
                </div>
                <div class="salon-assign-team-action">
                    <label>Assign Demo Person</label>
                    <div class="action-field-group">
                        <select id="demo-person-select">
                            <option value="0">Select Demo Person</option>
                            <?php foreach($demo_team as $u): ?>
                                <option value="<?php echo $u->ID; ?>" <?php selected($current_demo_person, $u->ID); ?>><?php echo $u->display_name; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button id="assign_demo_person" class="button button-primary" type="button">Assign Demo Person</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>