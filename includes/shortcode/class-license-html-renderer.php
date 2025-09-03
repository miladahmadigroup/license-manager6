<?php
/**
 * رندر HTML شرتکد لایسنس
 */

if (!defined('ABSPATH')) exit;

class License_HTML_Renderer {
    
    /**
     * رندر HTML اصلی
     */
    public function render($atts, $licenses) {
        // دریافت مراحل از تنظیمات
        $default_steps = array(
            1 => array('title' => '1️⃣ دانلود و نصب', 'description' => 'قالب یا افزونه را دانلود و نصب کنید'),
            2 => array('title' => '2️⃣ دریافت کد لایسنس', 'description' => 'دامنه را وارد کنید تا کد لایسنس دریافت کنید'),
            3 => array('title' => '3️⃣ فعال‌سازی', 'description' => 'کد را در تنظیمات محصول وارد کنید')
        );
        $usage_steps = get_option('lm_usage_steps', $default_steps);
        
        $this->render_container_start($atts);
        
        if ($atts['show_guide'] === 'yes') {
            $this->render_guide($usage_steps);
        }
        
        if (empty($licenses)) {
            $this->render_empty_state($atts);
        } else {
            $this->render_licenses_table($licenses);
        }
        
        $this->render_modal();
        $this->render_container_end();
    }
    
    /**
     * شروع کانتینر
     */
    private function render_container_start($atts) {
        ?>
        <div class="license-products-container">
            <h3><?php echo esc_html($atts['title']); ?></h3>
        <?php
    }
    
    /**
     * راهنمای استفاده
     */
    private function render_guide($usage_steps) {
        ?>
        <div class="license-guide">
            <h4>نحوه استفاده:</h4>
            <div class="license-steps">
                <?php foreach ($usage_steps as $step): ?>
                <div class="license-step">
                    <h5><?php echo esc_html($step['title']); ?></h5>
                    <p><?php echo esc_html($step['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }
    
    /**
     * حالت خالی
     */
    private function render_empty_state($atts) {
        ?>
        <div class="license-empty">
            <p>شما هنوز محصول لایسنسی خریداری نکرده‌اید.</p>
            <?php if (function_exists('wc_get_page_permalink')): ?>
                <p><a href="<?php echo wc_get_page_permalink('shop'); ?>" class="button">مشاهده فروشگاه</a></p>
            <?php endif; ?>
            
            <?php if ($atts['show_debug'] === 'yes' && defined('WP_DEBUG') && WP_DEBUG): ?>
                <p><button onclick="createTestLicense()" class="button">ایجاد لایسنس تستی</button></p>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * جدول لایسنس‌ها
     */
    private function render_licenses_table($licenses) {
        ?>
        <div class="license-table-container">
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
                    <?php foreach ($licenses as $lic): 
                        $this->render_license_row($lic);
                    endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
    
    /**
     * ردیف لایسنس
     */
    private function render_license_row($lic) {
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
        <?php
    }
    
    /**
     * Modal برای انتخاب فایل
     */
    private function render_modal() {
        ?>
        <div id="license-modal" class="license-modal" style="display:none;">
            <div class="license-modal-content license-modal-large">
                <div class="license-modal-header">
                    <h3 id="license-modal-title">دانلود محصول</h3>
                    <span class="license-close" onclick="closeLicenseModal()">&times;</span>
                </div>
                <div class="license-modal-body">
                    <!-- مرحله ثبت دامنه -->
                    <div id="license-domain-step">
                        <p>دامنه سایت خود را وارد کنید:</p>
                        <input type="text" id="license-domain-input" placeholder="example.com" class="license-input">
                        <div class="license-warning">
                            <p><strong>⚠️ توجه:</strong></p>
                            <ul>
                                <li>پس از ثبت دامنه امکان تغییر وجود ندارد</li>
                                <li>هر لایسنس فقط روی یک دامنه کار می‌کند</li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- مرحله انتخاب فایل -->
                    <div id="license-files-step" class="license-hidden">
                        <div class="license-success">
                            <h4>✅ دامنه ثبت شد</h4>
                            <div class="license-code-display">
                                <label>کد لایسنس شما:</label>
                                <div style="display: flex; gap: 10px; margin: 10px 0;">
                                    <code id="license-display-code" style="flex: 1; padding: 10px; background: #f8f9fa; border-radius: 4px;"></code>
                                    <button onclick="copyLicenseKey(document.getElementById('license-display-code').textContent)" class="license-copy-btn">کپی</button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="license-files-container">
                            <h4>فایل‌های موجود برای دانلود:</h4>
                            <div id="license-files-list"></div>
                        </div>
                        
                        <div class="license-next-steps">
                            <h5>مراحل بعدی:</h5>
                            <ol>
                                <li>فایل مورد نظر را دانلود کنید</li>
                                <li>محصول را نصب کنید</li>
                                <li>کد لایسنس را در تنظیمات وارد کنید</li>
                            </ol>
                        </div>
                    </div>
                    
                    <!-- در حال دانلود -->
                    <div id="license-progress-step" class="license-hidden">
                        <p>در حال آماده‌سازی فایل...</p>
                        <div class="license-progress">
                            <div class="license-progress-bar"></div>
                        </div>
                    </div>
                </div>
                <div class="license-modal-footer">
                    <button onclick="closeLicenseModal()" class="license-btn-cancel">بستن</button>
                    <button id="license-action-btn" onclick="handleLicenseAction()" class="license-btn-primary">ادامه</button>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * پایان کانتینر
     */
    private function render_container_end() {
        ?>
        </div>
        <?php
    }
}