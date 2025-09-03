<?php
/**
 * صفحات مدیریت افزونه
 */

if (!defined('ABSPATH')) {
    exit;
}

class License_Manager_Admin_Pages {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menus'));
        add_action('admin_init', array($this, 'handle_admin_actions'));
    }
    
    /**
     * افزودن منوهای مدیریت
     */
    public function add_admin_menus() {
        add_menu_page(
            __('مدیریت لایسنس', 'license-manager'),
            __('مدیریت لایسنس', 'license-manager'),
            'manage_options',
            'license-manager',
            array($this, 'dashboard_page'),
            'dashicons-admin-network',
            30
        );
        
        add_submenu_page(
            'license-manager',
            __('لایسنس‌ها', 'license-manager'),
            __('لایسنس‌ها', 'license-manager'),
            'manage_options',
            'license-manager-licenses',
            array($this, 'licenses_page')
        );
        
        add_submenu_page(
            'license-manager',
            __('محصولات لایسنسی', 'license-manager'),
            __('محصولات', 'license-manager'),
            'manage_options',
            'license-manager-products',
            array($this, 'products_page')
        );
        
        add_submenu_page(
            'license-manager',
            __('گزارشات', 'license-manager'),
            __('گزارشات', 'license-manager'),
            'manage_options',
            'license-manager-reports',
            array($this, 'reports_page')
        );
        
        add_submenu_page(
            'license-manager',
            __('تنظیمات', 'license-manager'),
            __('تنظیمات', 'license-manager'),
            'manage_options',
            'license-manager-settings',
            array($this, 'settings_page')
        );
    }
    
    /**
     * مدیریت اکشن‌های ادمین
     */
    public function handle_admin_actions() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // ایجاد لایسنس دستی
        if (isset($_POST['create_manual_license']) && wp_verify_nonce($_POST['_wpnonce'], 'create_manual_license')) {
            $this->handle_create_manual_license();
        }
        
        // بروزرسانی وضعیت لایسنس
        if (isset($_GET['action']) && $_GET['action'] === 'toggle_license_status' && isset($_GET['license_id'])) {
            $this->handle_toggle_license_status();
        }
        
        // حذف لایسنس
        if (isset($_GET['action']) && $_GET['action'] === 'delete_license' && isset($_GET['license_id'])) {
            $this->handle_delete_license();
        }
        
        // پاک‌سازی لایسنس‌های منقضی
        if (isset($_POST['cleanup_expired']) && wp_verify_nonce($_POST['_wpnonce'], 'cleanup_expired')) {
            $this->handle_cleanup_expired();
        }
    }
    
    /**
     * صفحه داشبورد
     */
    public function dashboard_page() {
        $stats = License_Manager_Database::get_stats();
        ?>
        <div class="wrap">
            <h1><?php _e('داشبورد مدیریت لایسنس', 'license-manager'); ?></h1>
            
            <div class="lm-dashboard-widgets">
                <div class="lm-widget">
                    <h3><?php _e('آمار کلی', 'license-manager'); ?></h3>
                    <div class="lm-stats-grid">
                        <div class="lm-stat-item">
                            <span class="lm-stat-number"><?php echo number_format($stats['total_licenses']); ?></span>
                            <span class="lm-stat-label"><?php _e('کل لایسنس‌ها', 'license-manager'); ?></span>
                        </div>
                        <div class="lm-stat-item">
                            <span class="lm-stat-number"><?php echo number_format($stats['active_licenses']); ?></span>
                            <span class="lm-stat-label"><?php _e('لایسنس‌های فعال', 'license-manager'); ?></span>
                        </div>
                        <div class="lm-stat-item">
                            <span class="lm-stat-number"><?php echo number_format($stats['total_downloads']); ?></span>
                            <span class="lm-stat-label"><?php _e('کل دانلودها', 'license-manager'); ?></span>
                        </div>
                        <div class="lm-stat-item">
                            <span class="lm-stat-number"><?php echo number_format($stats['downloads_today']); ?></span>
                            <span class="lm-stat-label"><?php _e('دانلود امروز', 'license-manager'); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="lm-widget">
                    <h3><?php _e('اقدامات سریع', 'license-manager'); ?></h3>
                    <div class="lm-quick-actions">
                        <a href="<?php echo admin_url('admin.php?page=license-manager-licenses&action=create'); ?>" class="button button-primary">
                            <?php _e('ایجاد لایسنس جدید', 'license-manager'); ?>
                        </a>
                        <form method="post" style="display: inline-block;">
                            <?php wp_nonce_field('cleanup_expired'); ?>
                            <input type="submit" name="cleanup_expired" class="button button-secondary" 
                                   value="<?php _e('پاک‌سازی لایسنس‌های منقضی', 'license-manager'); ?>" 
                                   onclick="return confirm('<?php _e('آیا مطمئن هستید؟', 'license-manager'); ?>');">
                        </form>
                    </div>
                </div>
                
                <div class="lm-widget">
                    <h3><?php _e('لایسنس‌های اخیر', 'license-manager'); ?></h3>
                    <?php $this->show_recent_licenses(); ?>
                </div>
            </div>
        </div>
        
        <style>
        .lm-dashboard-widgets {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .lm-widget {
            background: white;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            padding: 20px;
        }
        .lm-widget h3 {
            margin-top: 0;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        .lm-stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        .lm-stat-item {
            text-align: center;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 4px;
        }
        .lm-stat-number {
            display: block;
            font-size: 28px;
            font-weight: bold;
            color: #0073aa;
        }
        .lm-stat-label {
            display: block;
            margin-top: 5px;
            color: #666;
        }
        .lm-quick-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        </style>
        <?php
    }
    
    /**
     * صفحه لایسنس‌ها
     */
    public function licenses_page() {
        global $wpdb;
        
        // دریافت پارامترهای URL
        $action = $_GET['action'] ?? '';
        $paged = max(1, intval($_GET['paged'] ?? 1));
        $per_page = 20;
        $offset = ($paged - 1) * $per_page;
        
        if ($action === 'create') {
            $this->show_create_license_form();
            return;
        }
        
        // فیلترها
        $search = sanitize_text_field($_GET['search'] ?? '');
        $status_filter = sanitize_text_field($_GET['status'] ?? '');
        
        $where_conditions = array('1=1');
        $where_values = array();
        
        if ($search) {
            $where_conditions[] = "(l.license_key LIKE %s OR p.name LIKE %s OR u.user_email LIKE %s OR l.domain LIKE %s)";
            $search_term = '%' . $wpdb->esc_like($search) . '%';
            $where_values = array_merge($where_values, array($search_term, $search_term, $search_term, $search_term));
        }
        
        if ($status_filter) {
            $where_conditions[] = "l.status = %s";
            $where_values[] = $status_filter;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        // شمارش کل
        $total_query = "
            SELECT COUNT(*)
            FROM {$wpdb->prefix}lm_licenses l
            LEFT JOIN {$wpdb->prefix}lm_products p ON l.product_id = p.id
            LEFT JOIN {$wpdb->users} u ON l.user_id = u.ID
            WHERE {$where_clause}
        ";
        
        if ($where_values) {
            $total = $wpdb->get_var($wpdb->prepare($total_query, $where_values));
        } else {
            $total = $wpdb->get_var($total_query);
        }
        
        // دریافت داده‌ها
        $data_query = "
            SELECT l.*, p.name as product_name, p.version, u.user_email, u.display_name
            FROM {$wpdb->prefix}lm_licenses l
            LEFT JOIN {$wpdb->prefix}lm_products p ON l.product_id = p.id
            LEFT JOIN {$wpdb->users} u ON l.user_id = u.ID
            WHERE {$where_clause}
            ORDER BY l.created_at DESC
            LIMIT %d OFFSET %d
        ";
        
        $query_values = array_merge($where_values, array($per_page, $offset));
        $licenses = $wpdb->get_results($wpdb->prepare($data_query, $query_values));
        
        ?>
        <div class="wrap">
            <h1>
                <?php _e('مدیریت لایسنس‌ها', 'license-manager'); ?>
                <a href="<?php echo admin_url('admin.php?page=license-manager-licenses&action=create'); ?>" class="page-title-action">
                    <?php _e('افزودن لایسنس', 'license-manager'); ?>
                </a>
            </h1>
            
            <!-- فیلترها -->
            <div class="tablenav top">
                <form method="get" style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
                    <input type="hidden" name="page" value="license-manager-licenses">
                    
                    <input type="text" name="search" placeholder="<?php _e('جستجو...', 'license-manager'); ?>" 
                           value="<?php echo esc_attr($search); ?>" style="width: 200px;">
                    
                    <select name="status">
                        <option value=""><?php _e('همه وضعیت‌ها', 'license-manager'); ?></option>
                        <option value="active" <?php selected($status_filter, 'active'); ?>><?php _e('فعال', 'license-manager'); ?></option>
                        <option value="inactive" <?php selected($status_filter, 'inactive'); ?>><?php _e('غیرفعال', 'license-manager'); ?></option>
                        <option value="expired" <?php selected($status_filter, 'expired'); ?>><?php _e('منقضی', 'license-manager'); ?></option>
                    </select>
                    
                    <input type="submit" class="button" value="<?php _e('فیلتر', 'license-manager'); ?>">
                    
                    <?php if ($search || $status_filter): ?>
                        <a href="<?php echo admin_url('admin.php?page=license-manager-licenses'); ?>" class="button">
                            <?php _e('پاک کردن فیلتر', 'license-manager'); ?>
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('کلید لایسنس', 'license-manager'); ?></th>
                        <th><?php _e('کاربر', 'license-manager'); ?></th>
                        <th><?php _e('محصول', 'license-manager'); ?></th>
                        <th><?php _e('دامنه', 'license-manager'); ?></th>
                        <th><?php _e('دانلود', 'license-manager'); ?></th>
                        <th><?php _e('وضعیت', 'license-manager'); ?></th>
                        <th><?php _e('تاریخ ایجاد', 'license-manager'); ?></th>
                        <th><?php _e('عملیات', 'license-manager'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($licenses)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 20px;">
                                <?php _e('لایسنسی یافت نشد', 'license-manager'); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($licenses as $license): ?>
                        <tr>
                            <td>
                                <code><?php echo esc_html($license->license_key); ?></code>
                                <?php if ($license->order_id): ?>
                                    <br><small><a href="<?php echo admin_url('post.php?post=' . $license->order_id . '&action=edit'); ?>">
                                        <?php printf(__('سفارش #%d', 'license-manager'), $license->order_id); ?>
                                    </a></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($license->user_email): ?>
                                    <a href="<?php echo admin_url('user-edit.php?user_id=' . $license->user_id); ?>">
                                        <?php echo esc_html($license->display_name ?: $license->user_email); ?>
                                    </a>
                                    <br><small><?php echo esc_html($license->user_email); ?></small>
                                <?php else: ?>
                                    <em><?php _e('کاربر حذف شده', 'license-manager'); ?></em>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo esc_html($license->product_name ?: __('محصول حذف شده', 'license-manager')); ?>
                                <?php if ($license->version): ?>
                                    <br><small>v<?php echo esc_html($license->version); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo $license->domain ? esc_html($license->domain) : '<em>' . __('تعیین نشده', 'license-manager') . '</em>'; ?>
                            </td>
                            <td>
                                <?php echo $license->download_count . '/' . $license->max_downloads; ?>
                                <?php if ($license->download_count >= $license->max_downloads): ?>
                                    <span style="color: red;">✗</span>
                                <?php else: ?>
                                    <span style="color: green;">✓</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                switch ($license->status) {
                                    case 'active':
                                        echo '<span style="color: green;">' . __('فعال', 'license-manager') . '</span>';
                                        break;
                                    case 'inactive':
                                        echo '<span style="color: red;">' . __('غیرفعال', 'license-manager') . '</span>';
                                        break;
                                    case 'expired':
                                        echo '<span style="color: orange;">' . __('منقضی', 'license-manager') . '</span>';
                                        break;
                                }
                                
                                if ($license->expires_at) {
                                    $expires_date = date_i18n('Y/m/d', strtotime($license->expires_at));
                                    echo '<br><small>' . sprintf(__('انقضا: %s', 'license-manager'), $expires_date) . '</small>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php echo date_i18n('Y/m/d H:i', strtotime($license->created_at)); ?>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <span class="edit">
                                        <a href="#" onclick="editLicense(<?php echo $license->id; ?>)"><?php _e('ویرایش', 'license-manager'); ?></a> |
                                    </span>
                                    <span class="toggle">
                                        <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=license-manager-licenses&action=toggle_license_status&license_id=' . $license->id), 'toggle_license_' . $license->id); ?>">
                                            <?php echo $license->status === 'active' ? __('غیرفعال', 'license-manager') : __('فعال', 'license-manager'); ?>
                                        </a> |
                                    </span>
                                    <span class="delete">
                                        <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=license-manager-licenses&action=delete_license&license_id=' . $license->id), 'delete_license_' . $license->id); ?>" 
                                           style="color: red;" 
                                           onclick="return confirm('<?php _e('آیا مطمئن هستید؟', 'license-manager'); ?>')">
                                            <?php _e('حذف', 'license-manager'); ?>
                                        </a>
                                    </span>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <?php if ($total > $per_page): ?>
                <div class="tablenav bottom">
                    <?php
                    $total_pages = ceil($total / $per_page);
                    $pagination_args = array(
                        'base' => add_query_arg('paged', '%#%'),
                        'format' => '',
                        'prev_text' => __('&laquo; قبلی'),
                        'next_text' => __('بعدی &raquo;'),
                        'current' => $paged,
                        'total' => $total_pages
                    );
                    echo '<div class="alignleft">' . paginate_links($pagination_args) . '</div>';
                    ?>
                    <div class="alignright">
                        <span class="displaying-num">
                            <?php printf(__('نمایش %1$d تا %2$d از %3$d مورد', 'license-manager'), 
                                ($offset + 1), 
                                min($offset + $per_page, $total), 
                                $total
                            ); ?>
                        </span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <script>
        function editLicense(licenseId) {
            // می‌توان یک modal یا صفحه جداگانه برای ویرایش ایجاد کرد
            alert('ویرایش لایسنس #' + licenseId + ' - این قابلیت در نسخه آینده اضافه خواهد شد');
        }
        </script>
        <?php
    }
    
    /**
     * فرم ایجاد لایسنس دستی
     */
    private function show_create_license_form() {
        global $wpdb;
        
        $users = get_users(array('fields' => array('ID', 'user_email', 'display_name')));
        $products = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}lm_products WHERE status = 'active'");
        
        ?>
        <div class="wrap">
            <h1><?php _e('ایجاد لایسنس جدید', 'license-manager'); ?></h1>
            
            <form method="post" action="<?php echo admin_url('admin.php?page=license-manager-licenses'); ?>">
                <?php wp_nonce_field('create_manual_license'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="user_id"><?php _e('کاربر', 'license-manager'); ?></label>
                        </th>
                        <td>
                            <select id="user_id" name="user_id" required style="width: 300px;">
                                <option value=""><?php _e('انتخاب کاربر', 'license-manager'); ?></option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user->ID; ?>">
                                        <?php echo esc_html($user->display_name . ' (' . $user->user_email . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="product_id"><?php _e('محصول', 'license-manager'); ?></label>
                        </th>
                        <td>
                            <select id="product_id" name="product_id" required style="width: 300px;">
                                <option value=""><?php _e('انتخاب محصول', 'license-manager'); ?></option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?php echo $product->id; ?>" data-max-downloads="<?php echo $product->max_downloads; ?>">
                                        <?php echo esc_html($product->name . ($product->version ? ' v' . $product->version : '')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="domain"><?php _e('دامنه (اختیاری)', 'license-manager'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="domain" name="domain" class="regular-text" placeholder="example.com">
                            <p class="description"><?php _e('می‌توانید دامنه را خالی بگذارید تا کاربر هنگام اولین دانلود تعیین کند', 'license-manager'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="max_downloads"><?php _e('حداکثر دانلود', 'license-manager'); ?></label>
                        </th>
                        <td>
                            <input type="number" id="max_downloads" name="max_downloads" value="1" min="1" max="10" class="small-text">
                            <p class="description"><?php _e('تعداد دفعات مجاز برای دانلود', 'license-manager'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="license_duration"><?php _e('مدت اعتبار (روز)', 'license-manager'); ?></label>
                        </th>
                        <td>
                            <input type="number" id="license_duration" name="license_duration" class="small-text" placeholder="365">
                            <p class="description"><?php _e('خالی = بی‌نهایت', 'license-manager'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="license_key"><?php _e('کلید لایسنس (اختیاری)', 'license-manager'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="license_key" name="license_key" class="regular-text" maxlength="64">
                            <button type="button" id="generate_key" class="button"><?php _e('تولید خودکار', 'license-manager'); ?></button>
                            <p class="description"><?php _e('خالی = تولید خودکار', 'license-manager'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(__('ایجاد لایسنس', 'license-manager'), 'primary', 'create_manual_license'); ?>
                
                <a href="<?php echo admin_url('admin.php?page=license-manager-licenses'); ?>" class="button button-secondary">
                    <?php _e('بازگشت', 'license-manager'); ?>
                </a>
            </form>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            // تولید خودکار کلید لایسنس
            $('#generate_key').click(function() {
                var key = '';
                var chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
                for (var i = 0; i < 4; i++) {
                    if (i > 0) key += '-';
                    for (var j = 0; j < 4; j++) {
                        key += chars.charAt(Math.floor(Math.random() * chars.length));
                    }
                }
                $('#license_key').val(key);
            });
            
            // بروزرسانی حداکثر دانلود بر اساس محصول انتخاب شده
            $('#product_id').change(function() {
                var maxDownloads = $(this).find(':selected').data('max-downloads');
                if (maxDownloads) {
                    $('#max_downloads').val(maxDownloads);
                }
            });
        });
        </script>
        <?php
    }
    
    /**
     * صفحه محصولات
     */
    public function products_page() {
        global $wpdb;
        
        $products = $wpdb->get_results("
            SELECT p.*, 
                   COUNT(l.id) as license_count,
                   SUM(CASE WHEN l.status = 'active' THEN 1 ELSE 0 END) as active_licenses
            FROM {$wpdb->prefix}lm_products p
            LEFT JOIN {$wpdb->prefix}lm_licenses l ON p.id = l.product_id
            GROUP BY p.id
            ORDER BY p.created_at DESC
        ");
        
        ?>
        <div class="wrap">
            <h1><?php _e('محصولات لایسنسی', 'license-manager'); ?></h1>
            
            <p><?php _e('محصولات لایسنسی از طریق تنظیمات محصولات WooCommerce مدیریت می‌شوند. در اینجا فهرست محصولاتی که دارای لایسنس هستند را مشاهده می‌کنید.', 'license-manager'); ?></p>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('نام محصول', 'license-manager'); ?></th>
                        <th><?php _e('نسخه', 'license-manager'); ?></th>
                        <th><?php _e('قیمت', 'license-manager'); ?></th>
                        <th><?php _e('حد مجاز دانلود', 'license-manager'); ?></th>
                        <th><?php _e('مدت اعتبار', 'license-manager'); ?></th>
                        <th><?php _e('تعداد لایسنس', 'license-manager'); ?></th>
                        <th><?php _e('وضعیت', 'license-manager'); ?></th>
                        <th><?php _e('عملیات', 'license-manager'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 20px;">
                                <?php _e('محصول لایسنسی یافت نشد', 'license-manager'); ?>
                                <br><br>
                                <a href="<?php echo admin_url('edit.php?post_type=product'); ?>" class="button button-primary">
                                    <?php _e('مدیریت محصولات WooCommerce', 'license-manager'); ?>
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html($product->name); ?></strong>
                                <?php if ($product->wc_product_id): ?>
                                    <br><small>
                                        <a href="<?php echo admin_url('post.php?post=' . $product->wc_product_id . '&action=edit'); ?>">
                                            <?php _e('ویرایش در WooCommerce', 'license-manager'); ?>
                                        </a>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $product->version ? 'v' . esc_html($product->version) : '-'; ?></td>
                            <td>
                                <?php 
                                if ($product->price) {
                                    echo wc_price($product->price);
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td><?php echo $product->max_downloads; ?></td>
                            <td>
                                <?php 
                                if ($product->license_duration) {
                                    printf(__('%d روز', 'license-manager'), $product->license_duration);
                                } else {
                                    _e('بی‌نهایت', 'license-manager');
                                }
                                ?>
                            </td>
                            <td>
                                <?php echo $product->license_count; ?> 
                                (<?php echo $product->active_licenses; ?> <?php _e('فعال', 'license-manager'); ?>)
                            </td>
                            <td>
                                <?php echo $product->status === 'active' ? 
                                    '<span style="color: green;">' . __('فعال', 'license-manager') . '</span>' : 
                                    '<span style="color: red;">' . __('غیرفعال', 'license-manager') . '</span>'; ?>
                            </td>
                            <td>
                                <a href="<?php echo admin_url('admin.php?page=license-manager-licenses&product_id=' . $product->id); ?>" class="button button-small">
                                    <?php _e('مشاهده لایسنس‌ها', 'license-manager'); ?>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
    
    /**
     * صفحه گزارشات
     */
    public function reports_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('گزارشات', 'license-manager'); ?></h1>
            <p><?php _e('گزارشات تفصیلی در نسخه‌های آینده اضافه خواهد شد.', 'license-manager'); ?></p>
        </div>
        <?php
    }
    
    /**
     * صفحه تنظیمات
     */

public function settings_page() {
    // ذخیره تنظیمات
    if (isset($_POST['save_settings'])) {
        check_admin_referer('lm_settings_nonce');
        
        $steps = array();
        for ($i = 1; $i <= 3; $i++) {
            if (isset($_POST['step_' . $i . '_title']) && isset($_POST['step_' . $i . '_desc'])) {
                $steps[$i] = array(
                    'title' => sanitize_text_field($_POST['step_' . $i . '_title']),
                    'description' => sanitize_textarea_field($_POST['step_' . $i . '_desc'])
                );
            }
        }
        
        update_option('lm_usage_steps', $steps);
        
        echo '<div class="notice notice-success"><p>تنظیمات ذخیره شد.</p></div>';
    }
    
    // دریافت تنظیمات فعلی
    $default_steps = array(
        1 => array(
            'title' => '1️⃣ دانلود و نصب',
            'description' => 'قالب یا افزونه را دانلود و نصب کنید'
        ),
        2 => array(
            'title' => '2️⃣ دریافت کد لایسنس',
            'description' => 'دامنه را وارد کنید تا کد لایسنس از سایت ما دریافت کنید'
        ),
        3 => array(
            'title' => '3️⃣ فعال‌سازی',
            'description' => 'کد را در بخش تنظیمات لایسنس محصول وارد کنید'
        )
    );
    
    $saved_steps = get_option('lm_usage_steps', $default_steps);
    ?>
    <div class="wrap">
        <h1><?php _e('تنظیمات مدیریت لایسنس', 'license-manager'); ?></h1>
        
        <form method="post">
            <?php wp_nonce_field('lm_settings_nonce'); ?>
            
            <h2>مراحل نحوه استفاده</h2>
            <p>این مراحل در شرتکد و صفحات مختلف نمایش داده می‌شوند:</p>
            
            <table class="form-table">
                <?php for ($i = 1; $i <= 3; $i++): ?>
                <tr>
                    <th scope="row">
                        <label for="step_<?php echo $i; ?>_title">مرحله <?php echo $i; ?></label>
                    </th>
                    <td>
                        <input type="text" 
                               id="step_<?php echo $i; ?>_title" 
                               name="step_<?php echo $i; ?>_title" 
                               value="<?php echo esc_attr($saved_steps[$i]['title']); ?>" 
                               class="regular-text" 
                               placeholder="عنوان مرحله">
                        <br><br>
                        <textarea name="step_<?php echo $i; ?>_desc" 
                                  rows="3" 
                                  cols="50" 
                                  placeholder="توضیحات مرحله"><?php echo esc_textarea($saved_steps[$i]['description']); ?></textarea>
                    </td>
                </tr>
                <?php endfor; ?>
            </table>
            
            <?php submit_button('ذخیره تنظیمات', 'primary', 'save_settings'); ?>
        </form>
        
        <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 5px;">
            <h3>پیش‌نمایش:</h3>
            <div class="license-steps-preview">
                <?php foreach ($saved_steps as $step): ?>
                <div style="background: white; padding: 15px; margin: 10px 0; border-radius: 5px; border: 1px solid #ddd;">
                    <h5 style="margin: 0 0 8px 0; color: #0056b3;"><?php echo esc_html($step['title']); ?></h5>
                    <p style="margin: 0; font-size: 14px;"><?php echo esc_html($step['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
}
    
    /**
     * نمایش لایسنس‌های اخیر در داشبورد
     */
    private function show_recent_licenses() {
        global $wpdb;
        
        $recent_licenses = $wpdb->get_results("
            SELECT l.*, p.name as product_name, u.user_email
            FROM {$wpdb->prefix}lm_licenses l
            LEFT JOIN {$wpdb->prefix}lm_products p ON l.product_id = p.id
            LEFT JOIN {$wpdb->users} u ON l.user_id = u.ID
            ORDER BY l.created_at DESC
            LIMIT 5
        ");
        
        if (empty($recent_licenses)) {
            echo '<p>' . __('لایسنسی یافت نشد', 'license-manager') . '</p>';
            return;
        }
        
        echo '<div class="lm-recent-licenses">';
        foreach ($recent_licenses as $license) {
            echo '<div class="lm-license-item">';
            echo '<div class="lm-license-key"><code>' . esc_html($license->license_key) . '</code></div>';
            echo '<div class="lm-license-info">';
            echo '<strong>' . esc_html($license->product_name ?: 'محصول حذف شده') . '</strong><br>';
            echo '<small>' . esc_html($license->user_email ?: 'کاربر حذف شده') . ' - ';
            echo date_i18n('Y/m/d H:i', strtotime($license->created_at)) . '</small>';
            echo '</div>';
            echo '</div>';
        }
        echo '</div>';
        
        echo '<style>
        .lm-recent-licenses {
            max-height: 200px;
            overflow-y: auto;
        }
        .lm-license-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .lm-license-item:last-child {
            border-bottom: none;
        }
        .lm-license-key {
            flex-shrink: 0;
        }
        .lm-license-info {
            flex-grow: 1;
        }
        </style>';
    }
    
    /**
     * مدیریت ایجاد لایسنس دستی
     */
    private function handle_create_manual_license() {
        $user_id = intval($_POST['user_id']);
        $product_id = intval($_POST['product_id']);
        $domain = sanitize_text_field($_POST['domain']);
        $max_downloads = intval($_POST['max_downloads']);
        $license_duration = intval($_POST['license_duration']) ?: null;
        $license_key = sanitize_text_field($_POST['license_key']);
        
        if (!$user_id || !$product_id) {
            add_action('admin_notices', function() {
                echo '<div class="notice notice-error"><p>' . __('کاربر و محصول الزامی هستند', 'license-manager') . '</p></div>';
            });
            return;
        }
        
        $license_data = array(
            'user_id' => $user_id,
            'product_id' => $product_id,
            'domain' => $domain ?: null,
            'max_downloads' => $max_downloads,
            'license_duration' => $license_duration
        );
        
        if ($license_key) {
            $license_data['license_key'] = $license_key;
        }
        
        $license_id = License_Manager_Database::create_license($license_data);
        
        if ($license_id) {
            add_action('admin_notices', function() {
                echo '<div class="notice notice-success"><p>' . __('لایسنس با موفقیت ایجاد شد', 'license-manager') . '</p></div>';
            });
            
            // ریدایرکت برای جلوگیری از ارسال مجدد فرم
            wp_redirect(admin_url('admin.php?page=license-manager-licenses&created=1'));
            exit;
        } else {
            add_action('admin_notices', function() {
                echo '<div class="notice notice-error"><p>' . __('خطا در ایجاد لایسنس', 'license-manager') . '</p></div>';
            });
        }
    }
    
    /**
     * تغییر وضعیت لایسنس
     */
    private function handle_toggle_license_status() {
        $license_id = intval($_GET['license_id']);
        $nonce = $_GET['_wpnonce'];
        
        if (!wp_verify_nonce($nonce, 'toggle_license_' . $license_id)) {
            wp_die(__('دسترسی غیرمجاز', 'license-manager'));
        }
        
        $license = License_Manager_Database::get_license($license_id);
        if (!$license) {
            wp_die(__('لایسنس یافت نشد', 'license-manager'));
        }
        
        $new_status = $license->status === 'active' ? 'inactive' : 'active';
        
        if (License_Manager_Database::update_license($license_id, array('status' => $new_status))) {
            License_Manager_Database::log_activity($license_id, 'status_changed', $license->status, $new_status);
            
            add_action('admin_notices', function() use ($new_status) {
                $message = $new_status === 'active' ? __('لایسنس فعال شد', 'license-manager') : __('لایسنس غیرفعال شد', 'license-manager');
                echo '<div class="notice notice-success"><p>' . $message . '</p></div>';
            });
        }
        
        wp_redirect(admin_url('admin.php?page=license-manager-licenses'));
        exit;
    }
    
    /**
     * حذف لایسنس
     */
    private function handle_delete_license() {
        $license_id = intval($_GET['license_id']);
        $nonce = $_GET['_wpnonce'];
        
        if (!wp_verify_nonce($nonce, 'delete_license_' . $license_id)) {
            wp_die(__('دسترسی غیرمجاز', 'license-manager'));
        }
        
        global $wpdb;
        
        // حذف لایسنس و داده‌های مرتبط
        $wpdb->delete($wpdb->prefix . 'lm_license_activities', array('license_id' => $license_id));
        $wpdb->delete($wpdb->prefix . 'lm_downloads', array('license_id' => $license_id));
        $result = $wpdb->delete($wpdb->prefix . 'lm_licenses', array('id' => $license_id));
        
        if ($result) {
            add_action('admin_notices', function() {
                echo '<div class="notice notice-success"><p>' . __('لایسنس حذف شد', 'license-manager') . '</p></div>';
            });
        }
        
        wp_redirect(admin_url('admin.php?page=license-manager-licenses'));
        exit;
    }
    
    /**
     * پاک‌سازی لایسنس‌های منقضی
     */
    private function handle_cleanup_expired() {
        $expired_count = License_Manager_Database::cleanup_expired_licenses();
        
        add_action('admin_notices', function() use ($expired_count) {
            $message = sprintf(__('%d لایسنس منقضی به‌روزرسانی شد', 'license-manager'), $expired_count);
            echo '<div class="notice notice-success"><p>' . $message . '</p></div>';
        });
    }
}