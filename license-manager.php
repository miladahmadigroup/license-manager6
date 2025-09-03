<?php
/**
 * Plugin Name: مدیریت لایسنس محصولات - WooCommerce
 * Description: سیستم فروش و کنترل لایسنس محصولات با ادغام WooCommerce
 * Version: 1.0.0
 * Author: Your Name
 * Text Domain: license-manager
 * Requires Plugins: woocommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

// تعریف ثابت‌ها
define('LM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('LM_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('LM_VERSION', '1.0.0');

// ایجاد جداول دیتابیس
function lm_create_database_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // جدول لایسنس‌ها
    $table_licenses = $wpdb->prefix . 'lm_licenses';
    $sql_licenses = "CREATE TABLE $table_licenses (
        id int(11) NOT NULL AUTO_INCREMENT,
        user_id int(11) NOT NULL,
        order_id int(11) DEFAULT NULL,
        product_id int(11) NOT NULL,
        wc_product_id int(11) DEFAULT NULL,
        license_key varchar(64) NOT NULL,
        domain varchar(255) DEFAULT NULL,
        download_count int(11) DEFAULT 0,
        max_downloads int(11) DEFAULT 1,
        status enum('active','inactive','expired') DEFAULT 'active',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        expires_at datetime DEFAULT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY license_key (license_key),
        KEY user_id (user_id),
        KEY order_id (order_id),
        KEY status (status)
    ) $charset_collate;";
    
    // جدول محصولات
    $table_products = $wpdb->prefix . 'lm_products';
    $sql_products = "CREATE TABLE $table_products (
        id int(11) NOT NULL AUTO_INCREMENT,
        wc_product_id int(11) DEFAULT NULL,
        name varchar(255) NOT NULL,
        file_path text DEFAULT NULL,
        version varchar(50) DEFAULT NULL,
        price decimal(10,2) DEFAULT NULL,
        max_downloads int(11) DEFAULT 1,
        license_duration int(11) DEFAULT NULL,
        status enum('active','inactive') DEFAULT 'active',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY wc_product_id (wc_product_id)
    ) $charset_collate;";
    
    // جدول دانلودها
    $table_downloads = $wpdb->prefix . 'lm_downloads';
    $sql_downloads = "CREATE TABLE $table_downloads (
        id int(11) NOT NULL AUTO_INCREMENT,
        license_id int(11) NOT NULL,
        domain varchar(255) DEFAULT NULL,
        ip_address varchar(45) DEFAULT NULL,
        user_agent text DEFAULT NULL,
        file_name varchar(255) DEFAULT NULL,
        file_size bigint DEFAULT NULL,
        download_time datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY license_id (license_id)
    ) $charset_collate;";
    
    // جدول فعالیت‌ها
    $table_activities = $wpdb->prefix . 'lm_license_activities';
    $sql_activities = "CREATE TABLE $table_activities (
        id int(11) NOT NULL AUTO_INCREMENT,
        license_id int(11) NOT NULL,
        activity_type enum('created','activated','deactivated','expired','domain_changed','download','verification') NOT NULL,
        old_value varchar(255) DEFAULT NULL,
        new_value varchar(255) DEFAULT NULL,
        ip_address varchar(45) DEFAULT NULL,
        user_agent text DEFAULT NULL,
        notes text DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY license_id (license_id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    
    dbDelta($sql_licenses);
    dbDelta($sql_products);
    dbDelta($sql_downloads);
    dbDelta($sql_activities);
    
    // بررسی ایجاد جداول
    $tables_created = array();
    $tables_created['licenses'] = ($wpdb->get_var("SHOW TABLES LIKE '$table_licenses'") == $table_licenses);
    $tables_created['products'] = ($wpdb->get_var("SHOW TABLES LIKE '$table_products'") == $table_products);
    $tables_created['downloads'] = ($wpdb->get_var("SHOW TABLES LIKE '$table_downloads'") == $table_downloads);
    $tables_created['activities'] = ($wpdb->get_var("SHOW TABLES LIKE '$table_activities'") == $table_activities);
    
    update_option('lm_tables_status', $tables_created);
    
    return $tables_created;
}

// Hook فعال‌سازی
register_activation_hook(__FILE__, function() {
    $result = lm_create_database_tables();
    
    $success_count = count(array_filter($result));
    update_option('lm_activation_notice', "ایجاد {$success_count} جدول از 4 جدول موفق بود!");
});

// بررسی و ایجاد جداول در صورت عدم وجود
add_action('admin_init', function() {
    if (!get_option('lm_tables_checked')) {
        global $wpdb;
        
        $table_licenses = $wpdb->prefix . 'lm_licenses';
        $table_exists = ($wpdb->get_var("SHOW TABLES LIKE '$table_licenses'") == $table_licenses);
        
        if (!$table_exists) {
            lm_create_database_tables();
            update_option('lm_activation_notice', 'جداول مفقود ایجاد شدند!');
        }
        
        update_option('lm_tables_checked', true);
    }
});

// نمایش پیام‌های مدیریت
add_action('admin_notices', function() {
    $notice = get_option('lm_activation_notice');
    if ($notice) {
        echo '<div class="notice notice-success is-dismissible">';
        echo '<p><strong>افزونه مدیریت لایسنس:</strong> ' . esc_html($notice) . '</p>';
        echo '</div>';
        delete_option('lm_activation_notice');
    }
});

// راه‌اندازی افزونه
add_action('plugins_loaded', function() {
    // بارگذاری کلاس‌ها در زمان مناسب
    require_once LM_PLUGIN_PATH . 'includes/class-license-manager.php';
    require_once LM_PLUGIN_PATH . 'includes/class-database.php';
    require_once LM_PLUGIN_PATH . 'includes/class-woocommerce-integration.php';
    require_once LM_PLUGIN_PATH . 'includes/class-license-shortcode.php';
    require_once LM_PLUGIN_PATH . 'includes/class-license-ajax.php';
    require_once LM_PLUGIN_PATH . 'includes/class-admin-pages.php';
    require_once LM_PLUGIN_PATH . 'includes/class-user-dashboard.php';
    require_once LM_PLUGIN_PATH . 'includes/class-license-api.php';
    
    // راه‌اندازی کلاس‌ها
    new License_Manager();
    new License_Manager_WooCommerce_Integration();
    new License_Manager_Shortcode();
    new License_Manager_AJAX();
});

// Hook غیرفعال‌سازی
register_deactivation_hook(__FILE__, function() {
    delete_option('lm_tables_checked');
});