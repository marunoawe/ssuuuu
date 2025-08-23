<?php
/**
 * EZ CRAFT勤怠管理システム - 通知管理クラス
 * Version: 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 通知管理を行うクラス
 */
class EZ_Craft_Notification {
    
    /**
     * データベースインスタンス
     */
    private $db;
    
    /**
     * 通知設定
     */
    private $notification_settings;
    
    /**
     * メールテンプレート
     */
    private $email_templates;
    
    /**
     * 通知キュー
     */
    private $notification_queue = array();
    
    /**
     * コンストラクタ
     */
    public function __construct() {
        $this->db = new EZ_Craft_Database();
        $this->init_hooks();
        $this->load_settings();
        $this->load_email_templates();
    }
    
    /**
     * フックの初期化
     */
    private function init_hooks() {
        // Ajax ハンドラー
        add_action('wp_ajax_ezcraft_check_notifications', array($this, 'ajax_check_notifications'));
        add_action('wp_ajax_ezcraft_mark_notification_read', array($this, 'ajax_mark_notification_read'));
        add_action('wp_ajax_ezcraft_get_notification_settings', array($this, 'ajax_get_settings'));
        add_action('wp_ajax_ezcraft_update_notification_settings', array($this, 'ajax_update_settings'));
        add_action('wp_ajax_ezcraft_send_test_notification', array($this, 'ajax_send_test'));
        
        // 通知トリガー
        add_action('ezcraft_punch_time_success', array($this, 'handle_punch_notification'), 10, 3);
        add_action('ezcraft_report_submitted', array($this, 'handle_report_notification'), 10, 2);
        add_action('ezcraft_report_checked', array($this, 'handle_report_checked_notification'), 10, 2);
        add_action('ezcraft_employee_registered', array($this, 'handle_employee_registration'), 10, 2);
        add_action('ezcraft_profile_change_requested', array($this, 'handle_profile_change_request'), 10, 2);
        
        // Cron ジョブ
        add_action('ezcraft_process_notification_queue', array($this, 'process_notification_queue'));
        add_action('ezcraft_cleanup_old_notifications', array($this, 'cleanup_old_notifications'));
        
        // スケジュール設定
        if (!wp_next_scheduled('ezcraft_process_notification_queue')) {
            wp_schedule_event(time(), 'every_five_minutes', 'ezcraft_process_notification_queue');
        }
        
        if (!wp_next_scheduled('ezcraft_cleanup_old_notifications')) {
            wp_schedule_event(strtotime('tomorrow 03:00'), 'daily', 'ezcraft_cleanup_old_notifications');
        }
        
        // カスタムインターバル追加
        add_filter('cron_schedules', array($this, 'add_cron_intervals'));
    }
    
    /**
     * カスタムCronインターバル追加
     */
    public function add_cron_intervals($schedules) {
        $schedules['every_five_minutes'] = array(
            'interval' => 300,
            'display'  => '5分ごと'
        );
        
        $schedules['every_thirty_minutes'] = array(
            'interval' => 1800,
            'display'  => '30分ごと'
        );
        
        return $schedules;
    }
    
    /**
     * 設定の読み込み
     */
    private function load_settings() {
        $this->notification_settings = $this->db->get_setting('notification_settings');
        
        if (!$this->notification_settings) {
            // デフォルト設定
            $this->notification_settings = array(
                'enable_email' => true,
                'enable_push' => false,
                'enable_slack' => false,
                'admin_emails' => array(),
                'email_from_name' => '株式会社EZ CRAFT',
                'email_from_address' => get_option('admin_email'),
                'email_reply_to' => get_option('admin_email'),
                'slack_webhook_url' => '',
                'notification_types' => array(
                    'punch_time' => array(
                        'enabled' => true,
                        'email' => true,
                        'push' => false,
                        'slack' => false,
                        'recipients' => 'admin'
                    ),
                    'report_submit' => array(
                        'enabled' => true,
                        'email' => true,
                        'push' => false,
                        'slack' => true,
                        'recipients' => 'admin'
                    ),
                    'report_reminder' => array(
                        'enabled' => true,
                        'email' => true,
                        'push' => true,
                        'slack' => false,
                        'recipients' => 'employee'
                    ),
                    'absence_alert' => array(
                        'enabled' => true,
                        'email' => true,
                        'push' => false,
                        'slack' => true,
                        'recipients' => 'admin'
                    ),
                    'overtime_alert' => array(
                        'enabled' => true,
                        'email' => true,
                        'push' => false,
                        'slack' => false,
                        'recipients' => 'both'
                    )
                ),
                'quiet_hours' => array(
                    'enabled' => true,
                    'start' => '22:00',
                    'end' => '07:00'
                ),
                'batch_notifications' => true,
                'batch_interval' => 5, // 分
                'retention_days' => 30
            );
            
            // 設定を保存
            $this->db->update_setting('notification_settings', $this->notification_settings);
        }
    }
    
