<?php
/**
 * مدیریت دیتابیس و جداول
 */

if (!defined('ABSPATH')) {
    exit;
}

class License_Manager_Database {
    
    /**
     * ایجاد جداول مورد نیاز
     */
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // جدول لایسنس‌ها
        $sql_licenses = "CREATE TABLE {$wpdb->prefix}lm_licenses (
            id int(11) NOT NULL AUTO_INCREMENT,
            user_id int(11) NOT NULL,
            order_id int(11) DEFAULT NULL,
            product_id int(11) NOT NULL,
            wc_product_id int(11) DEFAULT NULL,
            license_key varchar(64) NOT NULL UNIQUE,
            domain varchar(255) DEFAULT NULL,
            download_count int(11) DEFAULT 0,
            max_downloads int(11) DEFAULT 1,
            status enum('active','inactive','expired') DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            expires_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY order_id (order_id),
            KEY product_id (product_id),
            KEY wc_product_id (wc_product_id),
            KEY license_key (license_key),
            KEY domain (domain),
            KEY status (status)
        ) $charset_collate;";
        
        // جدول محصولات لایسنسی
        $sql_products = "CREATE TABLE {$wpdb->prefix}lm_products (
            id int(11) NOT NULL AUTO_INCREMENT,
            wc_product_id int(11) DEFAULT NULL,
            name varchar(255) NOT NULL,
            file_path text DEFAULT NULL COMMENT 'JSON array of download files',
            version varchar(50) DEFAULT NULL,
            price decimal(10,2) DEFAULT NULL,
            max_downloads int(11) DEFAULT 1,
            license_duration int(11) DEFAULT NULL COMMENT 'مدت اعتبار به روز',
            status enum('active','inactive') DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY wc_product_id (wc_product_id),
            KEY status (status)
        ) $charset_collate;";
        
        // جدول دانلودها
        $sql_downloads = "CREATE TABLE {$wpdb->prefix}lm_downloads (
            id int(11) NOT NULL AUTO_INCREMENT,
            license_id int(11) NOT NULL,
            domain varchar(255) DEFAULT NULL,
            ip_address varchar(45) DEFAULT NULL,
            user_agent text DEFAULT NULL,
            file_name varchar(255) DEFAULT NULL,
            file_size bigint DEFAULT NULL,
            download_time datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY license_id (license_id),
            KEY domain (domain),
            KEY ip_address (ip_address),
            KEY download_time (download_time)
        ) $charset_collate;";
        
        // جدول فعالیت‌های لایسنس
        $sql_activities = "CREATE TABLE {$wpdb->prefix}lm_license_activities (
            id int(11) NOT NULL AUTO_INCREMENT,
            license_id int(11) NOT NULL,
            activity_type enum('created','activated','deactivated','expired','domain_changed','download') NOT NULL,
            old_value varchar(255) DEFAULT NULL,
            new_value varchar(255) DEFAULT NULL,
            ip_address varchar(45) DEFAULT NULL,
            user_agent text DEFAULT NULL,
            notes text DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY license_id (license_id),
            KEY activity_type (activity_type),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        dbDelta($sql_licenses);
        dbDelta($sql_products);
        dbDelta($sql_downloads);
        dbDelta($sql_activities);
        
        // بروزرسانی نسخه دیتابیس
        update_option('lm_db_version', LM_VERSION);
        
        License_Manager::log('Database tables created successfully');
    }
    
    /**
     * ایجاد لایسنس جدید
     */
    public static function create_license($data) {
        global $wpdb;
        
        $defaults = array(
            'user_id' => 0,
            'order_id' => null,
            'product_id' => 0,
            'wc_product_id' => null,
            'license_key' => License_Manager::generate_license_key(),
            'domain' => null,
            'download_count' => 0,
            'max_downloads' => 1,
            'status' => 'active',
            'expires_at' => null
        );
        
        $data = wp_parse_args($data, $defaults);
        
        // محاسبه تاریخ انقضا
        if (!empty($data['license_duration'])) {
            $data['expires_at'] = date('Y-m-d H:i:s', strtotime('+' . $data['license_duration'] . ' days'));
        }
        
        // حذف license_duration از آرایه (چون در جدول نیست)
        unset($data['license_duration']);
        
        $result = $wpdb->insert(
            $wpdb->prefix . 'lm_licenses',
            $data
        );
        
        if ($result) {
            $license_id = $wpdb->insert_id;
            
            // ثبت فعالیت
            self::log_activity($license_id, 'created', null, json_encode($data));
            
            License_Manager::log("License created with ID: {$license_id}");
            
            return $license_id;
        }
        
        // در صورت خطا، لاگ کنیم
        License_Manager::log("Failed to create license: " . $wpdb->last_error, 'error');
        
        return false;
    }
    
    /**
     * دریافت لایسنس بر اساس شناسه
     */
    public static function get_license($license_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT l.*, p.name as product_name, p.file_path, p.version
             FROM {$wpdb->prefix}lm_licenses l
             LEFT JOIN {$wpdb->prefix}lm_products p ON l.product_id = p.id
             WHERE l.id = %d",
            $license_id
        ));
    }
    
    /**
     * دریافت لایسنس‌های کاربر
     */
    public static function get_user_licenses($user_id, $status = 'active') {
        global $wpdb;
        
        $where_status = $status ? $wpdb->prepare("AND l.status = %s", $status) : '';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT l.*, p.name as product_name, p.version, p.file_path
             FROM {$wpdb->prefix}lm_licenses l
             LEFT JOIN {$wpdb->prefix}lm_products p ON l.product_id = p.id
             WHERE l.user_id = %d {$where_status}
             ORDER BY l.created_at DESC",
            $user_id
        ));
    }
    
    /**
     * بررسی معتبر بودن لایسنس
     */
    public static function verify_license($license_key, $domain = null) {
        global $wpdb;
        
        $where_domain = $domain ? $wpdb->prepare("AND (l.domain = %s OR l.domain IS NULL)", $domain) : '';
        
        $license = $wpdb->get_row($wpdb->prepare(
            "SELECT l.*, p.name as product_name
             FROM {$wpdb->prefix}lm_licenses l
             LEFT JOIN {$wpdb->prefix}lm_products p ON l.product_id = p.id
             WHERE l.license_key = %s AND l.status = 'active' {$where_domain}
             AND (l.expires_at IS NULL OR l.expires_at > NOW())",
            $license_key
        ));
        
        return $license;
    }
    
    /**
     * بروزرسانی لایسنس
     */
    public static function update_license($license_id, $data) {
        global $wpdb;
        
        $result = $wpdb->update(
            $wpdb->prefix . 'lm_licenses',
            $data,
            array('id' => $license_id),
            null,
            array('%d')
        );
        
        if ($result !== false) {
            License_Manager::log("License {$license_id} updated: " . json_encode($data));
            return true;
        }
        
        return false;
    }
    
    /**
     * ثبت دانلود
     */
    public static function log_download($license_id, $domain, $file_info = array()) {
        global $wpdb;
        
        $download_data = array(
            'license_id' => $license_id,
            'domain' => $domain,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'file_name' => $file_info['name'] ?? '',
            'file_size' => $file_info['size'] ?? 0
        );
        
        $result = $wpdb->insert(
            $wpdb->prefix . 'lm_downloads',
            $download_data
        );
        
        if ($result) {
            // ثبت فعالیت
            self::log_activity($license_id, 'download', null, $domain);
            
            // بروزرسانی تعداد دانلود
            $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->prefix}lm_licenses 
                 SET download_count = download_count + 1 
                 WHERE id = %d",
                $license_id
            ));
            
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * ثبت فعالیت لایسنس
     */
    public static function log_activity($license_id, $activity_type, $old_value = null, $new_value = null, $notes = null) {
        global $wpdb;
        
        return $wpdb->insert(
            $wpdb->prefix . 'lm_license_activities',
            array(
                'license_id' => $license_id,
                'activity_type' => $activity_type,
                'old_value' => $old_value,
                'new_value' => $new_value,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'notes' => $notes
            )
        );
    }
    
    /**
     * دریافت آمار
     */
    public static function get_stats() {
        global $wpdb;
        
        return array(
            'total_licenses' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}lm_licenses"),
            'active_licenses' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}lm_licenses WHERE status = 'active'"),
            'total_downloads' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}lm_downloads"),
            'total_products' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}lm_products"),
            'downloads_today' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}lm_downloads WHERE DATE(download_time) = CURDATE()"),
            'licenses_this_month' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}lm_licenses WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")
        );
    }
    
    /**
     * پاک‌سازی لایسنس‌های منقضی شده
     */
    public static function cleanup_expired_licenses() {
        global $wpdb;
        
        $expired_count = $wpdb->query(
            "UPDATE {$wpdb->prefix}lm_licenses 
             SET status = 'expired' 
             WHERE status = 'active' AND expires_at < NOW()"
        );
        
        if ($expired_count > 0) {
            License_Manager::log("Marked {$expired_count} licenses as expired");
        }
        
        return $expired_count;
    }
}