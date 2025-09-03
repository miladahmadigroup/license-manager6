<?php
/**
 * مدیریت CSS و JavaScript شرتکد لایسنس - نسخه اصلاح شده
 */

if (!defined('ABSPATH')) exit;

class License_Assets {
    
    /**
     * رندر CSS و JS
     */
    public function render($atts) {
        $this->render_css();
        $this->render_javascript($atts);
    }
    
    /**
     * CSS استایل‌ها
     */
    private function render_css() {
        ?>
        <style>
        .license-products-container { 
            max-width: 1200px; 
            margin: 20px auto; 
        }
        .license-guide { 
            background: #e7f3ff; 
            border: 1px solid #b3d9ff; 
            padding: 20px; 
            border-radius: 5px; 
            margin-bottom: 25px; 
        }
        .license-guide h4 { 
            margin: 0 0 15px 0; 
            color: #0056b3; 
        }
        .license-steps { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
            gap: 15px; 
        }
        .license-step { 
            background: white; 
            padding: 15px; 
            border-radius: 5px; 
        }
        .license-step h5 { 
            margin: 0 0 8px 0; 
            color: #0056b3; 
        }
        .license-step p { 
            margin: 0; 
            font-size: 14px; 
        }
        .license-empty { 
            text-align: center; 
            padding: 40px; 
            background: #f9f9f9; 
            border-radius: 8px; 
        }
        .license-table-container { 
            overflow-x: auto; 
        }
        .license-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 20px 0; 
        }
        .license-table th, .license-table td { 
            padding: 12px; 
            border: 1px solid #ddd; 
            text-align: right; 
        }
        .license-table th { 
            background: #f8f9fa; 
            font-weight: bold; 
        }
        .license-status.pending { 
            color: #ffc107; 
            font-weight: bold; 
        }
        .license-status.ready { 
            color: #17a2b8; 
            font-weight: bold; 
        }
        .license-status.active { 
            color: #28a745; 
            font-weight: bold; 
        }
        .license-not-set, .license-hidden { 
            color: #999; 
            font-style: italic; 
        }
        .license-key { 
            background: #f8f9fa; 
            padding: 5px 8px; 
            border-radius: 4px; 
            cursor: pointer; 
            transition: background 0.2s;
        }
        .license-key:hover { 
            background: #e9ecef; 
        }
        .license-button { 
            background: #28a745; 
            color: white; 
            border: none; 
            padding: 8px 16px; 
            border-radius: 4px; 
            cursor: pointer; 
            transition: background 0.2s;
        }
        .license-button:hover { 
            background: #218838; 
        }
        
