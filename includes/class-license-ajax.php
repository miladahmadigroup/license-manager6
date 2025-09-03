<?php
/**
 * مدیریت AJAX و دانلود فایل‌ها - نسخه کامل اصلاح شده
 */

if (!defined('ABSPATH')) exit;

class License_Manager_AJAX {
    
    public function __construct() {
        // AJAX handlers با نام‌های منحصر به فرد
        add_action('wp_ajax_lm_register_domain', array($this, 'ajax_register_domain'));
        add_action('wp_ajax_lm_download_file', array($this, 'ajax_download'));
        add_action('wp_ajax_lm_download_single_file', array($this, 'ajax_download_single_file'));
        add_action('wp_ajax_lm_get_license_files', array($this, 'ajax_get_license_files'));
        add_action('wp_ajax_lm_download_license_file', array($this, 'serve_file'));
        add_action('wp_ajax_lm_refresh_license_table', array($this, 'ajax_refresh_license_table'));

        
        // برای دسترسی عمومی (در صورت نیاز)
        add_action('wp_ajax_nopriv_lm_download_license_file', array($this, 'serve_file'));
        
        // Debug handlers
        if (defined('WP_DEBUG') && WP_DEBUG) {
            add_action('wp_ajax_lm_create_test_license', array($this, 'create_test_license'));
        }
    }
    /**
 * تشخیص پسوند از نوع MIME
 */
private function get_extension_from_mime($mime_type) {
    $mime_map = array(
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg', 
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
        'application/pdf' => 'pdf',
        'application/zip' => 'zip',
        'application/x-zip-compressed' => 'zip',
        'text/plain' => 'txt',
        'text/html' => 'html',
        'text/css' => 'css',
        'text/javascript' => 'js',
        'application/javascript' => 'js',
        'application/json' => 'json',
        'application/xml' => 'xml',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'audio/mp3' => 'mp3',
        'audio/mpeg' => 'mp3',
        'audio/wav' => 'wav'
    );
    
    return $mime_map[$mime_type] ?? null;
}
    /*=====================================*/
    public function ajax_refresh_license_table() {
    if (!wp_verify_nonce($_POST['lm_nonce'], 'license_manager_nonce')) {
        wp_send_json_error('کد امنیتی نامعتبر');
    }
    
    if (!is_user_logged_in()) {
        wp_send_json_error('ابتدا وارد شوید');
    }
    
    global $wpdb;
    $user_id = get_current_user_id();
    
    $licenses = $wpdb->get_results($wpdb->prepare("
        SELECT l.*, p.name, p.version 
        FROM {$wpdb->prefix}lm_licenses l
        LEFT JOIN {$wpdb->prefix}lm_products p ON l.product_id = p.id
        WHERE l.user_id = %d 
        ORDER BY l.created_at DESC
    ", $user_id));
    
    // رندر جدول جدید
    ob_start();
    $this->render_licenses_table($licenses);
    $table_html = ob_get_clean();
    
    wp_send_json_success(array(
        'table_html' => $table_html,
        'message' => 'جدول به‌روزرسانی شد'
    ));
}

/**
 * رندر جدول لایسنس‌ها برای AJAX
 */
private function render_licenses_table($licenses) {
    ?>
    <table class="license-table">
        <thead>
            <tr>
                <th>محصول</th>
                <th>وضعیت</th>
                <th>دامنه</th>
                <th>کد لایسنس</th>
                <th>عملیات</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($licenses)): ?>
                <tr>
                    <td colspan="5" style="text-align: center; padding: 20px;">
                        لایسنسی یافت نشد
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($licenses as $lic): 
                    $has_domain = !empty($lic->domain);
                    $downloaded = $lic->download_count > 0;
                ?>
                <tr>
                    <td>
                        <strong><?php echo esc_html($lic->name ? $lic->name : 'محصول حذف شده'); ?></strong>
                        <?php if ($lic->version): ?>
                            <br><small>v<?php echo esc_html($lic->version); ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$has_domain): ?>
                            <span class="license-status pending">⏳ آماده ثبت دامنه</span>
                        <?php elseif (!$downloaded): ?>
                            <span class="license-status ready">⚡ آماده فعال‌سازی</span>
                        <?php else: ?>
                            <span class="license-status active">✅ فعال</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php echo $lic->domain ? esc_html($lic->domain) : '<em class="license-not-set">ثبت نشده</em>'; ?>
                    </td>
                    <td>
                        <?php if ($has_domain): ?>
                            <code class="license-key" onclick="copyLicenseKey('<?php echo esc_attr($lic->license_key); ?>')" title="کلیک برای کپی">
                                <?php echo esc_html($lic->license_key); ?>
                            </code>
                        <?php else: ?>
                            <em class="license-hidden">پس از ثبت دامنه نمایش داده می‌شود</em>
                        <?php endif; ?>
                    </td>
                    <td>
                        <button onclick="startLicenseProcess(<?php echo $lic->id; ?>, '<?php echo esc_js($lic->name); ?>', <?php echo $has_domain ? 'true' : 'false'; ?>)" class="license-button">
                            <?php 
                            if (!$has_domain) {
                                echo '1. شروع';
                            } elseif ($downloaded) {
                                echo 'دانلود مجدد';
                            } else {
                                echo '2. دانلود';
                            }
                            ?>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <?php
}
/*============================================*/
    /**
     * ثبت دامنه
     */
    public function ajax_register_domain() {
        // بررسی nonce مخصوص لایسنس منیجر
        if (!wp_verify_nonce($_POST['lm_nonce'], 'license_manager_nonce')) {
            wp_send_json_error('کد امنیتی نامعتبر');
        }
        
        if (!is_user_logged_in()) {
            wp_send_json_error('ابتدا وارد شوید');
        }
        
        $license_id = intval($_POST['license_id']);
        $domain = strtolower(trim($_POST['domain']));
        $user_id = get_current_user_id();
        
        // اعتبارسنجی دامنه
        if (!$this->validate_domain($domain)) {
            wp_send_json_error('دامنه نامعتبر است');
        }
        
        // بررسی لایسنس
        $license = License_Manager_Database::get_license($license_id);
        
        if (!$license || $license->user_id != $user_id) {
            wp_send_json_error('لایسنس نامعتبر');
        }
        
        if ($license->status !== 'active') {
            wp_send_json_error('لایسنس غیرفعال است');
        }
        
        if (!empty($license->domain)) {
            wp_send_json_error('دامنه قبلاً ثبت شده: ' . $license->domain);
        }
        
        // بررسی تکراری نبودن دامنه
        global $wpdb;
        $existing_domain = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}lm_licenses 
             WHERE domain = %s AND product_id = %d AND id != %d AND status = 'active'",
            $domain, $license->product_id, $license_id
        ));
        
        if ($existing_domain) {
            wp_send_json_error('این دامنه قبلاً برای این محصول ثبت شده است');
        }
        
        // ثبت دامنه
        if (License_Manager_Database::update_license($license_id, array('domain' => $domain))) {
            License_Manager_Database::log_activity($license_id, 'domain_changed', null, $domain);
            
            wp_send_json_success(array(
                'license_key' => $license->license_key,
                'domain' => $domain,
                'message' => 'دامنه با موفقیت ثبت شد'
            ));
        } else {
            wp_send_json_error('خطا در ثبت دامنه. لطفاً مجدد تلاش کنید');
        }
    }
    
    /**
     * دریافت فایل‌های لایسنس
     */
    public function ajax_get_license_files() {
        if (!wp_verify_nonce($_POST['lm_nonce'], 'license_manager_nonce')) {
            wp_send_json_error('کد امنیتی نامعتبر');
        }
        
        if (!is_user_logged_in()) {
            wp_send_json_error('ابتدا وارد شوید');
        }
        
        $license_id = intval($_POST['license_id']);
        $user_id = get_current_user_id();
        
        $license = License_Manager_Database::get_license($license_id);
        
        if (!$license || $license->user_id != $user_id) {
            wp_send_json_error('لایسنس نامعتبر');
        }
        
        if ($license->status !== 'active') {
            wp_send_json_error('لایسنس غیرفعال است');
        }
        
        if (empty($license->domain)) {
            wp_send_json_error('ابتدا دامنه ثبت کنید');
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
            $file_size = 'نامشخص';
            
            if (filter_var($file_path, FILTER_VALIDATE_URL)) {
                // فایل URL است
                $file_size = 'فایل آنلاین';
            } elseif (file_exists($file_path)) {
                // فایل محلی
                $file_size = size_format(filesize($file_path));
            } else {
                // بررسی مسیرهای جایگزین
                $full_path = ABSPATH . ltrim($file_path, '/');
                if (file_exists($full_path)) {
                    $file_size = size_format(filesize($full_path));
                } else {
                    $upload_dir = wp_upload_dir();
                    $upload_path = $upload_dir['basedir'] . '/' . basename($file_path);
                    if (file_exists($upload_path)) {
                        $file_size = size_format(filesize($upload_path));
                    }
                }
            }
            
            $files[] = array(
                'name' => $download->get_name(),
                'size' => $file_size,
                'url' => $file_path
            );
        }
        
        if (empty($files)) {
            wp_send_json_error('فایلی برای دانلود یافت نشد');
        }
        
        wp_send_json_success(array(
            'license_key' => $license->license_key,
            'files' => $files
        ));
    }
    
    /**
     * درخواست دانلود کلی
     */
    public function ajax_download() {
        if (!wp_verify_nonce($_POST['lm_nonce'], 'license_manager_nonce')) {
            wp_send_json_error('کد امنیتی نامعتبر');
        }
        
        if (!is_user_logged_in()) {
            wp_send_json_error('ابتدا وارد شوید');
        }
        
        $license_id = intval($_POST['license_id']);
        $user_id = get_current_user_id();
        
        $license = License_Manager_Database::get_license($license_id);
        if (!$license || $license->user_id != $user_id || $license->status !== 'active') {
            wp_send_json_error('لایسنس نامعتبر');
        }
        
        // بررسی محدودیت دانلود - اصلاح شده
        if ($license->max_downloads != -1 && $license->download_count >= $license->max_downloads) {
            wp_send_json_error('حد مجاز دانلود تکمیل شده');
        }
        
        if (empty($license->domain)) {
            wp_send_json_error('ابتدا دامنه ثبت کنید');
        }
        
        // تولید nonce مخصوص دانلود
        $download_nonce = wp_create_nonce('download_file_' . $license_id . '_' . time());
        
        $url = add_query_arg(array(
            'action' => 'lm_download_license_file',
            'license_id' => $license_id,
            'download_nonce' => $download_nonce
        ), admin_url('admin-ajax.php'));
        
        // ذخیره nonce در transient برای 5 دقیقه
        set_transient('lm_download_' . $license_id, $download_nonce, 300);
        
        wp_send_json_success(array('url' => $url));
    }
    
    /**
     * دانلود فایل تکی
     */
    public function ajax_download_single_file() {
        if (!wp_verify_nonce($_POST['lm_nonce'], 'license_manager_nonce')) {
            wp_send_json_error('کد امنیتی نامعتبر');
        }
        
        if (!is_user_logged_in()) {
            wp_send_json_error('ابتدا وارد شوید');
        }
        
        $license_id = intval($_POST['license_id']);
        $file_index = intval($_POST['file_index']);
        $user_id = get_current_user_id();
        
        $license = License_Manager_Database::get_license($license_id);
        
        if (!$license || $license->user_id != $user_id) {
            wp_send_json_error('لایسنس نامعتبر');
        }
        
        if ($license->status !== 'active') {
            wp_send_json_error('لایسنس غیرفعال است');
        }
        
        // بررسی محدودیت دانلود - اصلاح شده
        if ($license->max_downloads != -1 && $license->download_count >= $license->max_downloads) {
            wp_send_json_error('حد مجاز دانلود تکمیل شده');
        }
        
        if (empty($license->domain)) {
            wp_send_json_error('ابتدا دامنه ثبت کنید');
        }
        
        // تولید nonce مخصوص دانلود
        $download_nonce = wp_create_nonce('download_single_' . $license_id . '_' . $file_index . '_' . time());
        
        $url = add_query_arg(array(
            'action' => 'lm_download_license_file',
            'license_id' => $license_id,
            'file_index' => $file_index,
            'download_nonce' => $download_nonce
        ), admin_url('admin-ajax.php'));
        
        // ذخیره nonce در transient
        set_transient('lm_download_single_' . $license_id . '_' . $file_index, $download_nonce, 300);
        
        wp_send_json_success(array('url' => $url));
    }
    
    /**
     * سرو فایل - با بررسی transient
     */
    public function serve_file() {
        $license_id = intval($_GET['license_id']);
        $download_nonce = $_GET['download_nonce'];
        $file_index = isset($_GET['file_index']) ? intval($_GET['file_index']) : null;
        
        // بررسی nonce از transient
        if ($file_index !== null) {
            $stored_nonce = get_transient('lm_download_single_' . $license_id . '_' . $file_index);
        } else {
            $stored_nonce = get_transient('lm_download_' . $license_id);
        }
        
        if (!$stored_nonce || $stored_nonce !== $download_nonce) {
            wp_die('دسترسی غیرمجاز - کد امنیتی منقضی یا نامعتبر');
        }
        
        // حذف nonce پس از استفاده (یکبار مصرف)
        if ($file_index !== null) {
            delete_transient('lm_download_single_' . $license_id . '_' . $file_index);
        } else {
            delete_transient('lm_download_' . $license_id);
        }
        
        if (!is_user_logged_in()) {
            wp_die('ابتدا وارد شوید');
        }
        
        $license = License_Manager_Database::get_license($license_id);
        
        if (!$license || $license->user_id != get_current_user_id()) {
            wp_die('لایسنس نامعتبر');
        }
        
        if ($license->status !== 'active' || empty($license->domain)) {
            wp_die('لایسنس غیرفعال یا دامنه ثبت نشده');
        }
        
        // بررسی محدودیت دانلود - اصلاح شده
        if ($license->max_downloads != -1 && $license->download_count >= $license->max_downloads) {
            wp_die('حد مجاز دانلود تکمیل شده');
        }
        
        $product = wc_get_product($license->wc_product_id);
        if (!$product || !$product->is_downloadable()) {
            wp_die('محصول قابل دانلود نیست');
        }
        
        $downloads = $product->get_downloads();
        if (empty($downloads)) {
            wp_die('فایلی یافت نشد');
        }
        
        // ثبت دانلود
        License_Manager_Database::log_download($license_id, $license->domain, array(
            'name' => count($downloads) == 1 ? reset($downloads)->get_name() : $product->get_name() . '.zip',
            'size' => 0
        ));
        
        // بررسی دانلود فایل خاص یا همه
        if ($file_index !== null && isset(array_values($downloads)[$file_index])) {
            // دانلود فایل خاص
            $this->serve_single_file(array_values($downloads)[$file_index]);
        } elseif (count($downloads) === 1) {
            // دانلود تک فایل
            $this->serve_single_file(reset($downloads));
        } else {
            // دانلود ZIP
            $this->serve_zip_file($downloads, $product->get_name());
        }
    }
    
    /**
     * ارسال فایل تکی - اصلاح شده برای URL ها
     */
    private function serve_single_file($download) {
        $file = $download->get_file();
        
        // بررسی اینکه فایل URL است یا مسیر فیزیکی
        if (filter_var($file, FILTER_VALIDATE_URL)) {
            // فایل URL است - ریدایرکت کن
            $this->serve_url_file($file, $download->get_name());
        } else {
            // فایل محلی است
            $this->serve_local_file($file, $download->get_name());
        }
    }
    
    /**
     * ارسال فایل محلی
     */