    /**
     * メールテンプレートの読み込み
     */
    private function load_email_templates() {
        $this->email_templates = array(
            'punch_in' => array(
                'subject' => '【EZ CRAFT】出勤打刻 - {employee_name}',
                'body' => $this->get_default_template('punch_in')
            ),
            'punch_out' => array(
                'subject' => '【EZ CRAFT】退勤打刻 - {employee_name}',
                'body' => $this->get_default_template('punch_out')
            ),
            'report_submit' => array(
                'subject' => '【EZ CRAFT】業務報告提出 - {employee_name}',
                'body' => $this->get_default_template('report_submit')
            ),
            'report_checked' => array(
                'subject' => '【EZ CRAFT】業務報告確認完了',
                'body' => $this->get_default_template('report_checked')
            ),
            'report_reminder' => array(
                'subject' => '【EZ CRAFT】業務報告提出のお願い',
                'body' => $this->get_default_template('report_reminder')
            ),
            'welcome' => array(
                'subject' => '【EZ CRAFT】アカウント登録完了のお知らせ',
                'body' => $this->get_default_template('welcome')
            ),
            'password_changed' => array(
                'subject' => '【EZ CRAFT】パスワード変更完了',
                'body' => $this->get_default_template('password_changed')
            ),
            'absence_alert' => array(
                'subject' => '【EZ CRAFT】欠勤アラート',
                'body' => $this->get_default_template('absence_alert')
            ),
            'overtime_alert' => array(
                'subject' => '【EZ CRAFT】残業時間超過アラート',
                'body' => $this->get_default_template('overtime_alert')
            )
        );
        
        // カスタムテンプレートがあれば上書き
        $custom_templates = $this->db->get_setting('email_templates');
        if ($custom_templates) {
            $this->email_templates = array_merge($this->email_templates, $custom_templates);
        }
    }
    
    // ===============================================
    // 通知の送信
    // ===============================================
    
    /**
     * 通知を送信
     */
    public function send_notification($type, $recipients, $data = array(), $options = array()) {
        // 通知タイプの設定を確認
        if (!$this->is_notification_enabled($type)) {
            return false;
        }
        
        // 静音時間のチェック
        if ($this->is_quiet_hours() && empty($options['force'])) {
            // キューに追加
            $this->add_to_queue($type, $recipients, $data, $options);
            return true;
        }
        
        $results = array(
            'email' => false,
            'push' => false,
            'slack' => false,
            'in_app' => false
        );
        
        // 受信者リストの準備
        $recipient_list = $this->prepare_recipients($recipients, $type);
        
        // メール通知
        if ($this->should_send_email($type)) {
            $results['email'] = $this->send_email_notification($type, $recipient_list, $data);
        }
        
        // プッシュ通知
        if ($this->should_send_push($type)) {
            $results['push'] = $this->send_push_notification($type, $recipient_list, $data);
        }
        
        // Slack通知
        if ($this->should_send_slack($type)) {
            $results['slack'] = $this->send_slack_notification($type, $data);
        }
        
        // アプリ内通知
        $results['in_app'] = $this->save_in_app_notification($type, $recipient_list, $data);
        
        // ログ記録
        $this->log_notification($type, $recipient_list, $results, $data);
        
        return $results;
    }
    
    /**
     * メール通知送信
     */
    private function send_email_notification($type, $recipients, $data) {
        $template = $this->get_email_template($type);
        
        if (!$template) {
            return false;
        }
        
        // テンプレート変数の置換
        $subject = $this->replace_template_variables($template['subject'], $data);
        $body = $this->replace_template_variables($template['body'], $data);
        
        // ヘッダーの設定
        $headers = array(
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . $this->notification_settings['email_from_name'] . ' <' . $this->notification_settings['email_from_address'] . '>',
            'Reply-To: ' . $this->notification_settings['email_reply_to']
        );
        
        $success = true;
        foreach ($recipients as $recipient) {
            $email = $this->get_recipient_email($recipient);
            if ($email) {
                $result = wp_mail($email, $subject, $body, $headers);
                if (!$result) {
                    $success = false;
                }
            }
        }
        
        return $success;
    }
    
