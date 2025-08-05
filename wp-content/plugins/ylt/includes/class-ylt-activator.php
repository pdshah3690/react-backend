<?php

/**
 * Fired during plugin activation
 *
 * @link       https://google.com
 * @since      1.0.0
 *
 * @package    Ylt
 * @subpackage Ylt/includes
 */

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    Ylt
 * @subpackage Ylt/includes
 * @author     Parth Shah <pdshah3690@gmail.com>
 */
class Ylt_Activator {

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 *
	 * @since    1.0.0
	 */
	public static function activate() {
		self::ylt_register_user_roles();
		self::db_migrate();
		self::schedule_ylt_events();
	}

	public static function schedule_ylt_events() {
		// Schedule the cron job
		if (!wp_next_scheduled('check_pending_reorder_notifications')) {
			wp_schedule_event(time(), 'hourly', 'check_pending_reorder_notifications');
		}
	}

	public static function ylt_register_user_roles() {
		remove_role( 'subscriber' );
		remove_role( 'shop_manager' );
		remove_role( 'customer' );
		remove_role( 'contributor' );
		remove_role( 'author' );
		remove_role( 'editor' );
		remove_role( 'ylt_staff' );
		remove_role( 'ylt_sales_head' );
		remove_role( 'ylt_admin' );
		remove_role( 'ylt_sales_team' );
		remove_role( 'ylt_demo_team' );
		remove_role( 'salon_admin' );
		remove_role( 'salon_purchase_manager' );
		remove_role( 'salon_technician' );

		$ylt_admin_caps = [
			'read',
			'edit_posts',
			'publish_pages',
			'edit_dashboard',
			'manage_options',
			'manage_woocommerce', // access WooCommerce settings
			'view_woocommerce_reports',

			// Product management
			'edit_product',
			'read_product',
			'delete_product',
			'edit_products',
			'edit_others_products',
			'publish_products',
			'read_private_products',
			'delete_products',
			'delete_private_products',
			'delete_published_products',
			'delete_others_products',
			'edit_private_products',
			'edit_published_products',

			// Order management
			'edit_shop_order',
			'read_shop_order',
			'delete_shop_order',
			'edit_shop_orders',
			'edit_others_shop_orders',
			'publish_shop_orders',
			'read_private_shop_orders',
			'delete_shop_orders',
			'delete_private_shop_orders',
			'delete_published_shop_orders',
			'delete_others_shop_orders',
			'edit_private_shop_orders',
			'edit_published_shop_orders',
		];
		$ylt_admin_role = get_role('ylt_admin');
		if (!$ylt_admin_role) {
			$ylt_admin_role = add_role('ylt_admin', 'YLT Admin');
		} else {
			foreach($ylt_admin_caps as $cap) {
				$ylt_admin_role->add_cap($cap);
			}
		}

		$ylt_sales_demo_team_caps = [
			'read',
			'edit_posts',
			'edit_pages',
			'edit_published_posts',
			'edit_published_pages',
			'manage_woocommerce', // access WooCommerce settings
			'view_woocommerce_reports',

			// Product management
			'read_product',
			'publish_products',
			'read_private_products',

			// Order management
			'edit_shop_order',
			'read_shop_order',
			'edit_shop_orders',
			'read_private_shop_orders',
			'edit_others_shop_orders',

		    // These are optional but useful if needed
		    'view_woocommerce_orders',
		];
		$ylt_sales_team = get_role('ylt_sales_team');
		if (!$ylt_sales_team) {
			$ylt_sales_team = add_role('ylt_sales_team', 'YLT Sales Team', array_fill_keys($ylt_sales_demo_team_caps, true));
		} else {
			foreach($ylt_sales_demo_team_caps as $cap) {
				$ylt_sales_team->add_cap($cap);
			}
		}

		$ylt_demo_team = get_role('ylt_demo_team');
		if (!$ylt_demo_team) {
			$ylt_demo_team = add_role('ylt_demo_team', 'YLT Demo Team', array_fill_keys($ylt_sales_demo_team_caps, true));
		} else {
			foreach($ylt_sales_demo_team_caps as $cap) {
				$ylt_demo_team->add_cap($cap);
			}
		}


		$salon_admin_caps = [
			'read' => true,
			'level_0' => true,
			'manage_options' => true,
		];
		add_role('salon_admin', 'Salon Admin', $salon_admin_caps);

		$salon_purchase_manager_caps = [
			'read' => true,
			'level_0' => true
		];
		add_role('salon_purchase_manager', 'Salon Purchase Manager', $salon_purchase_manager_caps);

		$salon_technician_caps = [
			'read' => true,
			'level_0' => true
		];
		add_role('salon_technician', 'Salon Technician', $salon_technician_caps);

	}

