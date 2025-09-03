<?php
/**
 * کلاس اصلی مدیریت لایسنس
 */

if (!defined('ABSPATH')) {
    exit;
}

class License_Manager {
    
    public function __construct() {
        $this->init_hooks();
    }
    
    /**
     * راه‌اندازی Hook ها
     */
    private function init_hooks() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
    }
    
    /**
     * مقداردهی اولیه
     */
    public function init() {
        // بارگذاری متن‌ها
        load_plugin_textdomain('license-manager', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // راه‌اندازی کلاس‌ها
        new License_Manager_WooCommerce_Integration();
        new License_Manager_Admin_Pages();
        new License_Manager_User_Dashboard();
        new License_Manager_API();
    }
    
    /**
     * بارگذاری فایل‌های CSS و JS برای فرانت
     */
    public function enqueue_scripts() {
        wp_enqueue_script('jquery');
        wp_enqueue_script(
            'license-manager-front',
            LM_PLUGIN_URL . 'assets/js/front.js',
            array('jquery'),
            LM_VERSION,
            true
        );
        
        wp_enqueue_style(
            'license-manager-front',
            LM_PLUGIN_URL . 'assets/css/front.css',
            array(),
            LM_VERSION
        );
        
        // ارسال متغیرهای JS
        wp_localize_script('license-manager-front', 'lm_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('lm_nonce'),
            'texts' => array(
                'domain_required' => __('لطفاً دامنه سایت خود را وارد کنید', 'license-manager'),
                'download_error' => __('خطا در دانلود فایل', 'license-manager'),
                'invalid_domain' => __('دامنه وارد شده نامعتبر است', 'license-manager')
            )
        ));
    }
    
    /**
     * بارگذاری فایل‌های CSS و JS برای ادمین
     */
    public function admin_enqueue_scripts($hook) {
        // فقط در صفحات مربوط به لایسنس منیجر
        if (strpos($hook, 'license-manager') === false) {
            return;
        }
        
        wp_enqueue_script(
            'license-manager-admin',
            LM_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            LM_VERSION,
            true
        );
        
        wp_enqueue_style(
            'license-manager-admin',
            LM_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            LM_VERSION
        );
        
        wp_localize_script('license-manager-admin', 'lm_admin_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('lm_admin_nonce')
        ));
    }
    
    /**
     * تولید کلید لایسنس منحصر به فرد
     */
    public static function generate_license_key() {
        $key_parts = array();
        for ($i = 0; $i < 4; $i++) {
            $key_parts[] = strtoupper(substr(md5(uniqid(rand(), true)), 0, 4));
        }
        return implode('-', $key_parts);
    }
    
    /**
     * بررسی معتبر بودن دامنه
     */
    public static function validate_domain($domain) {
        // حذف http/https و www
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = preg_replace('#^www\.#', '', $domain);
        $domain = rtrim($domain, '/');
        
        // بررسی فرمت دامنه
        return filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME);
    }
    
    /**
     * لاگ کردن فعالیت‌ها
     */
    public static function log($message, $type = 'info') {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(sprintf('[License Manager %s] %s', strtoupper($type), $message));
        }
    }
    
    /**
     * دریافت اطلاعات نسخه
     */
    public static function get_version() {
        return LM_VERSION;
    }
}