        /* Modal Styles */
        .license-modal { 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: rgba(0,0,0,0.6); 
            z-index: 9999; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
        }
        .license-modal-content { 
            background: white; 
            border-radius: 8px; 
            max-width: 500px; 
            width: 90%; 
            max-height: 90vh;
            display: flex;
            flex-direction: column;
        }
        .license-modal-large { 
            max-width: 700px; 
        }
        .license-modal-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 20px; 
            border-bottom: 1px solid #eee; 
        }
        .license-close { 
            cursor: pointer; 
            font-size: 24px; 
            color: #999; 
            transition: color 0.2s;
        }
        .license-close:hover {
            color: #000;
        }
        .license-modal-body { 
            padding: 20px; 
            overflow-y: auto;
            flex-grow: 1;
        }
        .license-input { 
            width: 100%; 
            padding: 10px; 
            border: 1px solid #ddd; 
            border-radius: 4px; 
            margin: 10px 0; 
            box-sizing: border-box; 
            font-size: 16px;
        }
        .license-warning { 
            background: #fff3cd; 
            border: 1px solid #ffeaa7; 
            padding: 15px; 
            border-radius: 4px; 
            margin: 10px 0; 
        }
        .license-success { 
            background: #d4edda; 
            padding: 15px; 
            border-radius: 5px; 
            margin-bottom: 15px; 
        }
        .license-code-display { 
            margin: 15px 0; 
        }
        .license-copy-btn { 
            padding: 8px 16px; 
            background: #007cba; 
            color: white; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            transition: background 0.2s;
        }
        .license-copy-btn:hover {
            background: #005a87;
        }
        .license-files-container { 
            margin: 20px 0; 
        }
        .license-files-list { 
            display: grid; 
            gap: 10px; 
            margin: 15px 0; 
        }
        .license-file-item { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 15px; 
            background: #f8f9fa; 
            border: 1px solid #e9ecef; 
            border-radius: 5px; 
        }
        .license-file-info { 
            flex: 1; 
        }
        .license-file-name { 
            font-weight: bold; 
            color: #333; 
            margin-bottom: 5px; 
        }
        .license-file-size { 
            font-size: 12px; 
            color: #666; 
        }
        .license-file-download { 
            background: #28a745; 
            color: white; 
            border: none; 
            padding: 8px 16px; 
            border-radius: 4px; 
            cursor: pointer; 
            transition: background 0.2s;
        }
        .license-file-download:hover { 
            background: #218838; 
        }
        .license-next-steps { 
            background: #e7f3ff; 
            padding: 15px; 
            border-radius: 5px; 
        }
        .license-progress { 
            width: 100%; 
            height: 6px; 
            background: #eee; 
            border-radius: 3px; 
            overflow: hidden; 
            margin-top: 10px; 
        }
        .license-progress-bar { 
            height: 100%; 
            background: #007cba; 
            animation: license-loading 1.5s infinite; 
        }
        .license-modal-footer { 
            display: flex; 
            justify-content: flex-end; 
            gap: 10px; 
            padding: 20px; 
            border-top: 1px solid #eee; 
        }
        .license-btn-cancel { 
            padding: 8px 16px; 
            border: 1px solid #ddd; 
            background: white; 
            border-radius: 4px; 
            cursor: pointer; 
        }
        .license-btn-primary { 
            padding: 8px 16px; 
            background: #28a745; 
            color: white; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
        }
        .license-hidden { 
            display: none !important; 
        }
        
        /* Animations */
        @keyframes license-loading { 
            0%, 100% { transform: translateX(-100%); } 
            50% { transform: translateX(100%); } 
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .license-steps { 
                grid-template-columns: 1fr; 
            }
            .license-table { 
                font-size: 14px; 
            }
            .license-modal-content { 
                margin: 20px; 
                width: calc(100% - 40px); 
            }
            .license-file-item {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            .license-table th,
            .license-table td {
                padding: 8px;
                font-size: 12px;
            }
        }
        
        @media (max-width: 480px) {
            .license-modal-content {
                margin: 10px;
                width: calc(100% - 20px);
            }
            .license-table-container {
                font-size: 11px;
            }
        }
        </style>
        <?php
    }
    
/**
 * تنها بخش JavaScript از class-license-assets.php - اصلاح شده
 */
/**
 * JavaScript کدها - نسخه کامل بهبود یافته
 * جایگزین متد render_javascript در class-license-assets.php
 */