    /**
     * プッシュ通知送信
     */
    private function send_push_notification($type, $recipients, $data) {
        // Web Push API実装
        // ブラウザのプッシュ通知を送信
        
        $notification_data = array(
            'title' => $this->get_push_title($type, $data),
            'body' => $this->get_push_body($type, $data),
            'icon' => EZCRAFT_ATTENDANCE_PLUGIN_URL . 'assets/images/icon-192.png',
            'badge' => EZCRAFT_ATTENDANCE_PLUGIN_URL . 'assets/images/badge-72.png',
            'url' => $this->get_notification_url($type, $data),
            'tag' => $type . '_' . time(),
            'data' => $data
        );
        
        $success = true;
        foreach ($recipients as $recipient) {
            $push_subscriptions = $this->get_push_subscriptions($recipient);
            
            foreach ($push_subscriptions as $subscription) {
                $result = $this->send_web_push($subscription, $notification_data);
                if (!$result) {
                    $success = false;
                }
            }
        }
        
        return $success;
    }
    
    /**
     * Slack通知送信
     */
    private function send_slack_notification($type, $data) {
        $webhook_url = $this->notification_settings['slack_webhook_url'];
        
        if (empty($webhook_url)) {
            return false;
        }
        
        $message = $this->format_slack_message($type, $data);
        
        $payload = json_encode($message);
        
        $args = array(
            'body' => $payload,
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'timeout' => 30
        );
        
        $response = wp_remote_post($webhook_url, $args);
        
        if (is_wp_error($response)) {
            $this->log_error('Slack通知エラー: ' . $response->get_error_message());
            return false;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        
        return $response_code === 200;
    }
    
    /**
     * アプリ内通知保存
     */
    private function save_in_app_notification($type, $recipients, $data) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ezcraft_notifications';
        
        // テーブルが存在しない場合は作成
        $this->create_notifications_table();
        
        $success = true;
        foreach ($recipients as $recipient) {
            $insert_data = array(
                'user_id' => $this->get_recipient_id($recipient),
                'type' => $type,
                'title' => $this->get_notification_title($type, $data),
                'message' => $this->get_notification_message($type, $data),
                'data' => json_encode($data),
                'is_read' => 0,
                'created_at' => current_time('mysql')
            );
            
            $result = $wpdb->insert($table_name, $insert_data);
            
            if ($result === false) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    // ===============================================
    // 通知ハンドラー
    // ===============================================
    
    /**
     * 打刻通知ハンドラー
     */
    public function handle_punch_notification($employee_id, $type, $timestamp) {
        $employee = $this->db->get_employee($employee_id);
        
        $data = array(
            'employee_id' => $employee_id,
            'employee_name' => $employee['name'],
            'employee_code' => $employee['employee_code'],
            'punch_type' => $type === 'in' ? '出勤' : '退勤',
            'punch_time' => date('H:i', strtotime($timestamp)),
            'punch_date' => date('Y年m月d日', strtotime($timestamp)),
            'timestamp' => $timestamp
        );
        
        // 管理者に通知
        $recipients = $this->get_admin_recipients();
        
        $notification_type = $type === 'in' ? 'punch_in' : 'punch_out';
        $this->send_notification($notification_type, $recipients, $data);
    }
    
    /**
     * 業務報告通知ハンドラー
     */
    public function handle_report_notification($employee_id, $report_id) {
        $employee = $this->db->get_employee($employee_id);
        $report = $this->db->get_report($report_id);
        
        $data = array(
            'employee_id' => $employee_id,
            'employee_name' => $employee['name'],
            'employee_code' => $employee['employee_code'],
            'report_id' => $report_id,
            'report_date' => $report['report_date'],
            'today_work' => $report['today_work'],
            'tomorrow_plan' => $report['tomorrow_plan'],
            'notes' => $report['notes'],
            'submitted_at' => $report['created_at']
        );
        
        // 管理者に通知
        $recipients = $this->get_admin_recipients();
        $this->send_notification('report_submit', $recipients, $data);
    }
    
    /**
     * 報告確認通知ハンドラー
     */
    public function handle_report_checked_notification($employee_id, $report_id) {
        $employee = $this->db->get_employee($employee_id);
        $report = $this->db->get_report($report_id);
        
        $data = array(
            'employee_name' => $employee['name'],
            'report_date' => $report['report_date'],
            'checked_at' => $report['checked_at'],
            'admin_name' => $this->get_admin_name($report['checked_by'])
        );
        
        // 社員に通知
        $recipients = array($employee_id);
        $this->send_notification('report_checked', $recipients, $data);
    }
    
    // ===============================================
    // リマインダー
    // ===============================================
    
    /**
     * 業務報告リマインダー
     */
    public function send_report_reminder($employee_id) {
        $employee = $this->db->get_employee($employee_id);
        
        if (empty($employee['email'])) {
            return false;
        }
        
        $data = array(
            'employee_name' => $employee['name'],
            'report_url' => home_url('/attendance/report'),
            'deadline_time' => '18:00'
        );
        
        return $this->send_notification('report_reminder', array($employee_id), $data);
    }
    
    /**
     * 打刻忘れリマインダー
     */
    public function send_punch_reminder($employee_id, $type = 'in') {
        $employee = $this->db->get_employee($employee_id);
        
        $data = array(
            'employee_name' => $employee['name'],
            'punch_type' => $type === 'in' ? '出勤' : '退勤',
            'current_time' => date('H:i'),
            'login_url' => home_url('/attendance/timecard')
        );
        
        $notification_type = 'punch_reminder_' . $type;
        
        return $this->send_notification($notification_type, array($employee_id), $data);
    }
    
    // ===============================================
    // 通知の管理
    // ===============================================
    
    /**
     * 未読通知の取得
     */
    public function get_unread_notifications($user_id, $limit = 10) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ezcraft_notifications';
        
        $sql = $wpdb->prepare(
            "SELECT * FROM {$table_name} 
            WHERE user_id = %d AND is_read = 0 
            ORDER BY created_at DESC 
            LIMIT %d",
            $user_id,
            $limit
        );
        
        $notifications = $wpdb->get_results($sql, ARRAY_A);
        
        // データの整形
        foreach ($notifications as &$notification) {
            $notification['data'] = json_decode($notification['data'], true);
            $notification['time_ago'] = $this->get_time_ago($notification['created_at']);
            $notification['icon'] = $this->get_notification_icon($notification['type']);
            $notification['color'] = $this->get_notification_color($notification['type']);
        }
        
        return $notifications;
    }
    
    /**
     * 通知を既読にする
     */
    public function mark_as_read($notification_id, $user_id = null) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ezcraft_notifications';
        
        $where = array('id' => $notification_id);
        
        if ($user_id) {
            $where['user_id'] = $user_id;
        }
        
        $result = $wpdb->update(
            $table_name,
            array(
                'is_read' => 1,
                'read_at' => current_time('mysql')
            ),
            $where
        );
        
        return $result !== false;
    }
    
