<?php
/**
 * داشبورد کاربری - نسخه بهینه
 */

if (!defined('ABSPATH')) exit;

class License_Manager_User_Dashboard {
    
    public function __construct() {
        add_shortcode('user_dashboard', array($this, 'render_dashboard'));
        add_action('wp_ajax_get_license_details', array($this, 'ajax_license_details'));
        add_action('wp_ajax_request_download', array($this, 'ajax_request_download'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }
    
    /**
     * نمایش داشبورد
     */
    public function render_dashboard($atts) {
        if (!is_user_logged_in()) {
            return $this->login_form();
        }
        
        $user_id = get_current_user_id();
        $licenses = $this->get_user_licenses($user_id);
        
        ob_start();
        ?>
        <div id="lm-dashboard">
            <div class="lm-header">
                <h3>داشبورد محصولات</h3>
                <?php $this->render_stats($user_id); ?>
            </div>
            
            <?php if (empty($licenses)): ?>
                <div class="lm-empty">
                    <p>محصولی خریداری نکرده‌اید</p>
                    <a href="<?php echo wc_get_page_permalink('shop'); ?>" class="btn">مشاهده فروشگاه</a>
                </div>
            <?php else: ?>
                <div class="lm-licenses">
                    <?php foreach ($licenses as $license): ?>
                        <?php $this->render_license($license); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <?php $this->render_modal(); ?>
        <?php $this->inline_assets(); ?>
        <?php
        return ob_get_clean();
    }
    
    /**
     * دریافت لایسنس‌های کاربر
     */
    private function get_user_licenses($user_id) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare("
            SELECT l.*, p.name, p.version, p.file_path
            FROM {$wpdb->prefix}lm_licenses l
            LEFT JOIN {$wpdb->prefix}lm_products p ON l.product_id = p.id
            WHERE l.user_id = %d AND l.status = 'active'
            ORDER BY l.created_at DESC
        ", $user_id));
    }
    
    /**
     * نمایش آمار
     */
    private function render_stats($user_id) {
        global $wpdb;
        $stats = $wpdb->get_row($wpdb->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(download_count) as downloads,
                SUM(CASE WHEN download_count >= max_downloads THEN 1 ELSE 0 END) as exhausted
            FROM {$wpdb->prefix}lm_licenses 
            WHERE user_id = %d AND status = 'active'
        ", $user_id));
        ?>
        <div class="lm-stats">
            <div class="stat"><span><?php echo $stats->total; ?></span>لایسنس</div>
            <div class="stat"><span><?php echo $stats->downloads; ?></span>دانلود</div>
        </div>
        <?php
    }
    
    /**
     * نمایش آیتم لایسنس
     */
    private function render_license($license) {
        $downloadable = $license->download_count < $license->max_downloads;
        $expires_soon = $license->expires_at && strtotime($license->expires_at) - time() < 7*24*3600;
        ?>
        <div class="lm-license" data-id="<?php echo $license->id; ?>">
            <div class="lm-header" onclick="toggleDetails(<?php echo $license->id; ?>)">
                <div class="lm-title">
                    <h4><?php echo esc_html($license->name); ?></h4>
                    <?php if ($license->version): ?>
                        <span class="version">v<?php echo esc_html($license->version); ?></span>
                    <?php endif; ?>
                    <?php if ($expires_soon): ?>
                        <span class="badge warning">نزدیک انقضا</span>
                    <?php endif; ?>
                    <?php if (!$downloadable): ?>
                        <span class="badge exhausted">تکمیل</span>
                    <?php endif; ?>
                </div>
                <span class="toggle">+</span>
            </div>
            
            <div class="lm-details" style="display:none;">
                <div class="lm-info">
                    <div class="row">
                        <span>کلید لایسنس:</span>
                        <code onclick="copyKey('<?php echo esc_attr($license->license_key); ?>')" title="کپی">
                            <?php echo esc_html($license->license_key); ?>
                        </code>
                    </div>
                    <div class="row">
                        <span>دامنه:</span>
                        <span><?php echo $license->domain ?: 'تعیین نشده'; ?></span>
                    </div>
                    <div class="row">
                        <span>دانلود:</span>
                        <span><?php echo $license->download_count . '/' . $license->max_downloads; ?></span>
                    </div>
                    <?php if ($license->expires_at): ?>
                    <div class="row">
                        <span>انقضا:</span>
                        <span><?php echo date_i18n('Y/m/d', strtotime($license->expires_at)); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="lm-actions">
                    <?php if ($downloadable): ?>
                        <button onclick="requestDownload(<?php echo $license->id; ?>, '<?php echo esc_js($license->name); ?>')" class="btn primary">
                            دانلود
                        </button>
                    <?php endif; ?>
                    <?php if ($license->order_id): ?>
                        <a href="<?php echo wc_get_endpoint_url('view-order', $license->order_id, wc_get_page_permalink('myaccount')); ?>" class="btn">
                            سفارش
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * فرم ورود
     */
    private function login_form() {
        return '<div class="lm-login">
            <p>برای مشاهده محصولات وارد شوید</p>
            <a href="' . wp_login_url(get_permalink()) . '" class="btn primary">ورود</a>
        </div>';
    }
    
    /**
     * Modal دانلود
     */
    private function render_modal() {
        ?>
        <div id="lm-modal" style="display:none;">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 id="modal-title">دانلود محصول</h3>
                    <span class="close" onclick="closeModal()">&times;</span>
                </div>
                <div class="modal-body">
                    <div id="download-form">
                        <label>دامنه سایت:</label>
                        <input type="text" id="domain-input" placeholder="example.com">
                        <div class="warning">
                            <p><strong>توجه:</strong></p>
                            <ul>
                                <li>هر لایسنس فقط روی یک دامنه</li>
                                <li>امکان تغییر دامنه وجود ندارد</li>
                            </ul>
                        </div>
                    </div>
                    <div id="download-progress" style="display:none;">
                        <p>در حال آماده‌سازی...</p>
                        <div class="progress"><div class="bar"></div></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button onclick="closeModal()" class="btn">انصراف</button>
                    <button onclick="confirmDownload()" class="btn primary">دانلود</button>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * AJAX: درخواست دانلود
     */
    public function ajax_request_download() {
        check_ajax_referer('lm_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('ابتدا وارد شوید');
        }
        
        $license_id = intval($_POST['license_id']);
        $domain = sanitize_text_field($_POST['domain']);
        $user_id = get_current_user_id();
        
        // اعتبارسنجی دامنه
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9-]{0,61}[a-zA-Z0-9]?\.[a-zA-Z]{2,}$/', $domain)) {
            wp_send_json_error('دامنه نامعتبر');
        }
        
        // بررسی لایسنس
        $license = License_Manager_Database::get_license($license_id);
        
        if (!$license || $license->user_id != $user_id || $license->status !== 'active') {
            wp_send_json_error('لایسنس نامعتبر');
        }
        
        if ($license->download_count >= $license->max_downloads) {
            wp_send_json_error('حد مجاز تکمیل شده');
        }
        
        if (!empty($license->domain) && $license->domain !== $domain) {
            wp_send_json_error('دامنه مطابقت ندارد');
        }
        
        // تولید لینک دانلود
        $nonce = wp_create_nonce('download_' . $license_id);
        $url = add_query_arg(array(
            'action' => 'download_license_file',
            'license_id' => $license_id,
            'domain' => urlencode($domain),
            '_wpnonce' => $nonce
        ), admin_url('admin-ajax.php'));
        
        wp_send_json_success(array('download_url' => $url));
    }
    
    /**
     * بارگذاری فایل‌ها
     */
    public function enqueue_assets() {
        if (!is_user_logged_in()) return;
        
        wp_enqueue_script('jquery');
    }
    
    /**
     * استایل و اسکریپت درون‌خطی
     */
    private function inline_assets() {
        ?>
        <style>
        #lm-dashboard{max-width:800px;margin:20px 0}
        .lm-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;flex-wrap:wrap;gap:20px}
        .lm-header h3{margin:0;font-size:24px}
        .lm-stats{display:flex;gap:15px}
        .stat{background:#f8f9fa;padding:15px;border-radius:6px;text-align:center;min-width:80px}
        .stat span{display:block;font-size:20px;font-weight:bold;color:#0073aa;margin-bottom:4px}
        .lm-empty{text-align:center;padding:40px;background:#f9f9f9;border-radius:8px}
        .lm-license{background:#fff;border:1px solid #ddd;border-radius:8px;margin-bottom:15px}
        .lm-license .lm-header{padding:20px;cursor:pointer;border-bottom:1px solid #eee;margin:0}
        .lm-license .lm-header:hover{background:#f8f9fa}
        .lm-title{flex-grow:1}
        .lm-title h4{margin:0 0 8px 0;font-size:18px}
        .version{background:#0073aa;color:#fff;padding:3px 8px;border-radius:12px;font-size:11px;margin-left:8px}
        .badge{padding:3px 8px;border-radius:12px;font-size:11px;font-weight:bold;margin-left:5px}
        .badge.warning{background:#ffc107;color:#000}
        .badge.exhausted{background:#6c757d;color:#fff}
        .toggle{font-size:18px;font-weight:bold}
        .lm-details{background:#fafafa;padding:20px}
        .lm-info .row{display:flex;margin-bottom:12px;gap:15px}
        .lm-info .row span:first-child{font-weight:600;min-width:100px;color:#555}
        .lm-info code{background:#f1f1f1;padding:5px 8px;border-radius:4px;cursor:pointer;font-size:13px}
        .lm-info code:hover{background:#e1e1e1}
        .lm-actions{display:flex;gap:10px;margin-top:15px}
        .btn{padding:8px 16px;border:none;border-radius:4px;text-decoration:none;cursor:pointer;font-size:14px}
        .btn.primary{background:#28a745;color:#fff}
        .btn.primary:hover{background:#218838}
        .btn{background:#6c757d;color:#fff}
        .lm-login{text-align:center;padding:40px;background:#f9f9f9;border-radius:8px}
        #lm-modal{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;display:flex;align-items:center;justify-content:center}
        .modal-content{background:#fff;border-radius:8px;max-width:500px;width:90%}
        .modal-header{display:flex;justify-content:space-between;align-items:center;padding:20px;border-bottom:1px solid #eee}
        .modal-header h3{margin:0}
        .close{cursor:pointer;font-size:24px;color:#999}
        .modal-body{padding:20px}
        .modal-body label{display:block;font-weight:600;margin-bottom:8px}
        .modal-body input{width:100%;padding:10px;border:1px solid #ddd;border-radius:4px;box-sizing:border-box}
        .warning{background:#fff3cd;border:1px solid #ffeaa7;border-radius:4px;padding:15px;margin-top:15px}
        .warning p{margin:0 0 10px;font-weight:600}
        .warning ul{margin:0 0 0 20px}
        .progress{width:100%;height:6px;background:#eee;border-radius:3px;overflow:hidden}
        .bar{height:100%;background:#007cba;animation:progress 1.5s ease-in-out infinite}
        @keyframes progress{0%,100%{transform:translateX(-100%)}50%{transform:translateX(100%)}}
        .modal-footer{display:flex;justify-content:flex-end;gap:10px;padding:20px;border-top:1px solid #eee}
        .notification{position:fixed;top:20px;right:20px;padding:12px 20px;border-radius:4px;color:#fff;z-index:10001;display:none}
        .success{background:#28a745}
        .error{background:#dc3545}
        @media(max-width:768px){.lm-header{flex-direction:column;align-items:stretch}.lm-license .lm-header{flex-direction:column;gap:10px}.lm-info .row{flex-direction:column;gap:5px}.modal-content{margin:20px;width:calc(100% - 40px)}}
        </style>
        
        <script>
        var currentLicenseId=null;
        
        function toggleDetails(id){
            var details=document.querySelector('.lm-license[data-id="'+id+'"] .lm-details');
            var toggle=document.querySelector('.lm-license[data-id="'+id+'"] .toggle');
            if(details.style.display==='none'){
                details.style.display='block';
                toggle.textContent='-';
            }else{
                details.style.display='none';
                toggle.textContent='+';
            }
        }
        
        function copyKey(key){
            if(navigator.clipboard){
                navigator.clipboard.writeText(key).then(function(){
                    showNotification('کلید کپی شد','success');
                });
            }else{
                var temp=document.createElement('textarea');
                document.body.appendChild(temp);
                temp.value=key;
                temp.select();
                document.execCommand('copy');
                document.body.removeChild(temp);
                showNotification('کلید کپی شد','success');
            }
        }
        
        function requestDownload(id,name){
            currentLicenseId=id;
            document.getElementById('modal-title').textContent='دانلود '+name;
            document.getElementById('lm-modal').style.display='flex';
            document.getElementById('domain-input').focus();
        }
        
        function closeModal(){
            document.getElementById('lm-modal').style.display='none';
            document.getElementById('domain-input').value='';
            document.getElementById('download-form').style.display='block';
            document.getElementById('download-progress').style.display='none';
            currentLicenseId=null;
        }
        
        function confirmDownload(){
            var domain=document.getElementById('domain-input').value.trim();
            if(!domain){
                showNotification('دامنه را وارد کنید','error');
                return;
            }
            
            document.getElementById('download-form').style.display='none';
            document.getElementById('download-progress').style.display='block';
            
            jQuery.post('<?php echo admin_url('admin-ajax.php'); ?>',{
                action:'request_download',
                license_id:currentLicenseId,
                domain:domain,
                nonce:'<?php echo wp_create_nonce('lm_nonce'); ?>'
            },function(response){
                if(response.success){
                    window.location.href=response.data.download_url;
                    setTimeout(function(){
                        closeModal();
                        showNotification('دانلود شروع شد','success');
                    },1000);
                }else{
                    document.getElementById('download-form').style.display='block';
                    document.getElementById('download-progress').style.display='none';
                    showNotification(response.data,'error');
                }
            });
        }
        
        function showNotification(message,type){
            var notification=document.createElement('div');
            notification.className='notification '+type;
            notification.textContent=message;
            document.body.appendChild(notification);
            notification.style.display='block';
            setTimeout(function(){
                notification.style.display='none';
                document.body.removeChild(notification);
            },3000);
        }
        
        // Close modal with ESC
        document.addEventListener('keyup',function(e){
            if(e.keyCode===27)closeModal();
        });
        
        // Enter key in domain input
        document.addEventListener('keypress',function(e){
            if(e.target.id==='domain-input'&&e.keyCode===13){
                confirmDownload();
            }
        });
        
        // Click outside modal to close
        document.getElementById('lm-modal').addEventListener('click',function(e){
            if(e.target===this)closeModal();
        });
        </script>
        <?php
    }
}