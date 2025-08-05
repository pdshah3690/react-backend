<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Ylt_Notifications {

    public function ylt_get_notifications(WP_REST_Request $request) {
        $user_id = get_current_user_id();
        $page = $request->get_param('page') ?: 1;
        $per_page = $request->get_param('per_page') ?: 10;

        global $wpdb;

        // Get notifications for the user based on roles, direct assignments, and salon associations
        $notifications = array();
        $args = array(
            'post_type' => 'ylt_notification',
            'posts_per_page' => $per_page,
            'paged' => $page,
            'orderby' => 'date',
            'order' => 'DESC',
            'meta_query' => array(
                array(
                    'key' => '_ylt_recipient_users',
                    'value' => $user_id,
                    'compare' => 'LIKE',
                ),
            ),
        );

        $query = new WP_Query($args);

        foreach ($query->posts as $post) {
            $read_status = $wpdb->get_var($wpdb->prepare(
                "SELECT read_at FROM {$wpdb->prefix}notification_reads
                WHERE notification_id = %d AND user_id = %d",
                $post->ID,
                $user_id
            ));

            $notifications[] = array(
                'id' => $post->ID,
                'title' => $post->post_title,
                'content' => $post->post_content,
                'date' => formatDate($post->post_date),
                'read' => !empty($read_status),
                'read_at' => $read_status,
            );
        }

        return array(
            'notifications' => $notifications,
            'total' => $query->found_posts,
            'pages' => ceil($query->found_posts / $per_page),
        );
    }

    public function ylt_mark_notification_read(WP_REST_Request $request) {
        $notification_id = $request->get_param('notification_id');
        $user_id = get_current_user_id();

        if (!$notification_id) {
            return new WP_Error('missing_id', 'Notification ID is required', array('status' => 400));
        }

        global $wpdb;

        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}notification_reads
            WHERE notification_id = %d AND user_id = %d",
            $notification_id,
            $user_id
        ));

        if (!$existing) {
            $wpdb->insert(
                $wpdb->prefix . 'notification_reads',
                array(
                    'notification_id' => $notification_id,
                    'user_id' => $user_id,
                    'read_at' => current_time('mysql'),
                ),
                array('%d', '%d', '%s')
            );
        }

        return array('success' => true);
    }

    public function ylt_notification_read_all(WP_REST_Request $request) {
        $user_id = get_current_user_id();
        global $wpdb;

        // Get notifications for the user based on roles, direct assignments, and salon associations
        $notifications = array();
        $args = array(
            'post_type' => 'ylt_notification',
            'posts_per_page' => -1,
            'orderby' => 'date',
            'order' => 'DESC',
            'meta_query' => array(
                array(
                    'key' => '_ylt_recipient_users',
                    'value' => $user_id,
                    'compare' => 'LIKE',
                ),
            ),
        );

        $query = new WP_Query($args);

        foreach ($query->posts as $post) {
            $read_status = $wpdb->get_var($wpdb->prepare(
                "SELECT read_at FROM {$wpdb->prefix}notification_reads
                WHERE notification_id = %d AND user_id = %d",
                $post->ID,
                $user_id
            ));

            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}notification_reads
                WHERE notification_id = %d AND user_id = %d",
                $post->ID,
                $user_id
            ));

            if (!$existing) {
                $wpdb->insert(
                    $wpdb->prefix . 'notification_reads',
                    array(
                        'notification_id' => $post->ID,
                        'user_id' => $user_id,
                        'read_at' => current_time('mysql'),
                    ),
                    array('%d', '%d', '%s')
                );
            }
        }
        wp_send_json(['success' => true]);
        wp_die();
    }

    public function ylt_get_unread_count(WP_REST_Request $request) {
        global $wpdb;
        $user_id = get_current_user_id();

        $args = array(
            'post_type' => 'ylt_notification',
            'posts_per_page' => -1,
            'orderby' => 'date',
            'order' => 'DESC',
            'meta_query' => array(
                array(
                    'key' => '_ylt_recipient_users',
                    'value' => $user_id,
                    'compare' => 'LIKE',
                ),
            ),
            'fields' => 'ids'
        );

        $query = new WP_Query($args);
        $ids = $query->posts;

        $count = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT p.ID)
            FROM {$wpdb->posts} p
            LEFT JOIN {$wpdb->prefix}notification_reads nr
                ON p.ID = nr.notification_id AND nr.user_id = %d
            WHERE p.post_type = 'ylt_notification'
            AND p.post_status = 'publish'
            AND nr.read_at IS NULL
            AND p.ID IN (".implode(', ', $ids).")
            ",
            $user_id
        ));

        $sql = "SELECT prod_id FROM {$wpdb->prefix}yith_wcwl WHERE user_id = ".$user_id;
        $wishlist_data = $wpdb->get_results($sql, ARRAY_A);
        $wishlist_product_ids = empty($wishlist_data) ? [] : array_column($wishlist_data, 'prod_id');
        $wishlist_product_ids = array_map('intval', $wishlist_product_ids);

        wp_send_json(["count" => $count, "wishlist_product_ids" => $wishlist_product_ids]);
        wp_die();
    }
}