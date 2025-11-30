<?php

/**
 * Plugin Name: شیک لاگین
 * Plugin URI: https://webshik.com/product/shik-login/
 * Description: افزونه اختصاصی ورود و عضویت با شماره موبایل و دریافت پیامک کد تایید (OTP)
 * Version: 1.1.15
 * Author: وب شیک
 * Author URI: https://webshik.com
 * Text Domain: shik-login
 * Domain Path: /languages
 * Requires at least: 6.0
 * Tested up to: 6.8.3
 * Requires PHP: 7.4
 */


if (!defined('ABSPATH')) {
    exit;
}


define('SHIK_LOGIN_VERSION', '1.1.15');
define('SHIK_LOGIN_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SHIK_LOGIN_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('SHIK_LOGIN_PLUGIN_BASENAME', plugin_basename(__FILE__));


// بارگذاری کلاس لایسنس
$license_file = SHIK_LOGIN_PLUGIN_PATH . 'includes/class-license-client.php';

require_once $license_file;


// راه‌اندازی سیستم لایسنس
global $sl_license;
$sl_license = new Shik_Login_License_Client(array(
    'server_url' => 'https://webshik.com',
    'plugin_slug' => 'shik-login',
    'plugin_file' => __FILE__,
    'version' => SHIK_LOGIN_VERSION,
    'plugin_name' => 'Shik Login'
));

// =================================================================
// تابع بررسی فعال بودن لایسنس
// =================================================================
function sl_is_license_active() {
    $license_data = get_option('shik_license_' . md5('shik-login'), false);
    return $license_data && isset($license_data['status']) && $license_data['status'] === 'active';
}


// =================================================================
// تست Heartbeat (قبل از بررسی لایسنس)
// =================================================================
add_action('admin_init', function() {
    if (!isset($_GET['sl_test_heartbeat'])) {
        return;
    }
    
    if (!current_user_can('manage_options')) {
        wp_die('شما دسترسی لازم ندارید.');
    }
    
    global $sl_license;
    
    if (!isset($sl_license) || !$sl_license) {
        wp_die('❌ خطا: $sl_license تعریف نشده است!');
    }
    
    if (!method_exists($sl_license, 'test_heartbeat')) {
        wp_die('❌ خطا: متد test_heartbeat وجود ندارد!');
    }
    
    try {
        $result = $sl_license->test_heartbeat();
        $license_data = get_option('shik_license_' . md5('shik-login'), false);
        $has_license = $license_data && isset($license_data['status']) && $license_data['status'] === 'active';
        
        $html = '<div style="max-width: 900px; margin: 50px auto; padding: 30px; background: #fff; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); font-family: -apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;">';
        $html .= '<h1 style="color: #0073aa; margin-bottom: 20px;">🧪 نتیجه تست Heartbeat</h1>';
        
        if ($has_license) {
            $html .= '<div style="background: #ecf7ed; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #46b450;">';
            $html .= '<h3 style="margin: 0; color: #46b450;">✅ لایسنس فعال است</h3>';
            $html .= '<p style="margin: 10px 0 0 0; color: #666;">این سایت دارای لایسنس معتبر است.</p>';
            $html .= '</div>';
        } else {
            $html .= '<div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #ffb900;">';
            $html .= '<h3 style="margin: 0; color: #856404;">⚠ لایسنس فعال نیست</h3>';
            $html .= '<p style="margin: 10px 0 0 0; color: #666;">این سایت در لیست دامنه‌های غیرمجاز ثبت می‌شود.</p>';
            $html .= '</div>';
        }
        
        $html .= '<div style="background: #f0f6fc; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #0073aa;">';
        $html .= '<h3 style="margin-top: 0;">اطلاعات افزونه:</h3>';
        $html .= '<ul style="margin: 0; padding-right: 20px;">';
        $html .= '<li><strong>نام:</strong> shik-login</li>';
        $html .= '<li><strong>نسخه:</strong> ' . SHIK_LOGIN_VERSION . '</li>';
        $html .= '<li><strong>دامنه:</strong> ' . $_SERVER['HTTP_HOST'] . '</li>';
        $html .= '</ul>';
        $html .= '</div>';
        
        if ($result['success']) {
            $html .= '<div style="background: #ecf7ed; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #46b450;">';
            $html .= '<h3 style="color: #46b450;">✅ Heartbeat با موفقیت ارسال شد!</h3>';
        } else {
            $html .= '<div style="background: #ffeaea; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #dc3232;">';
            $html .= '<h3 style="color: #dc3232;">❌ خطا در ارسال Heartbeat</h3>';
        }
        $html .= '<details style="margin-top: 15px;"><summary style="cursor: pointer; color: #0073aa; font-weight: bold;">جزئیات</summary>';
        $html .= '<pre style="margin: 10px 0 0 0; white-space: pre-wrap; background: #282c34; color: #abb2bf; padding: 15px; border-radius: 5px; font-size: 12px;">' . json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . '</pre>';
        $html .= '</details></div>';
        
        $html .= '<p style="margin-top: 30px;">';
        $html .= '<a href="' . admin_url() . '" class="button button-primary">بازگشت به داشبورد</a>';
        if (!$has_license) {
            $html .= ' <a href="' . admin_url('admin.php?page=shik-login-license') . '" class="button button-secondary">فعال‌سازی لایسنس</a>';
        }
        $html .= '</p></div>';
        
        wp_die($html, 'تست Heartbeat - Shik Login');
        
    } catch (Exception $e) {
        wp_die('❌ خطا: ' . esc_html($e->getMessage()));
    }
});

// =================================================================
// هشدار عدم فعال‌سازی لایسنس
// =================================================================
if (!sl_is_license_active()) {
    add_action('admin_notices', function() {
        $current_screen = get_current_screen();
        // فقط در صفحات افزونه نمایش بده
        if ($current_screen && strpos($current_screen->id, 'shik-login') !== false) {
            return; // در صفحات خود افزونه نمایش نده
        }
        
        $license_page = admin_url('admin.php?page=shik-login-license');
        ?>
        <div class="notice notice-error is-dismissible">
            <p>
                <strong><?php _e('Shik Login:', 'shik-login'); ?></strong>
                <?php _e('لایسنس فعال نشده است. برای استفاده از افزونه لطفاً لایسنس خود را فعال کنید.', 'shik-login'); ?>
                <a href="<?php echo esc_url($license_page); ?>" class="button button-primary" style="margin-right: 10px;">
                    <?php _e('فعال‌سازی لایسنس', 'shik-login'); ?>
                </a>
            </p>
        </div>
        <?php
    });
}


class Shik_Login_Plugin {

    public function __construct() {
        // ثبت شورت‌کد
        add_shortcode('shik_login_button', [$this, 'render_shortcode']);

        // اضافه کردن اسکریپت‌ها و استایل‌ها
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);

        // اضافه کردن ساختار مودال به فوتر سایت
        add_action('wp_footer', [$this, 'render_modal_html']);

        // مدیریت درخواست ایجکس برای ارسال کد
        add_action('wp_ajax_shik_send_otp', [$this, 'handle_send_otp']);
        add_action('wp_ajax_nopriv_shik_send_otp', [$this, 'handle_send_otp']);

        // مدیریت درخواست ایجکس برای تایید کد
        add_action('wp_ajax_shik_verify_otp', [$this, 'handle_verify_otp']);
        add_action('wp_ajax_nopriv_shik_verify_otp', [$this, 'handle_verify_otp']);
        
        // اضافه کردن منوی تنظیمات
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        
        // حذف زیرمنوی تکراری که وردپرس به صورت خودکار ایجاد می‌کند
        add_action('admin_menu', [$this, 'remove_duplicate_submenu'], 999);
        
        // اضافه کردن اکشن برای تست Pattern
        add_action('wp_ajax_shik_test_pattern', [$this, 'test_pattern']);
        
        // اضافه کردن اکشن برای ذخیره اطلاعات کاربر
        add_action('wp_ajax_shik_save_user_info', [$this, 'save_user_info']);
        add_action('wp_ajax_nopriv_shik_save_user_info', [$this, 'save_user_info']);
        
        // اضافه کردن اکشن برای دریافت nonce جدید
        add_action('wp_ajax_shik_get_save_nonce', [$this, 'get_save_nonce']);
        add_action('wp_ajax_nopriv_shik_get_save_nonce', [$this, 'get_save_nonce']);
        
        // همگام‌سازی اطلاعات با WooCommerce هنگام ورود
        add_action('wp_login', [$this, 'sync_user_info_with_woocommerce'], 10, 2);
        
        // همگام‌سازی شماره موبایل برای کاربران موجود
        add_action('init', [$this, 'sync_existing_users_phone']);
        
        // اضافه کردن فیلدهای سفارشی به WooCommerce
        add_action('init', [$this, 'add_woocommerce_custom_fields']);
        
    }

    /**
     * رندر کردن دکمه ورود از طریق شورت‌کد
     */
    public function render_shortcode() {
        if (is_user_logged_in()) {
            $my_account_url = get_permalink(get_option('woocommerce_myaccount_page_id'));
            return '<a href="' . esc_url($my_account_url) . '" class="shik-login-button">حساب کاربری</a>';
        }
        return '<button class="shik-login-button shik-open-modal-btn">ورود | ثبت‌نام</button>';
    }

    /**
     * ثبت و فراخوانی فایل‌های CSS و JS
     */
    public function enqueue_assets() {
        wp_enqueue_style('shik-login-style', plugin_dir_url(__FILE__) . 'assets/shik-login.css', [], '1.1.0');
        
        // لود کردن فایل اعتبارسنجی کد ملی قبل از فایل اصلی
        wp_enqueue_script('shik-national-id-script', plugin_dir_url(__FILE__) . 'assets/ir-national-id.js', ['jquery'], '1.2.1', true);
        
        // لود کردن فایل اصلی JavaScript
        wp_enqueue_script('shik-login-script', plugin_dir_url(__FILE__) . 'assets/shik-login.js', ['jquery', 'shik-national-id-script'], '1.2.0', true);
        

        
        // ارسال داده‌های لازم به جاوااسکریپت
        wp_localize_script('shik-login-script', 'shikLoginData', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('shik_login_nonce'),
            'save_user_nonce' => wp_create_nonce('shik_save_user_nonce'),
            'my_account_url' => get_permalink(get_option('woocommerce_myaccount_page_id')),
            'enable_legal_customers' => get_option('shik_enable_legal_customers', false),
            'legal_show_names' => get_option('shik_legal_show_names', false)
        ]);
    }

    /**
     * ارسال کد تایید
     */
    public function handle_send_otp() {
        check_ajax_referer('shik_login_nonce', 'nonce');

        $phone = sanitize_text_field($_POST['phone']);
        if (!preg_match('/^09\d{9}$/', $phone)) {
            wp_send_json_error(['message' => 'شماره موبایل نامعتبر است.']);
        }

        // بررسی محدودیت تعداد درخواست
        $attempts_key = 'shik_attempts_' . $phone;
        $attempts = get_transient($attempts_key) ?: 0;
        
        if ($attempts >= 7) {
            wp_send_json_error(['message' => 'تعداد درخواست‌های شما بیش از حد مجاز است. لطفاً 10 دقیقه صبر کنید.']);
        }

        $otp_length = get_option('shik_otp_length', 5);
        $otp_expiry = get_option('shik_otp_expiry', 2) * 60; // تبدیل به ثانیه
        
        $otp_code = str_pad(rand(0, pow(10, $otp_length) - 1), $otp_length, '0', STR_PAD_LEFT);
        set_transient('shik_otp_' . $phone, $otp_code, $otp_expiry);
        
        // افزایش تعداد تلاش
        set_transient($attempts_key, $attempts + 1, 600); // 10 دقیقه

        // اتصال به پنل پیامکی IPPanel
        try {
            require_once plugin_dir_path(__FILE__) . 'ippanel-sdk/autoload.php';
            
            $api_key = get_option('shik_ippanel_api_key', '');
            $sender_number = get_option('shik_ippanel_sender', '');
            $use_pattern = get_option('shik_use_pattern', false);
            
            if (empty($api_key) || empty($sender_number)) {
                wp_send_json_error(['message' => 'تنظیمات پنل پیامکی تکمیل نشده است.']);
            }
            
            $client = new \IPPanel\Client($api_key);
            $message_id = 0;
            
            if ($use_pattern) {
                // استفاده از Pattern
                $pattern_code = get_option('shik_ippanel_pattern_code', '');
                $variable_name = get_option('shik_pattern_variable_name', 'code');
                
                if (empty($pattern_code)) {
                    wp_send_json_error(['message' => 'کد Pattern تنظیم نشده است.']);
                }
                
                $variables = [$variable_name => $otp_code];
                $message_id = $client->sendPattern($pattern_code, $sender_number, $phone, $variables);
            } else {
                // استفاده از پیامک معمولی
                $message = "کد تایید شما: " . $otp_code . "\nاین کد تا " . get_option('shik_otp_expiry', '2') . " دقیقه معتبر است.";
            $message_id = $client->send($sender_number, [$phone], $message, "کد تایید ورود");
            }
            
            wp_send_json_success(['message' => 'کد تایید ارسال شد.']);
            
        } catch (Exception $e) {
            wp_send_json_error(['message' => 'خطا در ارسال پیامک. لطفاً مجدداً تلاش کنید.']);
        }
    }
    
    /**
     * تایید کد و ورود یا ثبت‌نام کاربر
     */
    public function handle_verify_otp() {
        check_ajax_referer('shik_login_nonce', 'nonce');

        $phone = sanitize_text_field($_POST['phone']);
        $otp = sanitize_text_field($_POST['otp']);
        
        $stored_otp = get_transient('shik_otp_' . $phone);

        if (!$stored_otp || $stored_otp != $otp) {
            wp_send_json_error(['message' => 'کد تایید وارد شده صحیح نمی‌باشد.']);
        }

        delete_transient('shik_otp_' . $phone); // کد استفاده شده را حذف کن

        // بررسی وجود کاربر با این شماره موبایل (به عنوان نام کاربری)
        $user = get_user_by('login', $phone);
        $is_new_user = false;
        
        if (!$user) {
            // کاربر جدید: ثبت‌نام
            $password = wp_generate_password();
            $user_id = wp_create_user($phone, $password, 'x' . $phone . '@xxx.com'); // ایمیل فرضی
            if (is_wp_error($user_id)) {
                wp_send_json_error(['message' => 'خطا در ایجاد حساب کاربری.']);
            }
            $user = get_user_by('id', $user_id);
            $is_new_user = true;
            
        // ذخیره اطلاعات کاربر
        update_user_meta($user_id, 'phone_number', $phone);
        update_user_meta($user_id, 'registration_method', 'sms');
            
            // اضافه کردن نقش "مشتری" ووکامرس
            if (class_exists('WooCommerce')) {
                $user->set_role('customer');
            }
        }

        // ورود کاربر به سیستم
        wp_clear_auth_cookie();
        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID);
        
        if ($is_new_user) {
            // برای کاربر جدید، اطلاعات تکمیلی درخواست می‌شود
            wp_send_json_success([
                'message' => 'کد تایید صحیح است.',
                'is_new_user' => true,
                'user_id' => $user->ID
            ]);
        } else {
            wp_send_json_success(['message' => 'ورود با موفقیت انجام شد.']);
        }
    }

    /**
     * رندر کردن کدهای HTML مودال در فوتر
     */
    public function render_modal_html() {
        if (is_user_logged_in()) return;
        ?>
        <div id="shik-login-modal" class="shik-modal-overlay" style="display: none;">
            <div class="shik-modal-content">
                <button class="shik-modal-close">&times;</button>
                <div class="shik-modal-header">
                    <h2>ورود یا ثبت نام</h2>
                </div>

                <div id="shik-login-error" class="shik-error-message" style="display: none;"></div>
                
                <!-- فرم شماره موبایل -->
                <form id="shik-phone-form">
                    <p>با شماره موبایل خود به راحتی وارد شوید</p>
                    <label for="shik-phone-input">شماره موبایل</label>
                    <input type="tel" id="shik-phone-input" placeholder="09123456789" dir="ltr" required>
                    <button type="submit" id="shik-send-otp-btn">
                        <span class="btn-text">ارسال کد تایید</span>
                        <div class="btn-loader" style="display: none;"></div>
                    </button>
                </form>

                <!-- فرم کد تایید -->
                <form id="shik-otp-form" style="display: none;">
                    <p class="shik-form-subtitle">
                        کد تایید به شماره <b id="shik-display-phone" dir="ltr"></b> ارسال شد.
                        <a href="#" id="shik-edit-phone">ویرایش شماره</a>
                    </p>
                    <label for="shik-otp-input">کد تایید</label>
                    <input type="text" id="shik-otp-input" inputmode="numeric" dir="ltr" required>
                     <button type="submit" id="shik-verify-otp-btn">
                        <span class="btn-text">ورود و عضویت</span>
                        <div class="btn-loader" style="display: none;"></div>
                    </button>
                    <div class="shik-resend-container">
                        <span id="shik-countdown"></span>
                        <a href="#" id="shik-resend-otp">ارسال مجدد کد</a>
                    </div>
                </form>

                <!-- فرم اطلاعات کاربر جدید -->
                <form id="shik-user-info-form" style="display: none;">
                    <div class="shik-form-subtitle">
                        <h3>تکمیل اطلاعات مشتری</h3>
                    </div>
                    
                    <!-- انتخاب نوع مشتری -->
                    <div class="shik-form-row" id="shik-customer-type-row" style="display: none;">
                        <div class="shik-form-col">
                            <label>نوع مشتری</label>
                            <div class="shik-customer-type-options">
                                <label class="shik-radio-option">
                                    <input type="radio" name="customer_type" value="individual" checked>
                                    <span class="radio-label">مشتری حقیقی</span>
                                </label>
                                <label class="shik-radio-option">
                                    <input type="radio" name="customer_type" value="legal">
                                    <span class="radio-label">مشتری حقوقی</span>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- فیلدهای مشتری حقیقی -->
                    <div id="shik-individual-fields">
                        <div class="shik-form-row">
                            <div class="shik-form-col">
                                <label for="shik-first-name">نام</label>
                                <input type="text" id="shik-first-name" required>
                            </div>
                            <div class="shik-form-col">
                                <label for="shik-last-name">نام خانوادگی</label>
                                <input type="text" id="shik-last-name" required>
                            </div>
                        </div>
                        
                        <div class="shik-form-row" id="shik-national-id-row" style="display: none;">
                            <div class="shik-form-col">
                                <label for="shik-national-id">کد ملی</label>
                                <input type="text" id="shik-national-id" maxlength="10" dir="ltr" onblur="shik_validate_national_id(this);">
                                <span class="shik-national-id-location" id="shik-national-id-location"></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- فیلدهای مشتری حقوقی -->
                    <div id="shik-legal-fields" style="display: none;">
                        <div class="shik-form-row">
                            <div class="shik-form-col">
                                <label for="shik-company-name">نام شرکت</label>
                                <input type="text" id="shik-company-name">
                            </div>
                        </div>
                        
                        <div class="shik-form-row">
                            <div class="shik-form-col">
                                <label for="shik-company-national-id">شناسه ملی شرکت</label>
                                <input type="text" id="shik-company-national-id" maxlength="11" dir="ltr">
                            </div>
                        </div>
                        
                        <!-- فیلدهای نام و نام خانوادگی برای مشتریان حقوقی -->
                        <div class="shik-form-row" id="shik-legal-names-row" style="display: none;">
                            <div class="shik-form-col">
                                <label for="shik-legal-first-name">نام</label>
                                <input type="text" id="shik-legal-first-name">
                            </div>
                            <div class="shik-form-col">
                                <label for="shik-legal-last-name">نام خانوادگی</label>
                                <input type="text" id="shik-legal-last-name">
                            </div>
                        </div>
                    </div>
                    
                    <div class="shik-form-row" id="shik-email-row" style="display: none;">
                        <div class="shik-form-col">
                            <label for="shik-email">ایمیل</label>
                            <input type="email" id="shik-email" dir="ltr">
                        </div>
                    </div>
                    
                    <button type="submit" id="shik-save-user-info-btn">
                        <span class="btn-text">تکمیل ثبت‌نام</span>
                        <div class="btn-loader" style="display: none;"></div>
                    </button>
                </form>
            </div>
        </div>
        <?php
    }
    
    /**
     * اضافه کردن منوی اصلی و زیرمنوها به پنل ادمین
     */
    public function add_admin_menu() {
        // ایجاد منوی اصلی "شیک لاگین"
        add_menu_page(
            'شیک لاگین',
            'شیک لاگین',
            'manage_options',
            'shik-login',
            [$this, 'admin_page'],
            'dashicons-admin-users',
            30
        );
        
        // زیرمنوی تنظیمات افزونه
        add_submenu_page(
            'shik-login',
            'تنظیمات افزونه',
            'تنظیمات افزونه',
            'manage_options',
            'shik-login-settings',
            [$this, 'admin_page']
        );
        
        // زیرمنوی لایسنس افزونه
        global $sl_license;
        add_submenu_page(
            'shik-login',
            'لایسنس افزونه',
            'لایسنس افزونه',
            'manage_options',
            'shik-login-license',
            [$sl_license, 'render_license_page']
        );
    }
    
    /**
     * حذف زیرمنوی تکراری که وردپرس به صورت خودکار ایجاد می‌کند
     */
    public function remove_duplicate_submenu() {
        remove_submenu_page('shik-login', 'shik-login');
    }
    
    /**
     * ثبت تنظیمات
     */
    public function register_settings() {
        register_setting('shik_login_settings', 'shik_ippanel_api_key');
        register_setting('shik_login_settings', 'shik_ippanel_sender');
        register_setting('shik_login_settings', 'shik_otp_length');
        register_setting('shik_login_settings', 'shik_otp_expiry');
        register_setting('shik_login_settings', 'shik_use_pattern');
        register_setting('shik_login_settings', 'shik_ippanel_pattern_code');
        register_setting('shik_login_settings', 'shik_pattern_variable_name');
        register_setting('shik_login_settings', 'shik_require_national_id');
        register_setting('shik_login_settings', 'shik_require_email');
        register_setting('shik_login_settings', 'shik_enable_legal_customers');
        register_setting('shik_login_settings', 'shik_legal_show_names');
    }
    
    /**
     * صفحه تنظیمات ادمین
     */
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>تنظیمات Shik Login</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('shik_login_settings');
                do_settings_sections('shik_login_settings');
                ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">کلید API پنل پیامکی</th>
                        <td>
                            <input type="text" name="shik_ippanel_api_key" value="<?php echo esc_attr(get_option('shik_ippanel_api_key')); ?>" class="regular-text" />
                            <p class="description">کلید API خود را از پنل IPPanel دریافت کنید.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">شماره فرستنده</th>
                        <td>
                            <input type="text" name="shik_ippanel_sender" value="<?php echo esc_attr(get_option('shik_ippanel_sender')); ?>" class="regular-text" placeholder="10008663" />
                            <p class="description">شماره فرستنده پیامک (مثال: 10008663)</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">طول کد تایید</th>
                        <td>
                            <select name="shik_otp_length">
                                <option value="4" <?php selected(get_option('shik_otp_length', '5'), '4'); ?>>4 رقم</option>
                                <option value="5" <?php selected(get_option('shik_otp_length', '5'), '5'); ?>>5 رقم</option>
                                <option value="6" <?php selected(get_option('shik_otp_length', '5'), '6'); ?>>6 رقم</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">مدت اعتبار کد (دقیقه)</th>
                        <td>
                            <input type="number" name="shik_otp_expiry" value="<?php echo esc_attr(get_option('shik_otp_expiry', '2')); ?>" min="1" max="10" />
                            <p class="description">مدت زمان اعتبار کد تایید (1 تا 10 دقیقه)</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">استفاده از Pattern</th>
                        <td>
                            <label>
                                <input type="checkbox" name="shik_use_pattern" value="1" <?php checked(get_option('shik_use_pattern'), '1'); ?> />
                                استفاده از Pattern برای ارسال پیامک
                            </label>
                            <p class="description">اگر فعال باشد، از پترن به جای پیامک معمولی استفاده می‌شود</p>
                        </td>
                    </tr>
                    <tr class="pattern-settings" style="<?php echo get_option('shik_use_pattern') ? '' : 'display: none;'; ?>">
                        <th scope="row">کد پترن</th>
                        <td>
                            <input type="text" name="shik_ippanel_pattern_code" value="<?php echo esc_attr(get_option('shik_ippanel_pattern_code')); ?>" class="regular-text" placeholder="123456" />
                            <p class="description">کد پترن خود را از پنل آی‌پی پنل دریافت کنید</p>
                        </td>
                    </tr>
                    <tr class="pattern-settings" style="<?php echo get_option('shik_use_pattern') ? '' : 'display: none;'; ?>">
                        <th scope="row">نام متغیر پترن</th>
                        <td>
                            <input type="text" name="shik_pattern_variable_name" value="<?php echo esc_attr(get_option('shik_pattern_variable_name', 'code')); ?>" class="regular-text" placeholder="code" />
                            <p class="description">نام متغیر کد تایید در پترن (مثال: otp)</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">فیلدهای اجباری</th>
                        <td>
                            <label>
                                <input type="checkbox" name="shik_require_national_id" value="1" <?php checked(get_option('shik_require_national_id'), '1'); ?> />
                                کد ملی اجباری
                            </label><br>
                            <label>
                                <input type="checkbox" name="shik_require_email" value="1" <?php checked(get_option('shik_require_email'), '1'); ?> />
                                ایمیل اجباری
                            </label>
                            <p class="description">فیلدهایی که برای کاربران جدید اجباری هستند</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">مشتریان حقوقی</th>
                        <td>
                            <label>
                                <input type="checkbox" name="shik_enable_legal_customers" value="1" <?php checked(get_option('shik_enable_legal_customers'), '1'); ?> />
                                فعال کردن ثبت‌نام مشتریان حقوقی
                            </label>
                            <p class="description">در صورت فعال بودن، کاربران می‌توانند به عنوان مشتری حقوقی ثبت‌نام کنند</p>
                        </td>
                    </tr>
                    <tr class="legal-settings" style="<?php echo get_option('shik_enable_legal_customers') ? '' : 'display: none;'; ?>">
                        <th scope="row">فیلدهای مشتری حقوقی</th>
                        <td>
                            <label>
                                <input type="checkbox" name="shik_legal_show_names" value="1" <?php checked(get_option('shik_legal_show_names'), '1'); ?> />
                                نمایش فیلدهای نام و نام خانوادگی برای مشتریان حقوقی
                            </label>
                            <p class="description">در صورت فعال بودن، مشتریان حقوقی می‌توانند نام و نام خانوادگی خود را نیز وارد کنند</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
            
            <h2>نحوه استفاده</h2>
            <p>برای نمایش دکمه ورود در هر صفحه، از شورت‌کد زیر استفاده کنید:</p>
            <code>[shik_login_button]</code>
            
            <script>
            jQuery(document).ready(function($) {
                $('input[name="shik_use_pattern"]').change(function() {
                    if ($(this).is(':checked')) {
                        $('.pattern-settings').show();
                    } else {
                        $('.pattern-settings').hide();
                    }
                });
                
                $('input[name="shik_enable_legal_customers"]').change(function() {
                    if ($(this).is(':checked')) {
                        $('.legal-settings').show();
                    } else {
                        $('.legal-settings').hide();
                    }
                });
            });
            </script>
            
            <h2>تست پترن</h2>
            <p>برای تست پترن شماره موبایل خود را وارد کنید:</p>
            <form id="test-pattern-form">
                <input type="tel" id="test-phone" placeholder="09123456789" style="width: 200px; padding: 8px; margin: 5px;" />
                <button type="submit" class="button button-secondary">تست Pattern</button>
            </form>
            <div id="test-result" style="margin-top: 10px;"></div>
            
            <script>
            jQuery(document).ready(function($) {
                $('#test-pattern-form').on('submit', function(e) {
                    e.preventDefault();
                    var phone = $('#test-phone').val();
                    var resultDiv = $('#test-result');
                    
                    if (!/^09\d{9}$/.test(phone)) {
                        resultDiv.html('<div style="color: red;">شماره موبایل نامعتبر است.</div>');
                        return;
                    }
                    
                    resultDiv.html('<div style="color: blue;">در حال ارسال...</div>');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'shik_test_pattern',
                            phone: phone,
                            nonce: '<?php echo wp_create_nonce('shik_test_pattern'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                resultDiv.html('<div style="color: green;">Pattern با موفقیت ارسال شد!</div>');
                            } else {
                                resultDiv.html('<div style="color: red;">خطا: ' + response.data.message + '</div>');
                            }
                        },
                        error: function() {
                            resultDiv.html('<div style="color: red;">خطای سرور</div>');
                        }
                    });
                });
            });
            </script>
        </div>
        <?php
    }
    
    /**
     * تست پترن
     */
    public function test_pattern() {
        check_ajax_referer('shik_test_pattern', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'شما مجاز به انجام این عمل نیستید.']);
        }
        
        $phone = sanitize_text_field($_POST['phone']);
        if (!preg_match('/^09\d{9}$/', $phone)) {
            wp_send_json_error(['message' => 'شماره موبایل نامعتبر است.']);
        }
        
        try {
            require_once plugin_dir_path(__FILE__) . 'ippanel-sdk/autoload.php';
            
            $api_key = get_option('shik_ippanel_api_key', '');
            $sender_number = get_option('shik_ippanel_sender', '');
            $pattern_code = get_option('shik_ippanel_pattern_code', '');
            $variable_name = get_option('shik_pattern_variable_name', 'code');
            
            if (empty($api_key) || empty($sender_number) || empty($pattern_code)) {
                wp_send_json_error(['message' => 'تنظیمات Pattern تکمیل نشده است.']);
            }
            
            $client = new \IPPanel\Client($api_key);
            $test_code = '12345';
            $variables = [$variable_name => $test_code];
            
            $message_id = $client->sendPattern($pattern_code, $sender_number, $phone, $variables);
            
            wp_send_json_success(['message' => 'Pattern تست با موفقیت ارسال شد. کد تست: ' . $test_code]);
            
        } catch (Exception $e) {
            wp_send_json_error(['message' => 'خطا در ارسال Pattern تست: ' . $e->getMessage()]);
        }
    }
    
    /**
     * ذخیره اطلاعات کاربر جدید
     */
    public function save_user_info() {
        // بررسی nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'shik_save_user_nonce')) {
            wp_send_json_error(['message' => 'خطای امنیتی. لطفاً صفحه را رفرش کنید.']);
        }
        
        $user_id = intval($_POST['user_id']);
        $customer_type = sanitize_text_field($_POST['customer_type']);
        $first_name = sanitize_text_field($_POST['first_name']);
        $last_name = sanitize_text_field($_POST['last_name']);
        $national_id = sanitize_text_field($_POST['national_id']);
        $email = sanitize_email($_POST['email']);
        $company_name = sanitize_text_field($_POST['company_name']);
        $company_national_id = sanitize_text_field($_POST['company_national_id']);
        $legal_first_name = sanitize_text_field($_POST['legal_first_name']);
        $legal_last_name = sanitize_text_field($_POST['legal_last_name']);
        
        // بررسی وجود کاربر
        if (!$user_id || !get_user_by('id', $user_id)) {
            wp_send_json_error(['message' => 'کاربر یافت نشد.']);
        }
        
        // اعتبارسنجی بر اساس نوع مشتری
        if ($customer_type === 'individual') {
            if (empty($first_name) || empty($last_name)) {
                wp_send_json_error(['message' => 'نام و نام خانوادگی اجباری است.']);
            }
            
            // بررسی کد ملی اگر اجباری باشد
            if (get_option('shik_require_national_id') && empty($national_id)) {
                wp_send_json_error(['message' => 'کد ملی اجباری است.']);
            }
            
            // اعتبارسنجی کد ملی
            if (!empty($national_id)) {
                $validation_result = $this->validate_national_id($national_id);
                
                if ($validation_result === 'not_numeric') {
                    wp_send_json_error(['message' => 'کد ملی فقط باید به صورت عدد وارد شود.']);
                }
                
                if ($validation_result === 'invalid_length') {
                    wp_send_json_error(['message' => 'کد ملی یک عدد ۱۰ رقمی است!']);
                }
                
                if ($validation_result === 'invalid') {
                    wp_send_json_error(['message' => 'کد ملی وارد شده درست نیست!']);
                }
                
                // بررسی تکراری بودن کد ملی
                $existing_users = get_users([
                    'meta_key' => 'national_id',
                    'meta_value' => $national_id,
                    'exclude' => [$user_id]
                ]);
                if (!empty($existing_users)) {
                    wp_send_json_error(['message' => 'این کد ملی قبلا ثبت شده!']);
                }
            }
            
        } elseif ($customer_type === 'legal') {
            if (empty($company_name) || empty($company_national_id)) {
                wp_send_json_error(['message' => 'نام و شناسه ملی شرکت الزامی است.']);
            }
            
            // اعتبارسنجی شناسه ملی شرکت
            if (!preg_match('/^\d{11}$/', $company_national_id)) {
                wp_send_json_error(['message' => 'شناسه ملی شرکت باید 11 رقم باشد.']);
            }
            
            // بررسی تکراری بودن شناسه ملی شرکت
            $existing_users = get_users([
                'meta_key' => 'company_national_id',
                'meta_value' => $company_national_id,
                'exclude' => [$user_id]
            ]);
            if (!empty($existing_users)) {
                wp_send_json_error(['message' => 'شناسه ملی شرکت قبلاً ثبت شده است.']);
            }
        }
        
        // بررسی ایمیل اگر اجباری باشد
        if (get_option('shik_require_email') && empty($email)) {
            wp_send_json_error(['message' => 'ایمیل اجباری است.']);
        }
        
        // اعتبارسنجی ایمیل
        if (!empty($email) && !is_email($email)) {
            wp_send_json_error(['message' => 'ایمیل نامعتبر است.']);
        }
        
        // بررسی تکراری بودن ایمیل
        if (!empty($email)) {
            $existing_user = get_user_by('email', $email);
            if ($existing_user && $existing_user->ID != $user_id) {
                wp_send_json_error(['message' => 'ایمیل قبلاً ثبت شده است.']);
            }
        }
        
        // ذخیره اطلاعات
        update_user_meta($user_id, 'customer_type', $customer_type);
        
        if ($customer_type === 'individual') {
            update_user_meta($user_id, 'first_name', $first_name);
            update_user_meta($user_id, 'last_name', $last_name);
            
            if (!empty($national_id)) {
                update_user_meta($user_id, 'national_id', $national_id);
            }
        } elseif ($customer_type === 'legal') {
            update_user_meta($user_id, 'company_name', $company_name);
            update_user_meta($user_id, 'company_national_id', $company_national_id);
            
            // ذخیره نام و نام خانوادگی در فیلدهای اصلی وردپرس
            if (!empty($legal_first_name)) {
                update_user_meta($user_id, 'first_name', $legal_first_name);
                update_user_meta($user_id, 'legal_first_name', $legal_first_name);
            }
            if (!empty($legal_last_name)) {
                update_user_meta($user_id, 'last_name', $legal_last_name);
                update_user_meta($user_id, 'legal_last_name', $legal_last_name);
            }
        }
        
        if (!empty($email)) {
            wp_update_user([
                'ID' => $user_id,
                'user_email' => $email
            ]);
        }
        
        // ذخیره اطلاعات در WooCommerce billing
        if (class_exists('WooCommerce')) {
            // دریافت شماره موبایل از نام کاربری (که شماره موبایل است)
            $phone = get_user_by('id', $user_id)->user_login;
            $this->update_woocommerce_billing_info($user_id, $customer_type, $first_name, $last_name, $national_id, $company_name, $company_national_id, $email, $phone, $legal_first_name, $legal_last_name);
        }
        
        wp_send_json_success(['message' => 'اطلاعات با موفقیت ذخیره شد.']);
    }
    
    /**
     * به‌روزرسانی اطلاعات صورتحساب ووکامرس
     */
    public function update_woocommerce_billing_info($user_id, $customer_type, $first_name, $last_name, $national_id, $company_name, $company_national_id, $email, $phone = '', $legal_first_name = '', $legal_last_name = '') {
        if ($customer_type === 'individual') {
            // مشتری حقیقی
            update_user_meta($user_id, 'billing_first_name', $first_name);
            update_user_meta($user_id, 'billing_last_name', $last_name);
            update_user_meta($user_id, 'billing_company', '');
            
            if (!empty($national_id)) {
                update_user_meta($user_id, 'billing_national_id', $national_id);
            } else {
                update_user_meta($user_id, 'billing_national_id', '');
            }
            
            // پاک کردن فیلدهای حقوقی
            update_user_meta($user_id, 'billing_company_national_id', '');
            
        } elseif ($customer_type === 'legal') {
            // مشتری حقوقی
            update_user_meta($user_id, 'billing_company', $company_name);
            update_user_meta($user_id, 'billing_company_national_id', $company_national_id);
            
            // ذخیره نام و نام خانوادگی در فیلدهای اصلی وردپرس و WooCommerce
            if (!empty($legal_first_name)) {
                update_user_meta($user_id, 'first_name', $legal_first_name);
                update_user_meta($user_id, 'billing_first_name', $legal_first_name);
            } else {
                update_user_meta($user_id, 'billing_first_name', '');
            }
            
            if (!empty($legal_last_name)) {
                update_user_meta($user_id, 'last_name', $legal_last_name);
                update_user_meta($user_id, 'billing_last_name', $legal_last_name);
            } else {
                update_user_meta($user_id, 'billing_last_name', '');
            }
            
            // پاک کردن فیلدهای حقیقی
            update_user_meta($user_id, 'billing_national_id', '');
        }
        
        if (!empty($email)) {
            update_user_meta($user_id, 'billing_email', $email);
        }
        
        // ذخیره شماره موبایل
        if (!empty($phone)) {
            update_user_meta($user_id, 'billing_phone', $phone);
        }
        
        // به‌روزرسانی نام نمایشی کاربر
        if ($customer_type === 'individual') {
            $display_name = $first_name . ' ' . $last_name;
        } else {
            $display_name = $company_name;
        }
        
        wp_update_user([
            'ID' => $user_id,
            'display_name' => $display_name
        ]);
    }
    
    /**
     * همگام‌سازی اطلاعات کاربر با ووکامرس هنگام ورود
     */
    public function sync_user_info_with_woocommerce($user_login, $user) {
        if (!class_exists('WooCommerce')) {
            return;
        }
        
        $customer_type = get_user_meta($user->ID, 'customer_type', true);
        
        // همگام‌سازی شماره موبایل
        update_user_meta($user->ID, 'billing_phone', $user_login);
        
        if ($customer_type === 'individual') {
            $first_name = get_user_meta($user->ID, 'first_name', true);
            $last_name = get_user_meta($user->ID, 'last_name', true);
            $national_id = get_user_meta($user->ID, 'national_id', true);
            
            if ($first_name && $last_name) {
                update_user_meta($user->ID, 'billing_first_name', $first_name);
                update_user_meta($user->ID, 'billing_last_name', $last_name);
                
                if ($national_id) {
                    update_user_meta($user->ID, 'billing_national_id', $national_id);
                } else {
                    update_user_meta($user->ID, 'billing_national_id', '');
                }
            }
            
        } elseif ($customer_type === 'legal') {
            $company_name = get_user_meta($user->ID, 'company_name', true);
            $company_national_id = get_user_meta($user->ID, 'company_national_id', true);
            $legal_first_name = get_user_meta($user->ID, 'legal_first_name', true);
            $legal_last_name = get_user_meta($user->ID, 'legal_last_name', true);
            
            if ($company_name) {
                update_user_meta($user->ID, 'billing_company', $company_name);
                
                if ($company_national_id) {
                    update_user_meta($user->ID, 'billing_company_national_id', $company_national_id);
                }
                
                // همگام‌سازی نام و نام خانوادگی در فیلدهای اصلی وردپرس و ووکامرس
                if ($legal_first_name) {
                    update_user_meta($user->ID, 'first_name', $legal_first_name);
                    update_user_meta($user->ID, 'billing_first_name', $legal_first_name);
                }
                
                if ($legal_last_name) {
                    update_user_meta($user->ID, 'last_name', $legal_last_name);
                    update_user_meta($user->ID, 'billing_last_name', $legal_last_name);
                }
            }
        }
    }
    
    /**
     * همگام‌سازی شماره موبایل کاربران موجود با ووکامرس
     */
    public function sync_existing_users_phone() {
        // فقط یک بار اجرا شود
        if (get_option('shik_phone_sync_completed')) {
            return;
        }
        
        if (!class_exists('WooCommerce')) {
            return;
        }
        
        // دریافت کاربرانی که با شماره موبایل ثبت‌نام کرده‌اند
        $users = get_users([
            'meta_key' => 'registration_method',
            'meta_value' => 'sms'
        ]);
        
        foreach ($users as $user) {
            // بررسی اینکه شماره موبایل در billing_phone ذخیره نشده باشد
            $billing_phone = get_user_meta($user->ID, 'billing_phone', true);
            if (empty($billing_phone)) {
                // شماره موبایل از نام کاربری (user_login) است
                update_user_meta($user->ID, 'billing_phone', $user->user_login);
            }
            
            // همگام‌سازی فیلدهای اضافی
            $customer_type = get_user_meta($user->ID, 'customer_type', true);
            
            if ($customer_type === 'individual') {
                $national_id = get_user_meta($user->ID, 'national_id', true);
                if ($national_id) {
                    update_user_meta($user->ID, 'billing_national_id', $national_id);
                }
            } elseif ($customer_type === 'legal') {
                $company_national_id = get_user_meta($user->ID, 'company_national_id', true);
                $legal_first_name = get_user_meta($user->ID, 'legal_first_name', true);
                $legal_last_name = get_user_meta($user->ID, 'legal_last_name', true);
                
                if ($company_national_id) {
                    update_user_meta($user->ID, 'billing_company_national_id', $company_national_id);
                }
                
                // همگام‌سازی نام و نام خانوادگی در فیلدهای اصلی وردپرس
                if ($legal_first_name) {
                    update_user_meta($user->ID, 'first_name', $legal_first_name);
                    update_user_meta($user->ID, 'billing_first_name', $legal_first_name);
                }
                
                if ($legal_last_name) {
                    update_user_meta($user->ID, 'last_name', $legal_last_name);
                    update_user_meta($user->ID, 'billing_last_name', $legal_last_name);
                }
            }
        }
        
        // علامت‌گذاری که همگام‌سازی انجام شده
        update_option('shik_phone_sync_completed', true);
    }
    
    /**
     * اضافه کردن فیلدهای سفارشی به ووکامرس
     */
    public function add_woocommerce_custom_fields() {
        if (!class_exists('WooCommerce')) {
            return;
        }
        
        // اضافه کردن فیلدهای تسویه حساب
        add_filter('woocommerce_checkout_fields', [$this, 'add_checkout_custom_fields']);
        
        // اضافه کردن فیلدهای حساب کاربری
        add_filter('woocommerce_customer_meta_fields', [$this, 'add_myaccount_custom_fields']);
        
        // ذخیره فیلدهای سفارشی
        add_action('woocommerce_checkout_update_order_meta', [$this, 'save_custom_checkout_fields']);
        add_action('woocommerce_save_account_details', [$this, 'save_custom_account_fields']);
    }
    
    /**
     * اضافه کردن فیلدهای سفارشی به فرم تسویه حساب
     */
    public function add_checkout_custom_fields($fields) {
        // بررسی نوع مشتری
        $customer_type = '';
        if (is_user_logged_in()) {
            $customer_type = get_user_meta(get_current_user_id(), 'customer_type', true);
        }
        
        // فیلد کد ملی فقط برای مشتریان حقیقی
        if ($customer_type === 'individual' || empty($customer_type)) {
            $fields['billing']['billing_national_id'] = [
                'label' => 'کد ملی',
                'placeholder' => 'کد ملی خود را وارد کنید',
                'required' => false,
                'class' => ['form-row-wide'],
                'priority' => 25,
                'type' => 'text',
                'maxlength' => 10,
                'custom_attributes' => [
                    'dir' => 'ltr',
                    'inputmode' => 'numeric'
                ]
            ];
        }
        
        // فیلدهای شرکت فقط برای مشتریان حقوقی
        if ($customer_type === 'legal') {
            // فیلد شناسه ملی شرکت برای مشتریان حقوقی
            $fields['billing']['billing_company_national_id'] = [
                'label' => 'شناسه ملی شرکت',
                'placeholder' => 'شناسه ملی شرکت را وارد کنید',
                'required' => false,
                'class' => ['form-row-first'],
                'priority' => 26,
                'type' => 'text',
                'maxlength' => 11,
                'custom_attributes' => [
                    'dir' => 'ltr',
                    'inputmode' => 'numeric'
                ]
            ];
        } else {
            // مخفی کردن فیلد نام شرکت برای مشتریان حقیقی
            $fields['billing']['billing_company']['class'] = ['form-row-wide', 'hidden'];
            $fields['billing']['billing_company']['required'] = false;
        }
        
        return $fields;
    }
    
    /**
     * اضافه کردن فیلدهای سفارشی به صفحه حساب کاربری
     */
    public function add_myaccount_custom_fields($fields) {
        // بررسی نوع مشتری
        $customer_type = '';
        if (is_user_logged_in()) {
            $customer_type = get_user_meta(get_current_user_id(), 'customer_type', true);
        }
        
        // فیلد کد ملی فقط برای مشتریان حقیقی
        if ($customer_type === 'individual' || empty($customer_type)) {
            $fields['billing']['fields']['billing_national_id'] = [
                'label' => 'کد ملی',
                'description' => 'کد ملی خود را وارد کنید',
                'type' => 'text',
                'custom_attributes' => [
                    'dir' => 'ltr',
                    'inputmode' => 'numeric',
                    'maxlength' => 10
                ]
            ];
        }
        
        // فیلدهای شرکت فقط برای مشتریان حقوقی
        if ($customer_type === 'legal') {
            $fields['billing']['fields']['billing_company_national_id'] = [
                'label' => 'شناسه ملی شرکت',
                'description' => 'شناسه ملی شرکت را وارد کنید',
                'type' => 'text',
                'custom_attributes' => [
                    'dir' => 'ltr',
                    'inputmode' => 'numeric',
                    'maxlength' => 11
                ]
            ];
        } else {
            // مخفی کردن فیلد نام شرکت برای مشتریان حقیقی
            if (isset($fields['billing']['fields']['billing_company'])) {
                $fields['billing']['fields']['billing_company']['type'] = 'hidden';
            }
        }
        
        return $fields;
    }
    
    /**
     * ذخیره فیلدهای سفارشی تسویه حساب
     */
    public function save_custom_checkout_fields($order_id) {
        if (!empty($_POST['billing_national_id'])) {
            update_post_meta($order_id, '_billing_national_id', sanitize_text_field($_POST['billing_national_id']));
        }
        
        if (!empty($_POST['billing_company_national_id'])) {
            update_post_meta($order_id, '_billing_company_national_id', sanitize_text_field($_POST['billing_company_national_id']));
        }
    }
    
    /**
     * ذخیره فیلدهای سفارشی حساب کاربری
     */
    public function save_custom_account_fields($customer_id) {
        if (!empty($_POST['billing_national_id'])) {
            update_user_meta($customer_id, 'billing_national_id', sanitize_text_field($_POST['billing_national_id']));
        }
        
        if (!empty($_POST['billing_company_national_id'])) {
            update_user_meta($customer_id, 'billing_company_national_id', sanitize_text_field($_POST['billing_company_national_id']));
        }
    }
    
    /**
     * دریافت nonce جدید برای ذخیره اطلاعات
     */
    public function get_save_nonce() {
        wp_send_json_success([
            'nonce' => wp_create_nonce('shik_save_user_nonce')
        ]);
    }
    
    /**
     * اعتبارسنجی کد ملی ایرانی
     * @param string $value کد ملی
     * @return string|bool 'not_numeric' | 'invalid_length' | 'invalid' | true
     */
    public function validate_national_id($value = '') {
        if (empty($value)) {
            return false;
        }

        $_value = $value;

        if (strlen($value) == 8) {
            $_value = '00' . $value;
        }

        if (strlen($value) == 9) {
            $_value = '0' . $value;
        }

        $pre_check = array(
            '0000000000',
            '1111111111',
            '2222222222',
            '3333333333',
            '4444444444',
            '5555555555',
            '6666666666',
            '7777777777',
            '8888888888',
            '9999999999',
            '0123456789',
        );

        if (in_array($_value, $pre_check)) {
            return 'invalid';
        }

        if (!is_numeric($value)) {
            return 'not_numeric';
        }

        $value = (string) preg_replace('/[^0-9]/', '', $value);

        if (strlen($value) > 10 || strlen($value) < 8) {
            return 'invalid_length';
        }

        $value = $_value;

        $list_code = str_split($value);
        $last = (int) $list_code[9];
        unset($list_code[9]);

        $i = 10;
        $sum = 0;
        foreach ($list_code as $key => $val) {
            $sum += intval($val) * $i;
            $i--;
        }

        $mod = (int) $sum % 11;

        if ($mod >= 2) {
            $mod = 11 - $mod;
        }
        
        if ($mod != $last) {
            return 'invalid';
        } else {
            return true;
        }
    }
    
}

// اجرای افزونه
new Shik_Login_Plugin();