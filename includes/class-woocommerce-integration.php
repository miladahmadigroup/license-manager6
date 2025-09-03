<?php
/**
 * ادغام اصلی با WooCommerce
 */

if (!defined('ABSPATH')) exit;

class License_Manager_WooCommerce_Integration {
    
    public function __construct() {
        $this->init_hooks();
    }
    
    private function init_hooks() {
        // محصولات
        add_filter('woocommerce_product_data_tabs', array($this, 'add_license_tab'));
        add_action('woocommerce_product_data_panels', array($this, 'license_tab_content'));
        add_action('woocommerce_process_product_meta', array($this, 'save_license_fields'));
        
        // سفارش‌ها
        add_action('woocommerce_order_status_completed', array($this, 'create_licenses'));
        add_action('woocommerce_order_status_processing', array($this, 'create_licenses'));
        
        // نمایش - فقط یک hook برای هر مکان
        add_action('woocommerce_thankyou', array($this, 'thankyou_page'), 10);
        // حذف سایر hook های تکراری
        // add_action('woocommerce_order_details_after_order_table', array($this, 'order_licenses'));
        // add_action('woocommerce_email_order_meta', array($this, 'email_licenses'), 10, 3);
    }
    
    // ==================== تنظیمات محصول ====================
    
    public function add_license_tab($tabs) {
        $tabs['license'] = array('label' => 'لایسنس', 'target' => 'license_data');
        return $tabs;
    }
    
    public function license_tab_content() {
        global $post;
        $is_licensed = get_post_meta($post->ID, '_is_licensed', true);
        $duration = get_post_meta($post->ID, '_license_duration', true);
        ?>
        <div id="license_data" class="panel woocommerce_options_panel">
            <?php
            woocommerce_wp_checkbox(array('id' => '_is_licensed', 'label' => 'محصول لایسنسی', 'value' => $is_licensed));
            ?>
            <div class="license_fields" style="<?php echo $is_licensed ? '' : 'display:none'; ?>">
                <?php
                woocommerce_wp_text_input(array(
                    'id' => '_license_duration', 
                    'label' => 'مدت اعتبار (روز)', 
                    'type' => 'number',
                    'value' => $duration,
                    'description' => 'خالی = بی‌نهایت'
                ));
                ?>
                <p class="form-field"><em>فایل‌ها از تب عمومی > فایل‌های قابل دانلود تنظیم شوند</em></p>
            </div>
        </div>
        <script>
        jQuery('#_is_licensed').change(function() {
            if (this.checked) {
                jQuery('.license_fields').show();
                jQuery('#_downloadable').prop('checked', true);
            } else {
                jQuery('.license_fields').hide();
            }
        });
        </script>
        <?php
    }
    
    public function save_license_fields($post_id) {
        $is_licensed = isset($_POST['_is_licensed']) ? 'yes' : 'no';
        update_post_meta($post_id, '_is_licensed', $is_licensed);
        
        if ($is_licensed === 'yes') {
            $duration = isset($_POST['_license_duration']) ? intval($_POST['_license_duration']) : 0;
            if ($duration > 0) {
                update_post_meta($post_id, '_license_duration', $duration);
            }
            update_post_meta($post_id, '_downloadable', 'yes');
            $this->sync_product($post_id);
        }
    }
    