    /**
     * 全通知を既読にする
     */
    public function mark_all_as_read($user_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ezcraft_notifications';
        
        $result = $wpdb->update(
            $table_name,
            array(
                'is_read' => 1,
                'read_at' => current_time('mysql')
            ),
            array('user_id' => $user_id, 'is_read' => 0)
        );
        
        return $result !== false;
    }
    
    /**
     * 通知の削除
     */
    public function delete_notification($notification_id, $user_id = null) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ezcraft_notifications';
        
        $where = array('id' => $notification_id);
        
        if ($user_id) {
            $where['user_id'] = $user_id;
        }
        
        $result = $wpdb->delete($table_name, $where);
        
        return $result !== false;
    }
    
    /**
     * 古い通知のクリーンアップ
     */
    public function cleanup_old_notifications() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ezcraft_notifications';
        
        $retention_days = $this->notification_settings['retention_days'] ?? 30;
        $cutoff_date = date('Y-m-d H:i:s', strtotime("-{$retention_days} days"));
        
        $sql = $wpdb->prepare(
            "DELETE FROM {$table_name} WHERE created_at < %s",
            $cutoff_date
        );
        
        $wpdb->query($sql);
    }
    
    // ===============================================
    // 通知キュー
    // ===============================================
    
    /**
     * キューに追加
     */
    private function add_to_queue($type, $recipients, $data, $options) {
        $queue_item = array(
            'type' => $type,
            'recipients' => $recipients,
            'data' => $data,
            'options' => $options,
            'added_at' => current_time('timestamp')
        );
        
        $queue = get_option('ezcraft_notification_queue', array());
        $queue[] = $queue_item;
        
        update_option('ezcraft_notification_queue', $queue);
    }
    
    /**
     * キューの処理
     */
    public function process_notification_queue() {
        $queue = get_option('ezcraft_notification_queue', array());
        
        if (empty($queue)) {
            return;
        }
        
        $processed = array();
        $remaining = array();
        
        foreach ($queue as $item) {
            // 静音時間外かチェック
            if (!$this->is_quiet_hours() || !empty($item['options']['force'])) {
                $this->send_notification(
                    $item['type'],
                    $item['recipients'],
                    $item['data'],
                    $item['options']
                );
                $processed[] = $item;
            } else {
                $remaining[] = $item;
            }
        }
        
        // キューを更新
        update_option('ezcraft_notification_queue', $remaining);
        
        // 処理済みをログに記録
        if (!empty($processed)) {
            $this->log_queue_processed(count($processed));
        }
    }
    
    // ===============================================
    // ユーティリティ
    // ===============================================
    
    /**
     * 通知が有効かチェック
     */
    private function is_notification_enabled($type) {
        if (!isset($this->notification_settings['notification_types'][$type])) {
            return false;
        }
        
        return $this->notification_settings['notification_types'][$type]['enabled'] ?? false;
    }
    
    /**
     * メール送信すべきかチェック
     */
    private function should_send_email($type) {
        if (!$this->notification_settings['enable_email']) {
            return false;
        }
        
        return $this->notification_settings['notification_types'][$type]['email'] ?? false;
    }
    
    /**
     * プッシュ送信すべきかチェック
     */
    private function should_send_push($type) {
        if (!$this->notification_settings['enable_push']) {
            return false;
        }
        
        return $this->notification_settings['notification_types'][$type]['push'] ?? false;
    }
    
    /**
     * Slack送信すべきかチェック
     */
    private function should_send_slack($type) {
        if (!$this->notification_settings['enable_slack']) {
            return false;
        }
        
        return $this->notification_settings['notification_types'][$type]['slack'] ?? false;
    }
    
    /**
     * 静音時間かチェック
     */
    private function is_quiet_hours() {
        if (!$this->notification_settings['quiet_hours']['enabled']) {
            return false;
        }
        
        $current_time = current_time('H:i');
        $start = $this->notification_settings['quiet_hours']['start'];
        $end = $this->notification_settings['quiet_hours']['end'];
        
        if ($start < $end) {
            return $current_time >= $start && $current_time < $end;
        } else {
            return $current_time >= $start || $current_time < $end;
        }
    }
    
    /**
     * 受信者リストの準備
     */
    private function prepare_recipients($recipients, $type) {
        if (!is_array($recipients)) {
            $recipients = array($recipients);
        }
        
        $recipient_type = $this->notification_settings['notification_types'][$type]['recipients'] ?? 'admin';
        
        if ($recipient_type === 'admin') {
            return $this->get_admin_recipients();
        } elseif ($recipient_type === 'both') {
            return array_merge($recipients, $this->get_admin_recipients());
        }
        
        return $recipients;
    }
    
    /**
     * 管理者受信者リスト取得
     */
    private function get_admin_recipients() {
        $admin_emails = $this->db->get_setting('admin_emails');
        
        if (empty($admin_emails)) {
            $admin_emails = array(get_option('admin_email'));
        }
        
        return $admin_emails;
    }
    
    /**
     * テンプレート変数の置換
     */
    private function replace_template_variables($template, $data) {
        foreach ($data as $key => $value) {
            if (!is_array($value) && !is_object($value)) {
                $template = str_replace('{' . $key . '}', $value, $template);
            }
        }
        
        // システム変数
        $template = str_replace('{site_name}', get_bloginfo('name'), $template);
        $template = str_replace('{site_url}', home_url(), $template);
        $template = str_replace('{admin_url}', admin_url(), $template);
        $template = str_replace('{current_date}', current_time('Y年m月d日'), $template);
        $template = str_replace('{current_time}', current_time('H:i'), $template);
        
        return $template;
    }
    
    /**
     * デフォルトテンプレート取得
     */
    private function get_default_template($type) {
        $templates = array(
            'punch_in' => "
{employee_name} 様が出勤しました。

━━━━━━━━━━━━━━━━━━━━
社員コード: {employee_code}
氏名: {employee_name}
出勤時刻: {punch_time}
日付: {punch_date}
━━━━━━━━━━━━━━━━━━━━

管理画面で詳細を確認:
{admin_url}admin.php?page=ezcraft-timecard
",
            'punch_out' => "
{employee_name} 様が退勤しました。

━━━━━━━━━━━━━━━━━━━━
社員コード: {employee_code}
氏名: {employee_name}
退勤時刻: {punch_time}
日付: {punch_date}
━━━━━━━━━━━━━━━━━━━━

管理画面で詳細を確認:
{admin_url}admin.php?page=ezcraft-timecard
",
            'report_submit' => "
業務報告が提出されました。

━━━━━━━━━━━━━━━━━━━━
■ 提出者
社員コード: {employee_code}
氏名: {employee_name}
報告日: {report_date}

■ 今日の業務内容
{today_work}

■ 明日の予定
{tomorrow_plan}

■ 連絡事項
{notes}
━━━━━━━━━━━━━━━━━━━━

管理画面で詳細を確認:
{admin_url}admin.php?page=ezcraft-reports
",
            'report_reminder' => "
{employee_name} 様

本日の業務報告がまだ提出されていません。
{deadline_time}までに提出をお願いします。

報告提出URL:
{report_url}

---
株式会社EZ CRAFT
勤怠管理システム
",
            'welcome' => "
{employee_name} 様

この度は株式会社EZ CRAFTの勤怠管理システムにご登録いただき、
ありがとうございます。

以下のログイン情報をご確認ください。

━━━━━━━━━━━━━━━━━━━━
■ ログイン情報
━━━━━━━━━━━━━━━━━━━━
社員コード: {employee_code}
初期パスワード: {password}

ログインURL: {login_url}
━━━━━━━━━━━━━━━━━━━━

初回ログイン後は、必ずパスワードを変更してください。

---
株式会社EZ CRAFT
"
        );
        
        return $templates[$type] ?? '';
    }
    
    /**
     * 通知テーブル作成
     */
    private function create_notifications_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ezcraft_notifications';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            type varchar(50) NOT NULL,
            title varchar(255) NOT NULL,
            message text,
            data longtext,
            is_read tinyint(1) DEFAULT 0,
            read_at datetime DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY is_read (is_read),
            KEY created_at (created_at)
        ) {$charset_collate};";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * 時間経過表示
     */
    private function get_time_ago($timestamp) {
        $time_ago = strtotime(current_time('mysql')) - strtotime($timestamp);
        
        if ($time_ago < 60) {
            return 'たった今';
        } elseif ($time_ago < 3600) {
            return floor($time_ago / 60) . '分前';
        } elseif ($time_ago < 86400) {
            return floor($time_ago / 3600) . '時間前';
        } elseif ($time_ago < 604800) {
            return floor($time_ago / 86400) . '日前';
        } else {
            return date('n月j日', strtotime($timestamp));
        }
    }
    
    // ===============================================
    // Ajax ハンドラー
    // ===============================================
    
    /**
     * Ajax: 通知チェック
     */
    public function ajax_check_notifications() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        
        if (!$employee_id) {
            wp_send_json_error(array('message' => 'ログインが必要です。'));
        }
        
        $notifications = $this->get_unread_notifications($employee_id, 10);
        
        wp_send_json_success(array(
            'notifications' => $notifications,
            'count' => count($notifications)
        ));
    }
    
    /**
     * Ajax: 既読にする
     */
    public function ajax_mark_notification_read() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $notification_id = intval($_POST['notification_id']);
        $employee_id = intval($_POST['employee_id']);
        
        $result = $this->mark_as_read($notification_id, $employee_id);
        
        if ($result) {
            wp_send_json_success(array('message' => '既読にしました。'));
        } else {
            wp_send_json_error(array('message' => '処理に失敗しました。'));
        }
    }
}