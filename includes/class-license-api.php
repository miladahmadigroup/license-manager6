<?php
if (!defined('ABSPATH')) {
    exit;
}

class License_Manager_API {
    
    public function __construct() {
        add_action('wp_ajax_verify_license', array($this, 'verify_license_ajax'));
        add_action('wp_ajax_nopriv_verify_license', array($this, 'verify_license_ajax'));
        add_action('wp_ajax_activate_license', array($this, 'activate_license_ajax'));
        add_action('wp_ajax_nopriv_activate_license', array($this, 'activate_license_ajax'));
    }
    
    public function verify_license_ajax() {
        $license_key = sanitize_text_field($_REQUEST['license_key'] ?? '');
        $domain = sanitize_text_field($_REQUEST['domain'] ?? '');
        $product_slug = sanitize_text_field($_REQUEST['product_slug'] ?? '');
        
        if (empty($license_key)) {
            wp_send_json_error(array(
                'code' => 'MISSING_LICENSE_KEY',
                'message' => 'کلید لایسنس الزامی است'
            ));
        }
        
        global $wpdb;
        
        $where_conditions = array("l.license_key = %s", "l.status = 'active'");
        $where_values = array($license_key);
        
        if ($domain) {
            $where_conditions[] = "(l.domain = %s OR l.domain IS NULL)";
            $where_values[] = $domain;
        }
        
        if ($product_slug) {
            $where_conditions[] = "p.name LIKE %s";
            $where_values[] = '%' . $wpdb->esc_like($product_slug) . '%';
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $license = $wpdb->get_row($wpdb->prepare(
            "SELECT l.*, p.name as product_name, p.version
             FROM {$wpdb->prefix}lm_licenses l
             LEFT JOIN {$wpdb->prefix}lm_products p ON l.product_id = p.id
             WHERE {$where_clause}
             AND (l.expires_at IS NULL OR l.expires_at > NOW())",
            $where_values
        ));
        
        if (!$license) {
            wp_send_json_error(array(
                'valid' => false,
                'code' => 'INVALID_LICENSE',
                'message' => 'لایسنس نامعتبر یا منقضی شده'
            ));
        }
        
        if ($domain && !empty($license->domain) && $license->domain !== $domain) {
            wp_send_json_error(array(
                'valid' => false,
                'code' => 'DOMAIN_MISMATCH',
                'message' => 'دامنه با لایسنس ثبت شده مطابقت ندارد'
            ));
        }
        
        wp_send_json_success(array(
            'valid' => true,
            'license_key' => $license->license_key,
            'product_name' => $license->product_name,
            'version' => $license->version,
            'domain' => $license->domain,
            'expires_at' => $license->expires_at,
            'message' => 'لایسنس معتبر است'
        ));
    }
    
    public function activate_license_ajax() {
        $license_key = sanitize_text_field($_REQUEST['license_key'] ?? '');
        $domain = sanitize_text_field($_REQUEST['domain'] ?? '');
        $product_slug = sanitize_text_field($_REQUEST['product_slug'] ?? '');
        
        if (empty($license_key) || empty($domain)) {
            wp_send_json_error(array(
                'message' => 'پارامترهای الزامی ارسال نشده'
            ));
        }
        
        global $wpdb;
        
        $where_conditions = array("l.license_key = %s", "l.status = 'active'");
        $where_values = array($license_key);
        
        if ($product_slug) {
            $where_conditions[] = "p.name LIKE %s";
            $where_values[] = '%' . $wpdb->esc_like($product_slug) . '%';
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $license = $wpdb->get_row($wpdb->prepare(
            "SELECT l.*, p.name as product_name
             FROM {$wpdb->prefix}lm_licenses l
             LEFT JOIN {$wpdb->prefix}lm_products p ON l.product_id = p.id
             WHERE {$where_clause}
             AND (l.expires_at IS NULL OR l.expires_at > NOW())",
            $where_values
        ));
        
        if (!$license) {
            wp_send_json_error(array(
                'message' => 'لایسنس نامعتبر یا منقضی'
            ));
        }
        
        if (!empty($license->domain) && $license->domain !== $domain) {
            wp_send_json_error(array(
                'message' => 'این لایسنس قبلاً روی دامنه دیگری فعال شده'
            ));
        }
        
        if (empty($license->domain)) {
            $wpdb->update(
                $wpdb->prefix . 'lm_licenses',
                array('domain' => $domain),
                array('id' => $license->id)
            );
        }
        
        wp_send_json_success(array(
            'message' => 'لایسنس با موفقیت فعال شد',
            'license_key' => $license->license_key,
            'product_name' => $license->product_name,
            'domain' => $domain
        ));
    }
}