    private function sync_product($wc_id) {
        global $wpdb;
        
        $product = wc_get_product($wc_id);
        if (!$product) return;
        
        $data = array(
            'wc_product_id' => $wc_id,
            'name' => $product->get_name(),
            'price' => $product->get_price(),
            'max_downloads' => $product->get_download_limit() ? $product->get_download_limit() : 1,
            'license_duration' => get_post_meta($wc_id, '_license_duration', true),
            'status' => $product->get_status() === 'publish' ? 'active' : 'inactive'
        );
        
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}lm_products WHERE wc_product_id = %d", $wc_id
        ));
        
        if ($existing) {
            $wpdb->update($wpdb->prefix . 'lm_products', $data, array('id' => $existing));
        } else {
            $wpdb->insert($wpdb->prefix . 'lm_products', $data);
        }
    }
    
    // ==================== تولید لایسنس ====================
    
    public function create_licenses($order_id) {
        global $wpdb;
        
        // بررسی تکراری نبودن
        $existing_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}lm_licenses WHERE order_id = %d", $order_id
        ));
        
        if ($existing_count > 0) return;
        
        $order = wc_get_order($order_id);
        if (!$order) return;
        
        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();
            
            if (get_post_meta($product_id, '_is_licensed', true) === 'yes') {
                $lm_product = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}lm_products WHERE wc_product_id = %d", $product_id
                ));
                
                if ($lm_product) {
                    for ($i = 0; $i < $item->get_quantity(); $i++) {
                        License_Manager_Database::create_license(array(
                            'user_id' => $order->get_user_id(),
                            'order_id' => $order_id,
                            'product_id' => $lm_product->id,
                            'wc_product_id' => $product_id,
                            'max_downloads' => $lm_product->max_downloads,
                            'license_duration' => $lm_product->license_duration
                        ));
                    }
                }
            }
        }
    }
    
    // ==================== صفحه تشکر - تنها یک بار نمایش ====================
    
    public function thankyou_page($order_id) {
        // جلوگیری از تکرار - چک کردن اینکه آیا قبلاً نمایش داده شده
        static $already_displayed = false;
        if ($already_displayed) return;
        
        global $wpdb;
        
        $licenses = $wpdb->get_results($wpdb->prepare(
            "SELECT DISTINCT p.name FROM {$wpdb->prefix}lm_licenses l 
             LEFT JOIN {$wpdb->prefix}lm_products p ON l.product_id = p.id
             WHERE l.order_id = %d AND l.status = 'active'", $order_id
        ));
        
        if (!$licenses) return;
        
        // علامت گذاری برای جلوگیری از تکرار
        $already_displayed = true;
        
        // دریافت مراحل از تنظیمات
        $default_steps = array(
            1 => array('title' => 'دانلود و نصب', 'description' => 'از صفحه لایسنس محصولات، قالب یا افزونه را دانلود و نصب کنید'),
            2 => array('title' => 'دریافت کد لایسنس', 'description' => 'دامنه سایت خود را وارد کنید تا کد لایسنس نمایش داده شود'),
            3 => array('title' => 'فعال‌سازی', 'description' => 'کد را در بخش "تنظیمات لایسنس" محصول وارد کنید')
        );
        $usage_steps = get_option('lm_usage_steps', $default_steps);
        ?>
        <div class="lm-thankyou-section" style="margin-top:30px; background:#f8f9fa; padding:25px; border-radius:8px; border-left:4px solid #28a745;">
            <div style="display:flex; align-items:center; margin-bottom:20px;">
                <span style="font-size:32px; margin-left:15px;">🎉</span>
                <div>
                    <h2 style="margin:0; color:#28a745; font-size:24px;">خرید شما تکمیل شد!</h2>
                    <p style="margin:5px 0 0 0; color:#666;">محصولات لایسنسی شما آماده استفاده است</p>
                </div>
            </div>
            
            <div style="background:white; padding:20px; border-radius:6px; margin:20px 0; border:1px solid #e9ecef;">
                <h4 style="margin:0 0 15px 0; color:#0056b3; font-size:18px;">📦 محصولات خریداری شده:</h4>
                <ul style="list-style:none; padding:0; margin:0;">
                    <?php foreach ($licenses as $lic): ?>
                    <li style="background:#f8f9fa; padding:12px 16px; margin:8px 0; border-radius:5px; border-right:3px solid #28a745;">
                        <span style="color:#28a745; margin-left:8px;">✅</span>
                        <strong><?php echo esc_html($lic->name); ?></strong>
                        <span style="color:#666; font-size:14px;">- آماده دانلود و استفاده</span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <div style="background:linear-gradient(135deg, #e7f3ff 0%, #f0f8ff 100%); padding:20px; border-radius:8px; margin-top:20px; border:1px solid #b3d9ff;">
                <h4 style="margin:0 0 15px 0; color:#0056b3; display:flex; align-items:center;">
                    <span style="margin-left:8px;">📋</span>
                    مراحل استفاده از محصولات:
                </h4>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:15px; margin-top:15px;">
                    <?php foreach ($usage_steps as $index => $step): ?>
                    <div style="background:white; padding:18px; border-radius:6px; border:1px solid #ddd; position:relative;">
                        <div style="position:absolute; top:-10px; right:15px; background:#0056b3; color:white; width:20px; height:20px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:bold;">
                            <?php echo $index; ?>
                        </div>
                        <h5 style="margin:5px 0 10px 0; color:#0056b3; font-size:16px;">
                            <?php echo esc_html($step['title']); ?>
                        </h5>
                        <p style="margin:0; color:#555; font-size:14px; line-height:1.5;">
                            <?php echo esc_html($step['description']); ?>
                        </p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <style>
        @media (max-width: 768px) {
            .lm-thankyou-section {
                padding: 15px !important;
            }
            .lm-thankyou-section h2 {
                font-size: 20px !important;
            }
            .lm-thankyou-section div[style*="grid-template-columns"] {
                grid-template-columns: 1fr !important;
            }
        }
        </style>
        <?php
    }
}