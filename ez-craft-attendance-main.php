<?php
/**
 * Plugin Name: EZ CRAFT勤怠管理システム
 * Plugin URI: https://ez-craft.co.jp/
 * Description: 株式会社EZ CRAFT専用の高機能勤怠管理システム。タイムカード打刻、業務報告、社員管理機能を搭載。
 * Version: 1.0.0
 * Author: EZ CRAFT
 * Author URI: https://ez-craft.co.jp/
 * License: GPL v2 or later
 * Text Domain: ez-craft-attendance
 * Domain Path: /languages
 */

// 直接アクセスを防ぐ
if (!defined('ABSPATH')) {
    exit;
}

// プラグイン定数の定義
define('EZCRAFT_ATTENDANCE_VERSION', '1.0.0');
define('EZCRAFT_ATTENDANCE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('EZCRAFT_ATTENDANCE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('EZCRAFT_ATTENDANCE_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * EZ CRAFT勤怠管理システムのメインクラス
 */
class EZ_Craft_Attendance_System {
    
    /**
     * シングルトンインスタンス
     */
    private static $instance = null;
    
    /**
     * プラグインのインスタンスを取得
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * コンストラクタ
     */
    private function __construct() {
        $this->init_hooks();
        $this->load_dependencies();
    }
    
    /**
     * フックの初期化
     */
    private function init_hooks() {
        // プラグイン有効化時の処理
        register_activation_hook(__FILE__, array($this, 'activate'));
        
        // プラグイン無効化時の処理
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // プラグイン読み込み完了時の処理
        add_action('plugins_loaded', array($this, 'load_plugin_textdomain'));
        
        // 管理画面メニューの追加
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // スクリプトとスタイルの読み込み
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_scripts'));
        
        // REST APIエンドポイントの登録
        add_action('rest_api_init', array($this, 'register_rest_routes'));
        
        // ショートコードの登録
        add_shortcode('ezcraft_attendance', array($this, 'render_attendance_shortcode'));
        
        // Ajaxハンドラーの登録
        add_action('wp_ajax_ezcraft_punch_time', array($this, 'handle_punch_time'));
        add_action('wp_ajax_ezcraft_submit_report', array($this, 'handle_submit_report'));
        
        // Cronジョブの設定
        add_action('ezcraft_daily_report_reminder', array($this, 'send_daily_report_reminder'));
    }
    
    /**
     * 依存ファイルの読み込み
     */
    private function load_dependencies() {
        // データベースクラス
        if (file_exists(EZCRAFT_ATTENDANCE_PLUGIN_DIR . 'includes/class-database.php')) {
            require_once EZCRAFT_ATTENDANCE_PLUGIN_DIR . 'includes/class-database.php';
        }
        
        // 社員管理クラス
        if (file_exists(EZCRAFT_ATTENDANCE_PLUGIN_DIR . 'includes/class-employee.php')) {
            require_once EZCRAFT_ATTENDANCE_PLUGIN_DIR . 'includes/class-employee.php';
        }
        
        // タイムカードクラス
        if (file_exists(EZCRAFT_ATTENDANCE_PLUGIN_DIR . 'includes/class-timecard.php')) {
            require_once EZCRAFT_ATTENDANCE_PLUGIN_DIR . 'includes/class-timecard.php';
        }
        
        // 業務報告クラス
        if (file_exists(EZCRAFT_ATTENDANCE_PLUGIN_DIR . 'includes/class-report.php')) {
            require_once EZCRAFT_ATTENDANCE_PLUGIN_DIR . 'includes/class-report.php';
        }
        
        // メール通知クラス
        if (file_exists(EZCRAFT_ATTENDANCE_PLUGIN_DIR . 'includes/class-notification.php')) {
            require_once EZCRAFT_ATTENDANCE_PLUGIN_DIR . 'includes/class-notification.php';
        }
    }
    
    /**
     * プラグイン有効化時の処理
     */
    public function activate() {
        // データベーステーブルの作成
        $this->create_database_tables();
        
        // デフォルト設定の保存
        $this->save_default_settings();
        
        // Cronジョブのスケジュール設定
        if (!wp_next_scheduled('ezcraft_daily_report_reminder')) {
            wp_schedule_event(time(), 'daily', 'ezcraft_daily_report_reminder');
        }
        
        // リライトルールのフラッシュ
        flush_rewrite_rules();
    }
    
    /**
     * プラグイン無効化時の処理
     */
    public function deactivate() {
        // Cronジョブのクリア
        wp_clear_scheduled_hook('ezcraft_daily_report_reminder');
        
        // リライトルールのフラッシュ
        flush_rewrite_rules();
    }
    
    /**
     * データベーステーブルの作成
     */
    private function create_database_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        // 社員テーブル
        $table_employees = $wpdb->prefix . 'ezcraft_employees';
        $sql_employees = "CREATE TABLE IF NOT EXISTS $table_employees (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) DEFAULT NULL,
            employee_code varchar(50) NOT NULL,
            name varchar(100) NOT NULL,
            phone varchar(20) DEFAULT NULL,
            address text DEFAULT NULL,
            birthdate date DEFAULT NULL,
            password varchar(255) NOT NULL,
            status varchar(20) DEFAULT 'active',
            pending_changes longtext DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY employee_code (employee_code),
            KEY user_id (user_id)
        ) $charset_collate;";
        
        // タイムカードテーブル
        $table_timecard = $wpdb->prefix . 'ezcraft_timecard';
        $sql_timecard = "CREATE TABLE IF NOT EXISTS $table_timecard (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            employee_id bigint(20) NOT NULL,
            date date NOT NULL,
            clock_in datetime DEFAULT NULL,
            clock_out datetime DEFAULT NULL,
            break_time int(11) DEFAULT 0,
            attendance_type varchar(20) DEFAULT 'normal',
            notes text DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY employee_date (employee_id, date)
        ) $charset_collate;";
        
        // 業務報告テーブル
        $table_reports = $wpdb->prefix . 'ezcraft_reports';
        $sql_reports = "CREATE TABLE IF NOT EXISTS $table_reports (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            employee_id bigint(20) NOT NULL,
            report_date date NOT NULL,
            today_work longtext DEFAULT NULL,
            tomorrow_plan longtext DEFAULT NULL,
            notes longtext DEFAULT NULL,
            custom_fields longtext DEFAULT NULL,
            is_checked tinyint(1) DEFAULT 0,
            checked_by bigint(20) DEFAULT NULL,
            checked_at datetime DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY employee_date (employee_id, report_date)
        ) $charset_collate;";
        
        // 管理者設定テーブル
        $table_settings = $wpdb->prefix . 'ezcraft_settings';
        $sql_settings = "CREATE TABLE IF NOT EXISTS $table_settings (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            setting_key varchar(100) NOT NULL,
            setting_value longtext DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY setting_key (setting_key)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_employees);
        dbDelta($sql_timecard);
        dbDelta($sql_reports);
        dbDelta($sql_settings);
    }
    
    /**
     * デフォルト設定の保存
     */
    private function save_default_settings() {
        $default_settings = array(
            'admin_emails' => json_encode(array()),
            'report_fields' => json_encode(array(
                array('id' => 'today_work', 'label' => '今日の業務内容', 'type' => 'textarea', 'required' => true),
                array('id' => 'tomorrow_plan', 'label' => '明日の予定', 'type' => 'textarea', 'required' => true),
                array('id' => 'notes', 'label' => '連絡事項', 'type' => 'textarea', 'required' => false)
            )),
            'work_hours' => json_encode(array(
                'start' => '09:00',
                'end' => '18:00',
                'break_time' => 60
            )),
            'attendance_types' => json_encode(array(
                'normal' => '通常出勤',
                'paid_leave' => '有給休暇',
                'absence' => '欠勤',
                'late' => '遅刻',
                'early_leave' => '早退'
            ))
        );
        
        global $wpdb;
        $table_settings = $wpdb->prefix . 'ezcraft_settings';
        
        foreach ($default_settings as $key => $value) {
            $wpdb->insert(
                $table_settings,
                array(
                    'setting_key' => $key,
                    'setting_value' => $value
                ),
                array('%s', '%s')
            );
        }
    }
    
    /**
     * 管理画面メニューの追加
     */
    public function add_admin_menu() {
        // メインメニュー
        add_menu_page(
            'EZ CRAFT勤怠管理',
            'EZ勤怠管理',
            'manage_options',
            'ezcraft-attendance',
            array($this, 'render_admin_dashboard'),
            'dashicons-clock',
            30
        );
        
        // サブメニュー：ダッシュボード
        add_submenu_page(
            'ezcraft-attendance',
            'ダッシュボード',
            'ダッシュボード',
            'manage_options',
            'ezcraft-attendance',
            array($this, 'render_admin_dashboard')
        );
        
        // サブメニュー：社員管理
        add_submenu_page(
            'ezcraft-attendance',
            '社員管理',
            '社員管理',
            'manage_options',
            'ezcraft-employees',
            array($this, 'render_employees_page')
        );
        
        // サブメニュー：タイムカード
        add_submenu_page(
            'ezcraft-attendance',
            'タイムカード',
            'タイムカード',
            'manage_options',
            'ezcraft-timecard',
            array($this, 'render_timecard_page')
        );
        
        // サブメニュー：業務報告
        add_submenu_page(
            'ezcraft-attendance',
            '業務報告',
            '業務報告',
            'manage_options',
            'ezcraft-reports',
            array($this, 'render_reports_page')
        );
        
        // サブメニュー：設定
        add_submenu_page(
            'ezcraft-attendance',
            '設定',
            '設定',
            'manage_options',
            'ezcraft-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * 管理画面スクリプトの読み込み
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'ezcraft') === false) {
            return;
        }
        
        // CSS
        wp_enqueue_style(
            'ezcraft-admin-style',
            EZCRAFT_ATTENDANCE_PLUGIN_URL . 'assets/css/admin-style.css',
            array(),
            EZCRAFT_ATTENDANCE_VERSION
        );
        
        // JavaScript
        wp_enqueue_script(
            'ezcraft-admin-script',
            EZCRAFT_ATTENDANCE_PLUGIN_URL . 'assets/js/admin-script.js',
            array('jquery', 'wp-api'),
            EZCRAFT_ATTENDANCE_VERSION,
            true
        );
        
        // Ajaxの設定
        wp_localize_script('ezcraft-admin-script', 'ezcraft_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ezcraft_ajax_nonce')
        ));
    }
    
    /**
     * 公開側スクリプトの読み込み
     */
    public function enqueue_public_scripts() {
        // CSS
        wp_enqueue_style(
            'ezcraft-public-style',
            EZCRAFT_ATTENDANCE_PLUGIN_URL . 'assets/css/public-style.css',
            array(),
            EZCRAFT_ATTENDANCE_VERSION
        );
        
        // JavaScript
        wp_enqueue_script(
            'ezcraft-public-script',
            EZCRAFT_ATTENDANCE_PLUGIN_URL . 'assets/js/public-script.js',
            array('jquery'),
            EZCRAFT_ATTENDANCE_VERSION,
            true
        );
        
        // Ajaxの設定
        wp_localize_script('ezcraft-public-script', 'ezcraft_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ezcraft_ajax_nonce')
        ));
    }
    
    /**
     * 翻訳ファイルの読み込み
     */
    public function load_plugin_textdomain() {
        load_plugin_textdomain(
            'ez-craft-attendance',
            false,
            dirname(EZCRAFT_ATTENDANCE_PLUGIN_BASENAME) . '/languages/'
        );
    }
    
    /**
     * 管理画面ダッシュボードの表示（仮）
     */
    public function render_admin_dashboard() {
        echo '<div class="wrap">';
        echo '<h1>EZ CRAFT勤怠管理システム - ダッシュボード</h1>';
        echo '<p>ダッシュボードページの内容をここに表示します。</p>';
        echo '</div>';
    }
    
    /**
     * その他のページレンダリング関数（仮）
     */
    public function render_employees_page() {
        echo '<div class="wrap"><h1>社員管理</h1></div>';
    }
    
    public function render_timecard_page() {
        echo '<div class="wrap"><h1>タイムカード</h1></div>';
    }
    
    public function render_reports_page() {
        echo '<div class="wrap"><h1>業務報告</h1></div>';
    }
    
    public function render_settings_page() {
        echo '<div class="wrap"><h1>設定</h1></div>';
    }
}

// プラグインの初期化
function ezcraft_attendance_init() {
    return EZ_Craft_Attendance_System::get_instance();
}

// プラグインを開始
add_action('init', 'ezcraft_attendance_init');