private function serve_local_file($file_path, $file_name) {
    // بررسی مسیر نسبی
    if (!file_exists($file_path)) {
        // اگر مسیر نسبی باشد، به ABSPATH اضافه کن
        $full_path = ABSPATH . ltrim($file_path, '/');
        if (file_exists($full_path)) {
            $file_path = $full_path;
        } else {
            // بررسی در uploads
            $upload_dir = wp_upload_dir();
            $upload_path = $upload_dir['basedir'] . '/' . basename($file_path);
            if (file_exists($upload_path)) {
                $file_path = $upload_path;
            } else {
                wp_die('فایل یافت نشد: ' . basename($file_path));
            }
        }
    }
    
    // اصلاح: تعیین نام فایل با پسوند صحیح
    $original_filename = basename($file_name);
    $actual_filename = basename($file_path);
    
    // اگر نام اصلی پسوند ندارد، پسوند فایل واقعی را اضافه کن
    if (!pathinfo($original_filename, PATHINFO_EXTENSION) && pathinfo($actual_filename, PATHINFO_EXTENSION)) {
        $extension = pathinfo($actual_filename, PATHINFO_EXTENSION);
        $name = $original_filename . '.' . $extension;
    } elseif (pathinfo($original_filename, PATHINFO_EXTENSION)) {
        // اگر نام اصلی پسوند دارد، همان را استفاده کن
        $name = $original_filename;
    } else {
        // در غیر این صورت، نام فایل واقعی را استفاده کن
        $name = $actual_filename;
    }
    
    $size = filesize($file_path);
    $mime_type = wp_check_filetype($file_path)['type'] ?: 'application/octet-stream';
    
    // Headers برای دانلود
    header('Content-Type: ' . $mime_type);
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . $size);
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // خواندن و ارسال فایل
    $handle = fopen($file_path, 'rb');
    if ($handle) {
        while (!feof($handle)) {
            echo fread($handle, 8192);
            if (ob_get_level()) {
                ob_flush();
            }
            flush();
        }
        fclose($handle);
    } else {
        wp_die('خطا در خواندن فایل');
    }
    exit;
}
    
    /**
     * ارسال فایل URL
     */