private function render_javascript($atts) {
    // تولید nonce مخصوص لایسنس منیجر
    $lm_nonce = wp_create_nonce('license_manager_nonce');
    ?>
    <script>
    // متغیرهای سراسری
    let currentLicenseId = null;
    let currentLicenseStep = 'domain';
    const LM_NONCE = '<?php echo $lm_nonce; ?>';
    
    /**
     * کپی کردن کلید لایسنس
     */
    function copyLicenseKey(key) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(key).then(function() {
                showNotification('کد لایسنس کپی شد!', 'success');
            });
        } else {
            var temp = document.createElement('textarea');
            document.body.appendChild(temp);
            temp.value = key;
            temp.select();
            document.execCommand('copy');
            document.body.removeChild(temp);
            showNotification('کد لایسنس کپی شد!', 'success');
        }
    }
    
    /**
     * شروع فرآیند لایسنس - بهبود یافته
     */
    function startLicenseProcess(id, name, hasDomain) {
        currentLicenseId = id;
        document.getElementById('license-modal-title').textContent = 'دانلود ' + name;
        
        if (hasDomain) {
            // اگر دامنه موجود است، ابتدا اطلاعات را بارگذاری کن
            showLicenseProgressStep();
            document.getElementById('license-modal').style.display = 'flex';
            
            // دریافت اطلاعات از سرور
            preloadLicenseData(function() {
                showLicenseFilesStep();
                currentLicenseStep = 'files';
            });
        } else {
            // اگر دامنه موجود نیست، مرحله ثبت دامنه
            showLicenseDomainStep();
            currentLicenseStep = 'domain';
            document.getElementById('license-modal').style.display = 'flex';
        }
    }
    
    /**
     * پیش‌بارگذاری اطلاعات لایسنس
     */
    function preloadLicenseData(callback) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '<?php echo admin_url('admin-ajax.php'); ?>');
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            // ذخیره اطلاعات در متغیرهای سراسری
                            window.currentLicenseData = response.data;
                            
                            // پر کردن کد لایسنس
                            document.getElementById('license-display-code').textContent = response.data.license_key;
                            
                            // نمایش فایل‌ها
                            displayFilesList(response.data.files);
                            
                            // فراخوانی callback
                            if (callback) callback();
                        } else {
                            showNotification(response.data, 'error');
                            closeLicenseModal();
                        }
                    } catch (e) {
                        showNotification('خطا در بارگذاری اطلاعات', 'error');
                        closeLicenseModal();
                    }
                } else {
                    showNotification('خطا در ارتباط با سرور', 'error');
                    closeLicenseModal();
                }
            }
        };
        
        xhr.send('action=lm_get_license_files&license_id=' + currentLicenseId + '&lm_nonce=' + LM_NONCE);
    }
    
    /**
     * نمایش مرحله ثبت دامنه
     */
    function showLicenseDomainStep() {
        document.getElementById('license-domain-step').classList.remove('license-hidden');
        document.getElementById('license-files-step').classList.add('license-hidden');
        document.getElementById('license-progress-step').classList.add('license-hidden');
        document.getElementById('license-action-btn').textContent = 'ثبت دامنه';
        document.getElementById('license-action-btn').style.display = 'inline-block';
        
        setTimeout(() => {
            document.getElementById('license-domain-input').focus();
        }, 100);
    }
    
    /**
     * نمایش مرحله فایل‌ها
     */
    function showLicenseFilesStep() {
        document.getElementById('license-domain-step').classList.add('license-hidden');
        document.getElementById('license-files-step').classList.remove('license-hidden');
        document.getElementById('license-progress-step').classList.add('license-hidden');
        document.getElementById('license-action-btn').style.display = 'none';
    }
    
    /**
     * نمایش مرحله پیشرفت
     */
    function showLicenseProgressStep() {
        document.getElementById('license-domain-step').classList.add('license-hidden');
        document.getElementById('license-files-step').classList.add('license-hidden');
        document.getElementById('license-progress-step').classList.remove('license-hidden');
        document.getElementById('license-action-btn').style.display = 'none';
    }
    
    /**
     * مدیریت اکشن‌های لایسنس
     */
    function handleLicenseAction() {
        if (currentLicenseStep === 'domain') {
            registerDomain();
        }
    }
    
    /**
     * ثبت دامنه
     */
    function registerDomain() {
        var domain = document.getElementById('license-domain-input').value.trim().toLowerCase();
        
        if (!domain || !/^[a-z0-9.-]+\.[a-z]{2,}$/i.test(domain)) {
            showNotification('دامنه نامعتبر است', 'error');
            return;
        }
        
        domain = domain.replace(/^https?:\/\//, '').replace(/^www\./, '');
        showLicenseProgressStep();
        
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '<?php echo admin_url('admin-ajax.php'); ?>');
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            // پس از ثبت موفقیت‌آمیز دامنه، اطلاعات را بارگذاری کن
                            preloadLicenseData(function() {
                                showLicenseFilesStep();
                                currentLicenseStep = 'files';
                                showNotification('دامنه با موفقیت ثبت شد', 'success');
                            });
                        } else {
                            showLicenseDomainStep();
                            showNotification(response.data, 'error');
                        }
                    } catch (e) {
                        showLicenseDomainStep();
                        showNotification('خطا در پردازش پاسخ سرور', 'error');
                    }
                } else {
                    showLicenseDomainStep();
                    showNotification('خطا در ارتباط با سرور', 'error');
                }
            }
        };
        
        xhr.send('action=lm_register_domain&license_id=' + currentLicenseId + '&domain=' + encodeURIComponent(domain) + '&lm_nonce=' + LM_NONCE);
    }
    
    /**
     * نمایش لیست فایل‌ها
     */
    function displayFilesList(files) {
        var container = document.getElementById('license-files-list');
        container.innerHTML = '';
        
        if (!files || files.length === 0) {
            container.innerHTML = '<p style="text-align: center; color: #999;">فایلی برای دانلود یافت نشد</p>';
            return;
        }
        
        if (files.length === 1) {
            var singleFileDiv = document.createElement('div');
            singleFileDiv.className = 'license-file-item';
            singleFileDiv.innerHTML = 
                '<div class="license-file-info">' +
                    '<div class="license-file-name">' + escapeHtml(files[0].name) + '</div>' +
                    '<div class="license-file-size">' + escapeHtml(files[0].size || 'نامشخص') + '</div>' +
                '</div>' +
                '<button class="license-file-download" onclick="downloadAllFiles()">دانلود فایل</button>';
            container.appendChild(singleFileDiv);
        } else {
            files.forEach(function(file, index) {
                var fileItem = document.createElement('div');
                fileItem.className = 'license-file-item';
                fileItem.innerHTML = 
                    '<div class="license-file-info">' +
                        '<div class="license-file-name">' + escapeHtml(file.name) + '</div>' +
                        '<div class="license-file-size">' + escapeHtml(file.size || 'نامشخص') + '</div>' +
                    '</div>' +
                    '<button class="license-file-download" onclick="downloadSingleFile(' + index + ', \'' + escapeHtml(file.name) + '\')">دانلود</button>';
                container.appendChild(fileItem);
            });
            
            var downloadAllDiv = document.createElement('div');
            downloadAllDiv.style.cssText = 'text-align: center; margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee;';
            downloadAllDiv.innerHTML = '<button class="license-file-download" onclick="downloadAllFiles()" style="background: #007cba;">دانلود همه فایل‌ها (ZIP)</button>';
            container.appendChild(downloadAllDiv);
        }
    }
    
    /**
     * دانلود تمام فایل‌ها
     */
    function downloadAllFiles() {
        performDownload('lm_download_file', {
            action: 'lm_download_file',
            license_id: currentLicenseId,
            lm_nonce: LM_NONCE
        }, 'دانلود شروع شد');
    }
    
    /**
     * دانلود فایل تکی
     */
    function downloadSingleFile(fileIndex, fileName) {
        performDownload('lm_download_single_file', {
            action: 'lm_download_single_file',
            license_id: currentLicenseId,
            file_index: fileIndex,
            lm_nonce: LM_NONCE
        }, 'دانلود "' + fileName + '" شروع شد');
    }
    
    /**
     * انجام دانلود - تابع مشترک
     */
    function performDownload(actionType, data, successMessage) {
        showLicenseProgressStep();
        
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '<?php echo admin_url('admin-ajax.php'); ?>');
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        // شروع دانلود
                        window.location.href = response.data.url;
                        
                        setTimeout(function() {
                            showLicenseFilesStep();
                            showNotification(successMessage, 'success');
                            
                            // علامت‌گذاری برای بروزرسانی جدول
                            window.licenseTableNeedsUpdate = true;
                        }, 1000);
                    } else {
                        showLicenseFilesStep();
                        showNotification(response.data, 'error');
                    }
                } catch (e) {
                    showLicenseFilesStep();
                    showNotification('خطا در شروع دانلود', 'error');
                }
            }
        };
        
        // تبدیل object به string
        var params = Object.keys(data).map(function(key) {
            return key + '=' + encodeURIComponent(data[key]);
        }).join('&');
        
        xhr.send(params);
    }
    
    /**
     * بستن Modal - بهبود یافته با بروزرسانی جدول
     */
    function closeLicenseModal() {
        document.getElementById('license-modal').style.display = 'none';
        document.getElementById('license-domain-input').value = '';
        document.getElementById('license-display-code').textContent = '';
        document.getElementById('license-files-list').innerHTML = '';
        
        // پاک کردن داده‌های موقت
        window.currentLicenseData = null;
        currentLicenseId = null;
        currentLicenseStep = 'domain';
        
        showLicenseDomainStep();
        
        // بروزرسانی جدول در صورت نیاز
        if (window.licenseTableNeedsUpdate) {
            refreshLicenseTable();
            window.licenseTableNeedsUpdate = false;
        }
    }
    
    /**
     * بروزرسانی جدول لایسنس‌ها
     */
    function refreshLicenseTable() {
        showNotification('در حال بروزرسانی...', 'info');
        
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '<?php echo admin_url('admin-ajax.php'); ?>');
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        // جایگزین کردن محتوای جدول
                        var tableContainer = document.querySelector('.license-table-container');
                        if (tableContainer) {
                            tableContainer.innerHTML = response.data.table_html;
                            showNotification('جدول به‌روزرسانی شد', 'success');
                        }
                    } else {
                        showNotification('خطا در بروزرسانی جدول', 'error');
                    }
                } catch (e) {
                    // در صورت خطا، صفحه را رفرش کن
                    location.reload();
                }
            }
        };
        
        xhr.send('action=lm_refresh_license_table&lm_nonce=' + LM_NONCE);
    }
    
    /**
     * نمایش نوتیفیکیشن
     */
    function showNotification(message, type) {
        var existingNotifs = document.querySelectorAll('.license-notification');
        existingNotifs.forEach(function(notif) {
            notif.remove();
        });
        
        var notification = document.createElement('div');
        notification.className = 'license-notification license-notification-' + type;
        notification.textContent = message;
        notification.style.cssText = 'position:fixed; top:20px; right:20px; padding:15px 20px; border-radius:4px; color:white; z-index:10001; font-weight:bold; max-width:300px; word-wrap:break-word;';
        
        if (type === 'success') {
            notification.style.background = '#28a745';
        } else if (type === 'error') {
            notification.style.background = '#dc3545';
        } else if (type === 'info') {
            notification.style.background = '#17a2b8';
        } else {
            notification.style.background = '#17a2b8';
        }
        
        document.body.appendChild(notification);
        
        setTimeout(function() {
            if (notification && notification.parentNode) {
                notification.remove();
            }
        }, 4000);
    }
    
    /**
     * Escape کردن HTML
     */
    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    <?php if ($atts['show_debug'] === 'yes' && defined('WP_DEBUG') && WP_DEBUG): ?>
    /**
     * ایجاد لایسنس تستی - با نام اکشن جدید
     */
    function createTestLicense() {
        if (confirm('ایجاد لایسنس تستی برای Debug؟')) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', '<?php echo admin_url('admin-ajax.php'); ?>');
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    if (xhr.status === 200) {
                        location.reload();
                    } else {
                        showNotification('خطا در ایجاد لایسنس تستی', 'error');
                    }
                }
            };
            xhr.send('action=lm_create_test_license&lm_nonce=' + LM_NONCE);
        }
    }
    <?php endif; ?>
    
    // Event Listeners
    document.addEventListener('DOMContentLoaded', function() {
        document.addEventListener('keyup', function(e) {
            if (e.key === 'Escape') {
                closeLicenseModal();
            }
        });
        
        var domainInput = document.getElementById('license-domain-input');
        if (domainInput) {
            domainInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    handleLicenseAction();
                }
            });
        }
        
        var modal = document.getElementById('license-modal');
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target.id === 'license-modal') {
                    closeLicenseModal();
                }
            });
        }
    });
    </script>
    <?php
}
}