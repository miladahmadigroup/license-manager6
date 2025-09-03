<?php
/**
 * شرتکد لایسنس محصولات - کلاس اصلی
 */

if (!defined('ABSPATH')) exit;

class License_Manager_Shortcode {
    
    public function __construct() {
        add_shortcode('license_products', array($this, 'render_shortcode'));
        add_action('wp_ajax_get_license_files', array($this, 'ajax_get_files'));
        add_action('wp_ajax_download_single_file', array($this, 'ajax_download_single'));
    }
    
    /**
     * رندر اصلی شرتکد
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts(array(
            'title' => 'لایسنس محصولات',
            'show_guide' => 'yes',
            'show_debug' => 'no'
        ), $atts);
        
        if (!is_user_logged_in()) {
            return $this->login_form();
        }
        
        ob_start();
        $this->render_content($atts);
        return ob_get_clean();
    }
    
    /**
     * فرم ورود
     */
    private function login_form() {
        return '<div class="license-login-required" style="text-align:center; padding:40px; background:#f9f9f9; border-radius:8px;">
            <p>برای مشاهده لایسنس محصولات ابتدا وارد شوید.</p>
            <a href="' . wp_login_url() . '" class="button">ورود به حساب کاربری</a>
        </div>';
    }
    
    /**
     * رندر محتوای اصلی
     */
    private function render_content($atts) {
        global $wpdb;
        $user_id = get_current_user_id();
        
        // بررسی جداول
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}lm_licenses'") === $wpdb->prefix . 'lm_licenses';
        if (!$table_exists) {
            echo '<div class="license-error" style="text-align:center; padding:40px; background:#f8d7da; color:#721c24; border-radius:8px;">
                <p>خطا: جداول لایسنس یافت نشد. لطفاً افزونه را غیرفعال و مجدداً فعال کنید.</p>
            </div>';
            return;
        }
        
        $licenses = $wpdb->get_results($wpdb->prepare("
            SELECT l.*, p.name, p.version 
            FROM {$wpdb->prefix}lm_licenses l
            LEFT JOIN {$wpdb->prefix}lm_products p ON l.product_id = p.id
            WHERE l.user_id = %d 
            ORDER BY l.created_at DESC
        ", $user_id));
        
        // Debug info
        if ($atts['show_debug'] === 'yes' && defined('WP_DEBUG') && WP_DEBUG) {
            $total_licenses = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}lm_licenses");
            echo '<div style="background:#f0f0f0; padding:10px; margin:10px 0; border-radius:4px; font-size:12px;">
                <strong>Debug:</strong> User ID: ' . $user_id . ' | Total Licenses: ' . $total_licenses . '
            </div>';
        }
        
        // بارگذاری کامپوننت‌ها
        require_once LM_PLUGIN_PATH . 'includes/shortcode/class-license-html-renderer.php';
        require_once LM_PLUGIN_PATH . 'includes/shortcode/class-license-assets.php';
        
        $html_renderer = new License_HTML_Renderer();
        $assets = new License_Assets();
        
        $html_renderer->render($atts, $licenses);
        $assets->render($atts);
    }
    
    /**
     * AJAX: دریافت لیست فایل‌ها
     */
    public function ajax_get_files() {
        check_ajax_referer('lm_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('ابتدا وارد شوید');
        }
        
        $license_id = intval($_POST['license_id']);
        $user_id = get_current_user_id();
        
        $license = License_Manager_Database::get_license($license_id);
        
        if (!$license || $license->user_id != $user_id) {
            wp_send_json_error('لایسنس نامعتبر');
        }
        
        // دریافت فایل‌های محصول از WooCommerce
        $product = wc_get_product($license->wc_product_id);
        if (!$product || !$product->is_downloadable()) {
            wp_send_json_error('محصول قابل دانلود نیست');
        }
        
        $downloads = $product->get_downloads();
        $files = array();
        
        foreach ($downloads as $download) {
            $file_path = $download->get_file();
            $file_size = file_exists($file_path) ? size_format(filesize($file_path)) : 'نامشخص';
            
            $files[] = array(
                'name' => $download->get_name(),
                'size' => $file_size
            );
        }
        
        wp_send_json_success(array(
            'license_key' => $license->license_key,
            'files' => $files
        ));
    }
    
    /**
     * AJAX: دانلود فایل تکی
     */
    public function ajax_download_single() {
        check_ajax_referer('lm_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('ابتدا وارد شوید');
        }
        
        $license_id = intval($_POST['license_id']);
        $file_index = intval($_POST['file_index']);
        
        // تولید لینک دانلود
        $nonce = wp_create_nonce('download_single_' . $license_id);
        $url = add_query_arg(array(
            'action' => 'download_license_file',
            'license_id' => $license_id,
            'file_index' => $file_index,
            '_wpnonce' => $nonce
        ), admin_url('admin-ajax.php'));
        
        wp_send_json_success(array('url' => $url));
    }
}