private function serve_url_file($url, $file_name) {
    // بررسی دسترسی به URL
    $response = wp_remote_head($url, array('timeout' => 10));
    
    if (is_wp_error($response)) {
        wp_die('خطا در دسترسی به فایل: ' . $response->get_error_message());
    }
    
    $status_code = wp_remote_retrieve_response_code($response);
    if ($status_code !== 200) {
        wp_die('فایل در دسترس نیست (کد خطا: ' . $status_code . ')');
    }
    
    // دریافت اطلاعات فایل
    $headers = wp_remote_retrieve_headers($response);
    $content_length = $headers['content-length'] ?? '';
    $content_type = $headers['content-type'] ?? 'application/octet-stream';
    
    // اصلاح: تعیین نام فایل با پسوند صحیح
    $original_filename = basename($file_name);
    $url_filename = basename(parse_url($url, PHP_URL_PATH));
    
    // اگر نام اصلی پسوند ندارد، پسوند از URL را اضافه کن
    if (!pathinfo($original_filename, PATHINFO_EXTENSION) && pathinfo($url_filename, PATHINFO_EXTENSION)) {
        $extension = pathinfo($url_filename, PATHINFO_EXTENSION);
        $name = $original_filename . '.' . $extension;
    } elseif (pathinfo($original_filename, PATHINFO_EXTENSION)) {
        // اگر نام اصلی پسوند دارد، همان را استفاده کن
        $name = $original_filename;
    } else {
        // در غیر این صورت، نام URL را استفاده کن
        $name = $url_filename ?: $original_filename;
    }
    
    // اگر هنوز پسوند نداریم، از content-type تشخیص بده
    if (!pathinfo($name, PATHINFO_EXTENSION)) {
        $extension = $this->get_extension_from_mime($content_type);
        if ($extension) {
            $name .= '.' . $extension;
        }
    }
    
    // Headers برای دانلود
    header('Content-Type: ' . $content_type);
    header('Content-Disposition: attachment; filename="' . $name . '"');
    if ($content_length) {
        header('Content-Length: ' . $content_length);
    }
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // دانلود و ارسال فایل
    $file_content = wp_remote_get($url, array(
        'timeout' => 60,
        'stream' => false
    ));
    
    if (is_wp_error($file_content)) {
        wp_die('خطا در دانلود فایل: ' . $file_content->get_error_message());
    }
    
    echo wp_remote_retrieve_body($file_content);
    exit;
}
    
    /**
     * ارسال ZIP چندین فایل - اصلاح شده برای URL ها
     */
    private function serve_zip_file($downloads, $product_name) {
        if (!class_exists('ZipArchive')) {
            wp_die('ZIP پشتیبانی نمی‌شود');
        }
        
        $zip = new ZipArchive();
        $filename = sanitize_file_name($product_name . '-' . date('Ymd-His') . '.zip');
        $upload_dir = wp_upload_dir();
        $filepath = $upload_dir['path'] . '/' . $filename;
        
        if ($zip->open($filepath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            wp_die('خطا در ایجاد فایل ZIP');
        }
        
        $count = 0;
        foreach ($downloads as $download) {
            $file = $download->get_file();
            $file_name = basename($download->get_name());
            
            if (filter_var($file, FILTER_VALIDATE_URL)) {
                // فایل URL است
                $file_content = wp_remote_get($file, array('timeout' => 30));
                
                if (!is_wp_error($file_content)) {
                    $zip->addFromString($file_name, wp_remote_retrieve_body($file_content));
                    $count++;
                }
            } else {
                // فایل محلی است
                if (file_exists($file)) {
                    $zip->addFile($file, $file_name);
                    $count++;
                } else {
                    // بررسی مسیرهای جایگزین
                    $full_path = ABSPATH . ltrim($file, '/');
                    if (file_exists($full_path)) {
                        $zip->addFile($full_path, $file_name);
                        $count++;
                    } else {
                        $upload_dir_base = wp_upload_dir();
                        $upload_path = $upload_dir_base['basedir'] . '/' . basename($file);
                        if (file_exists($upload_path)) {
                            $zip->addFile($upload_path, $file_name);
                            $count++;
                        }
                    }
                }
            }
        }
        
        $zip->close();
        
        if ($count === 0) {
            if (file_exists($filepath)) {
                unlink($filepath);
            }
            wp_die('فایل معتبری یافت نشد');
        }
        
        // Headers برای دانلود ZIP
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        readfile($filepath);
        
        // حذف فایل موقت
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        exit;
    }
    
    /**
     * ایجاد لایسنس تستی (Debug)
     */
    public function create_test_license() {
        if (!defined('WP_DEBUG') || !WP_DEBUG) {
            wp_send_json_error('فقط در حالت debug');
        }
        
        if (!wp_verify_nonce($_POST['lm_nonce'], 'license_manager_nonce')) {
            wp_send_json_error('کد امنیتی نامعتبر');
        }
        
        if (!is_user_logged_in()) {
            wp_send_json_error('ابتدا وارد شوید');
        }
        
        global $wpdb;
        $user_id = get_current_user_id();
        
        // ایجاد محصول تستی
        $test_product = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}lm_products WHERE name = 'محصول تستی - Debug'");
        
        if (!$test_product) {
            $wpdb->insert($wpdb->prefix . 'lm_products', array(
                'name' => 'محصول تستی - Debug',
                'version' => '1.0.0',
                'price' => 0,
                'max_downloads' => -1, // بی‌نهایت
                'license_duration' => null,
                'status' => 'active'
            ));
            $product_id = $wpdb->insert_id;
        } else {
            $product_id = $test_product->id;
        }
        
        // ایجاد لایسنس تستی
        $license_id = License_Manager_Database::create_license(array(
            'user_id' => $user_id,
            'product_id' => $product_id,
            'max_downloads' => -1, // بی‌نهایت
            'status' => 'active',
            'license_key' => 'TEST-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 12))
        ));
        
        if ($license_id) {
            wp_send_json_success('لایسنس تستی ایجاد شد با ID: ' . $license_id);
        } else {
            wp_send_json_error('خطا در ایجاد لایسنس تستی');
        }
    }
    
    /**
     * اعتبارسنجی دامنه
     */
    private function validate_domain($domain) {
        // حذف پروتکل و www
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = preg_replace('#^www\.#', '', $domain);
        $domain = rtrim($domain, '/');
        
        // بررسی فرمت دامنه
        if (!preg_match('/^[a-z0-9][a-z0-9\-]{0,61}[a-z0-9]?\.[a-z]{2,}$/i', $domain)) {
            return false;
        }
        
        // بررسی طول
        if (strlen($domain) > 253) {
            return false;
        }
        
        // بررسی IP (نباید IP باشد)
        if (filter_var($domain, FILTER_VALIDATE_IP)) {
            return false;
        }
        
        // بررسی دامنه‌های محلی
        $local_domains = array('localhost', '127.0.0.1', '::1');
        if (in_array($domain, $local_domains)) {
            return false;
        }
        
        return true;
    }
}