	public static function db_migrate() {
		require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		$notification_reads_table = $wpdb->prefix . 'notification_reads';

		$sql = "CREATE TABLE IF NOT EXISTS $notification_reads_table (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			notification_id bigint(20) NOT NULL,
			user_id bigint(20) NOT NULL,
			read_at datetime DEFAULT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY notification_user (notification_id, user_id),
			KEY user_read_status (user_id, read_at)
		) $charset_collate;";
		dbDelta($sql);

		$history_table = $wpdb->prefix . 'salon_history';
		$sql = "CREATE TABLE IF NOT EXISTS $history_table (
			`id` bigint(20) NOT NULL AUTO_INCREMENT,
			`user_id` bigint(20) NOT NULL,
			`salon_id` bigint(20) NOT NULL,
			`assigned_to_id` bigint(20) NOT NULL,
			`description` longtext DEFAULT NULL,
			`type` varchar(255) NOT NULL,
			`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id)
		  ) $charset_collate;";
		dbDelta($sql);

		$ai_analysys_table = $wpdb->prefix . 'ai_analysis';
		$sql = "CREATE TABLE IF NOT EXISTS $ai_analysys_table (
			`id` int NOT NULL AUTO_INCREMENT,
			`salon_id` int NOT NULL,
			`salon_member_id` int NOT NULL,
			`before_attachment_id` int NOT NULL,
			`after_attachment_id` int NULL,
			`before_color_fading` tinyint NOT NULL,
			`before_recommended_treatment` tinyint NOT NULL,
			`before_lasting_washes` tinyint NOT NULL,
			`before_pre_post_treatment` tinyint NOT NULL,
			`before_density` tinyint NOT NULL,
			`before_color` tinyint NOT NULL,
			`before_damage` tinyint NOT NULL,
			`before_texture` tinyint NOT NULL,
			`before_straightness` tinyint NOT NULL,
			`before_smoothness` tinyint NOT NULL,
			`before_shine` tinyint NOT NULL,
			`after_color_fading` tinyint DEFAULT NULL,
			`after_recommended_treatment` tinyint DEFAULT NULL,
			`after_lasting_washes` tinyint DEFAULT NULL,
			`after_pre_post_treatment` tinyint DEFAULT NULL,
			`after_density` tinyint DEFAULT NULL,
			`after_color` tinyint DEFAULT NULL,
			`after_damage` tinyint DEFAULT NULL,
			`after_texture` tinyint DEFAULT NULL,
			`after_straightness` tinyint DEFAULT NULL,
			`after_smoothness` tinyint DEFAULT NULL,
			`after_shine` tinyint DEFAULT NULL,
			`status` enum('incomplete','complete') NOT NULL,
			`created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (`id`)
		) $charset_collate;";
		dbDelta($sql);

		$ai_analysys_table = $wpdb->prefix . 'ai_analysis';
		$sql = "SELECT * FROM information_schema.COLUMNS WHERE table_schema = '".DB_NAME."' AND table_name = '{$ai_analysys_table}' AND column_name = 'name'";
		if( empty( $wpdb->get_var( $sql ) ) ) {
			$sql = "ALTER TABLE `{$ai_analysys_table}`
				ADD `name` VARCHAR(255) NULL AFTER `salon_member_id`,
				ADD `email` VARCHAR(255) NULL AFTER `name`,
				ADD `mobile` VARCHAR(20) NULL AFTER `email`,
				ADD `dob` VARCHAR(20) NULL AFTER `mobile`,
				ADD `gender` VARCHAR(10) NULL AFTER `dob`;";
			$wpdb->query($sql);
		}

		$ai_analysys_table = $wpdb->prefix . 'ai_analysis';
		$sql = "SELECT * FROM information_schema.COLUMNS WHERE table_schema = '".DB_NAME."' AND table_name = '{$ai_analysis_table}' AND column_name = 'manual_before_density'";
		if( empty( $wpdb->get_var( $sql ) ) ) {
			$sql = "ALTER TABLE `{$ai_analysys_table}`
				ADD `manual_before_density` tinyint DEFAULT NULL AFTER `before_shine`,
				ADD `manual_before_color` tinyint DEFAULT NULL AFTER `manual_before_density`,
				ADD `manual_before_damage` tinyint DEFAULT NULL AFTER `manual_before_color`,
				ADD `manual_before_texture` tinyint DEFAULT NULL AFTER `manual_before_damage`,
				ADD `manual_before_straightness` tinyint DEFAULT NULL AFTER `manual_before_texture`,
				ADD `manual_before_smoothness` tinyint DEFAULT NULL AFTER `manual_before_straightness`,
				ADD `manual_before_shine` tinyint DEFAULT NULL AFTER `manual_before_smoothness`;";
			$wpdb->query($sql);
		}

		$ai_analysys_table = $wpdb->prefix . 'ai_analysis';
		$sql = "SELECT * FROM information_schema.COLUMNS WHERE table_schema = '".DB_NAME."' AND table_name = '{$ai_analysis_table}' AND column_name = 'selected_treatment'";
		if( empty( $wpdb->get_var( $sql ) ) ) {
			$sql = "ALTER TABLE `{$ai_analysys_table}`
				ADD `selected_treatment` VARCHAR(20) DEFAULT NULL AFTER `after_shine`,
				ADD `primary_product_id` bigint(10) DEFAULT NULL AFTER `selected_treatment`,
				ADD `secondary_product_ids` longtext DEFAULT NULL AFTER `primary_product_id`;";
			$wpdb->query($sql);
		}

		$ai_analysys_table = $wpdb->prefix . 'ai_analysis';
		$sql = "SELECT * FROM information_schema.COLUMNS WHERE table_schema = '".DB_NAME."' AND table_name = '{$ai_analysis_table}' AND column_name = 'manual_after_density'";
		if( empty( $wpdb->get_var( $sql ) ) ) {
			$sql = "ALTER TABLE `{$ai_analysys_table}`
				ADD `manual_after_density` tinyint DEFAULT NULL AFTER `after_shine`,
				ADD `manual_after_color` tinyint DEFAULT NULL AFTER `manual_after_density`,
				ADD `manual_after_damage` tinyint DEFAULT NULL AFTER `manual_after_color`,
				ADD `manual_after_texture` tinyint DEFAULT NULL AFTER `manual_after_damage`,
				ADD `manual_after_straightness` tinyint DEFAULT NULL AFTER `manual_after_texture`,
				ADD `manual_after_smoothness` tinyint DEFAULT NULL AFTER `manual_after_straightness`,
				ADD `manual_after_shine` tinyint DEFAULT NULL AFTER `manual_after_smoothness`;";
			$wpdb->query($sql);
		}

		$ai_analysys_table = $wpdb->prefix . 'ai_analysis';
		$sql = "SELECT * FROM information_schema.COLUMNS WHERE table_schema = '".DB_NAME."' AND table_name = '{$ai_analysis_table}' AND column_name = 'other_treatment'";
		if( empty( $wpdb->get_var( $sql ) ) ) {
			$sql = "ALTER TABLE `{$ai_analysys_table}` ADD `other_treatment` longtext DEFAULT NULL AFTER `selected_treatment`;";
			$wpdb->query($sql);
		}

		$history_table = $wpdb->prefix . 'ai_analysis_review';
		$sql = "CREATE TABLE IF NOT EXISTS $history_table (
			`id` bigint(20) NOT NULL AUTO_INCREMENT,
			`user_id` bigint(20) DEFAULT NULL,
			`analysis_id` bigint(20) DEFAULT NULL,
			`rating` tinyint(2) DEFAULT NULL,
			`description` longtext DEFAULT NULL,
			`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id)
		  ) $charset_collate;";
		dbDelta($sql);

	}
}