<?php
/**
 * EZ CRAFT勤怠管理システム - タイムカード管理クラス
 * Version: 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * タイムカード管理を行うクラス
 */
class EZ_Craft_Timecard {
    
    /**
     * データベースインスタンス
     */
    private $db;
    
    /**
     * 通知クラスインスタンス
     */
    private $notification;
    
    /**
     * 勤務時間設定
     */
    private $work_hours_settings;
    
    /**
     * 休憩時間の一時保存
     */
    private $break_sessions = array();
    
    /**
     * コンストラクタ
     */
    public function __construct() {
        $this->db = new EZ_Craft_Database();
        $this->init_hooks();
        $this->load_settings();
    }
    
    /**
     * フックの初期化
     */
    private function init_hooks() {
        // Ajax ハンドラー
        add_action('wp_ajax_ezcraft_punch_time', array($this, 'ajax_punch_time'));
        add_action('wp_ajax_ezcraft_break_time', array($this, 'ajax_break_time'));
        add_action('wp_ajax_ezcraft_get_today_timecard', array($this, 'ajax_get_today_timecard'));
        add_action('wp_ajax_ezcraft_get_attendance_history', array($this, 'ajax_get_attendance_history'));
        add_action('wp_ajax_ezcraft_get_attendance_detail', array($this, 'ajax_get_attendance_detail'));
        add_action('wp_ajax_ezcraft_sync_offline_data', array($this, 'ajax_sync_offline_data'));
        
        // 管理者用 Ajax
        add_action('wp_ajax_ezcraft_get_timecard', array($this, 'ajax_admin_get_timecard'));
        add_action('wp_ajax_ezcraft_update_timecard', array($this, 'ajax_admin_update_timecard'));
        add_action('wp_ajax_ezcraft_get_all_timecards', array($this, 'ajax_admin_get_all_timecards'));
        add_action('wp_ajax_ezcraft_export_timecard_csv', array($this, 'ajax_admin_export_csv'));
        
        // Cron ジョブ
        add_action('ezcraft_daily_attendance_check', array($this, 'check_daily_attendance'));
        add_action('ezcraft_monthly_report', array($this, 'generate_monthly_report'));
        
        // スケジュール設定
        if (!wp_next_scheduled('ezcraft_daily_attendance_check')) {
            wp_schedule_event(strtotime('today 20:00'), 'daily', 'ezcraft_daily_attendance_check');
        }
        
        if (!wp_next_scheduled('ezcraft_monthly_report')) {
            wp_schedule_event(strtotime('first day of next month 09:00'), 'monthly', 'ezcraft_monthly_report');
        }
    }
    
    /**
     * 設定の読み込み
     */
    private function load_settings() {
        $this->work_hours_settings = $this->db->get_setting('work_hours');
        
        if (!$this->work_hours_settings) {
            $this->work_hours_settings = array(
                'start' => '09:00',
                'end' => '18:00',
                'break_time' => 60,
                'late_threshold' => 10, // 遅刻判定の分数
                'early_leave_threshold' => 30 // 早退判定の分数
            );
        }
    }
    
    // ===============================================
    // 打刻管理
    // ===============================================
    
    /**
     * タイムカード打刻
     */
    public function punch_time($employee_id, $type, $timestamp = null, $location = null) {
        if (!$timestamp) {
            $timestamp = current_time('mysql');
        }
        
        $date = date('Y-m-d', strtotime($timestamp));
        $time = date('H:i:s', strtotime($timestamp));
        
        // 既存のレコードを確認
        $existing = $this->db->get_timecard_by_date($employee_id, $date);
        
        // バリデーション
        if ($type === 'in') {
            if ($existing && $existing['clock_in']) {
                return new WP_Error('already_clocked_in', '既に出勤打刻済みです。');
            }
        } else { // out
            if (!$existing || !$existing['clock_in']) {
                return new WP_Error('not_clocked_in', '出勤打刻がされていません。');
            }
            if ($existing['clock_out']) {
                return new WP_Error('already_clocked_out', '既に退勤打刻済みです。');
            }
        }
        
        // 打刻実行
        $result = $this->db->punch_time($employee_id, $type, $timestamp);
        
        if (!$result) {
            return new WP_Error('punch_failed', '打刻に失敗しました。');
        }
        
        // 勤怠区分を判定
        if ($type === 'in') {
            $attendance_type = $this->determine_attendance_type($time, 'in');
        } else {
            $attendance_type = $this->determine_attendance_type($time, 'out', $existing);
        }
        
        // 勤怠区分を更新
        if ($attendance_type !== 'normal') {
            $this->update_attendance_type($employee_id, $date, $attendance_type);
        }
        
        // 位置情報を記録（オプション）
        if ($location) {
            $this->record_location($employee_id, $date, $type, $location);
        }
        
        // 通知送信
        $this->send_punch_notification($employee_id, $type, $timestamp);
        
        // 現在の状態を返す
        return array(
            'success' => true,
            'type' => $type,
            'timestamp' => $timestamp,
            'status' => $type === 'in' ? 'clocked_in' : 'clocked_out',
            'attendance_type' => $attendance_type,
            'record' => $this->get_today_record($employee_id)
        );
    }
    
    /**
     * 勤怠区分の判定
     */
    private function determine_attendance_type($time, $punch_type, $existing = null) {
        $work_start = $this->work_hours_settings['start'];
        $work_end = $this->work_hours_settings['end'];
        $late_threshold = $this->work_hours_settings['late_threshold'];
        $early_threshold = $this->work_hours_settings['early_leave_threshold'];
        
        if ($punch_type === 'in') {
            // 遅刻判定
            $start_time = strtotime($work_start);
            $punch_time = strtotime($time);
            $diff_minutes = ($punch_time - $start_time) / 60;
            
            if ($diff_minutes > $late_threshold) {
                return 'late';
            }
        } else { // out
            // 早退判定
            $end_time = strtotime($work_end);
            $punch_time = strtotime($time);
            $diff_minutes = ($end_time - $punch_time) / 60;
            
            if ($diff_minutes > $early_threshold) {
                return 'early_leave';
            }
            
            // 遅刻している場合は遅刻のまま
            if ($existing && $existing['attendance_type'] === 'late') {
                return 'late';
            }
        }
        
        return 'normal';
    }
    
    /**
     * 勤怠区分を更新
     */
    private function update_attendance_type($employee_id, $date, $attendance_type) {
        $existing = $this->db->get_timecard_by_date($employee_id, $date);
        
        if ($existing) {
            $this->db->update_timecard($existing['id'], array(
                'attendance_type' => $attendance_type
            ));
        }
    }
    
    // ===============================================
    // 休憩時間管理
    // ===============================================
    
    /**
     * 休憩時間の記録
     */
    public function record_break_time($employee_id, $action, $timestamp = null) {
        if (!$timestamp) {
            $timestamp = current_time('mysql');
        }
        
        $date = date('Y-m-d', strtotime($timestamp));
        $session_key = $employee_id . '_' . $date;
        
        if ($action === 'start') {
            // 休憩開始
            if (isset($this->break_sessions[$session_key])) {
                return new WP_Error('break_already_started', '既に休憩中です。');
            }
            
            $this->break_sessions[$session_key] = array(
                'start' => $timestamp,
                'total' => 0
            );
            
            // セッションに保存
            $this->save_break_session($employee_id, $date, 'start', $timestamp);
            
            return array(
                'success' => true,
                'action' => 'start',
                'timestamp' => $timestamp
            );
            
        } else { // end
            // 休憩終了
            if (!isset($this->break_sessions[$session_key])) {
                // セッションから復元を試みる
                $session = $this->get_break_session($employee_id, $date);
                if (!$session || !isset($session['start'])) {
                    return new WP_Error('break_not_started', '休憩が開始されていません。');
                }
                $this->break_sessions[$session_key] = $session;
            }
            
            $start_time = strtotime($this->break_sessions[$session_key]['start']);
            $end_time = strtotime($timestamp);
            $break_minutes = round(($end_time - $start_time) / 60);
            
            // 既存の休憩時間に加算
            $existing = $this->db->get_timecard_by_date($employee_id, $date);
            if ($existing) {
                $total_break = ($existing['break_time'] ?? 0) + $break_minutes;
                $this->db->update_break_time($employee_id, $date, $total_break);
            }
            
            // セッションをクリア
            unset($this->break_sessions[$session_key]);
            $this->clear_break_session($employee_id, $date);
            
            return array(
                'success' => true,
                'action' => 'end',
                'timestamp' => $timestamp,
                'break_time' => $break_minutes,
                'total_break' => $total_break ?? $break_minutes
            );
        }
    }
    
    /**
     * 休憩セッションの保存
     */
    private function save_break_session($employee_id, $date, $action, $timestamp) {
        $option_key = 'ezcraft_break_session_' . $employee_id . '_' . $date;
        
        if ($action === 'start') {
            update_option($option_key, array(
                'start' => $timestamp,
                'employee_id' => $employee_id,
                'date' => $date
            ), false);
        }
    }
    
    /**
     * 休憩セッションの取得
     */
    private function get_break_session($employee_id, $date) {
        $option_key = 'ezcraft_break_session_' . $employee_id . '_' . $date;
        return get_option($option_key, null);
    }
    
    /**
     * 休憩セッションのクリア
     */
    private function clear_break_session($employee_id, $date) {
        $option_key = 'ezcraft_break_session_' . $employee_id . '_' . $date;
        delete_option($option_key);
    }
    
    // ===============================================
    // データ取得
    // ===============================================
    
    /**
     * 本日のタイムカード取得
     */
    public function get_today_record($employee_id) {
        $today = current_time('Y-m-d');
        $record = $this->db->get_timecard_by_date($employee_id, $today);
        
        if ($record) {
            // 勤務時間を計算
            if ($record['clock_in'] && $record['clock_out']) {
                $record['work_hours'] = $this->db->calculate_work_hours(
                    $record['clock_in'],
                    $record['clock_out'],
                    $record['break_time'] ?? 0
                );
            }
            
            // 時刻のフォーマット
            if ($record['clock_in']) {
                $record['clock_in'] = date('H:i', strtotime($record['clock_in']));
            }
            if ($record['clock_out']) {
                $record['clock_out'] = date('H:i', strtotime($record['clock_out']));
            }
        }
        
        return $record;
    }
    
    /**
     * 本日の状態を取得
     */
    public function get_today_status($employee_id) {
        $record = $this->get_today_record($employee_id);
        
        if (!$record) {
            return 'not_clocked_in';
        }
        
        if ($record['clock_in'] && !$record['clock_out']) {
            // 休憩中かチェック
            $break_session = $this->get_break_session($employee_id, current_time('Y-m-d'));
            if ($break_session && isset($break_session['start'])) {
                return 'on_break';
            }
            return 'clocked_in';
        }
        
        if ($record['clock_in'] && $record['clock_out']) {
            return 'clocked_out';
        }
        
        return 'not_clocked_in';
    }
    
    /**
     * 勤怠履歴の取得
     */
    public function get_attendance_history($employee_id, $year, $month) {
        $records = $this->db->get_monthly_timecard($employee_id, $year, $month);
        
        // データの整形
        $formatted_records = array();
        foreach ($records as $record) {
            $formatted = array(
                'date' => $record['date'],
                'day_of_week' => $this->get_japanese_day_of_week($record['date']),
                'clock_in' => $record['clock_in'] ? date('H:i', strtotime($record['clock_in'])) : null,
                'clock_out' => $record['clock_out'] ? date('H:i', strtotime($record['clock_out'])) : null,
                'break_time' => $record['break_time'] ?? 0,
                'work_hours' => 0,
                'status' => $this->get_attendance_status_label($record['attendance_type']),
                'attendance_type' => $record['attendance_type'],
                'notes' => $record['notes']
            );
            
            // 勤務時間計算
            if ($record['clock_in'] && $record['clock_out']) {
                $formatted['work_hours'] = $this->db->calculate_work_hours(
                    $record['clock_in'],
                    $record['clock_out'],
                    $record['break_time'] ?? 0
                );
            }
            
            $formatted_records[] = $formatted;
        }
        
        return $formatted_records;
    }
    
    /**
     * 勤怠詳細の取得
     */
    public function get_attendance_detail($employee_id, $date) {
        $record = $this->db->get_timecard_by_date($employee_id, $date);
        
        if (!$record) {
            return null;
        }
        
        // 詳細データの整形
        $detail = array(
            'date' => date('Y年m月d日', strtotime($record['date'])),
            'day_of_week' => $this->get_japanese_day_of_week($record['date']),
            'clock_in' => $record['clock_in'] ? date('H:i:s', strtotime($record['clock_in'])) : '--:--:--',
            'clock_out' => $record['clock_out'] ? date('H:i:s', strtotime($record['clock_out'])) : '--:--:--',
            'break_time' => $record['break_time'] ?? 0,
            'work_hours' => '0.0',
            'overtime_hours' => '0.0',
            'attendance_type' => $record['attendance_type'],
            'status_label' => $this->get_attendance_status_label($record['attendance_type']),
            'notes' => $record['notes']
        );
        
        // 勤務時間と残業時間の計算
        if ($record['clock_in'] && $record['clock_out']) {
            $work_hours = $this->db->calculate_work_hours(
                $record['clock_in'],
                $record['clock_out'],
                $record['break_time'] ?? 0
            );
            
            $detail['work_hours'] = number_format($work_hours, 1);
            
            // 残業時間計算（8時間を超えた分）
            if ($work_hours > 8) {
                $detail['overtime_hours'] = number_format($work_hours - 8, 1);
            }
        }
        
        // 位置情報があれば追加
        $location = $this->get_punch_location($employee_id, $date);
        if ($location) {
            $detail['location'] = $location;
        }
        
        return $detail;
    }
    
    // ===============================================
    // 統計・レポート
    // ===============================================
    
    /**
     * 月間統計の取得
     */
    public function get_monthly_statistics($employee_id, $year, $month) {
        return $this->db->get_monthly_statistics($employee_id, $year, $month);
    }
    
    /**
     * 勤怠サマリーの生成
     */
    public function generate_attendance_summary($employee_id, $start_date, $end_date) {
        $records = $this->db->get_timecard_history($employee_id, $start_date, $end_date);
        
        $summary = array(
            'total_days' => 0,
            'work_days' => 0,
            'total_hours' => 0,
            'overtime_hours' => 0,
            'late_count' => 0,
            'early_leave_count' => 0,
            'absence_count' => 0,
            'paid_leave_count' => 0,
            'average_work_hours' => 0,
            'attendance_rate' => 0
        );
        
        $work_days_expected = $this->calculate_expected_work_days($start_date, $end_date);
        
        foreach ($records as $record) {
            $summary['total_days']++;
            
            switch ($record['attendance_type']) {
                case 'normal':
                    $summary['work_days']++;
                    break;
                case 'late':
                    $summary['work_days']++;
                    $summary['late_count']++;
                    break;
                case 'early_leave':
                    $summary['work_days']++;
                    $summary['early_leave_count']++;
                    break;
                case 'absence':
                    $summary['absence_count']++;
                    break;
                case 'paid_leave':
                    $summary['paid_leave_count']++;
                    break;
            }
            
            // 勤務時間計算
            if ($record['clock_in'] && $record['clock_out']) {
                $hours = $this->db->calculate_work_hours(
                    $record['clock_in'],
                    $record['clock_out'],
                    $record['break_time'] ?? 0
                );
                
                $summary['total_hours'] += $hours;
                
                // 残業時間
                if ($hours > 8) {
                    $summary['overtime_hours'] += ($hours - 8);
                }
            }
        }
        
        // 平均勤務時間
        if ($summary['work_days'] > 0) {
            $summary['average_work_hours'] = round($summary['total_hours'] / $summary['work_days'], 1);
        }
        
        // 出勤率
        if ($work_days_expected > 0) {
            $summary['attendance_rate'] = round(
                (($summary['work_days'] + $summary['paid_leave_count']) / $work_days_expected) * 100,
                1
            );
        }
        
        return $summary;
    }
    
    /**
     * 予定勤務日数の計算
     */
    private function calculate_expected_work_days($start_date, $end_date) {
        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        $end->modify('+1 day');
        
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end);
        
        $work_days = 0;
        foreach ($period as $date) {
            $day_of_week = $date->format('w');
            // 土日を除く
            if ($day_of_week != 0 && $day_of_week != 6) {
                $work_days++;
            }
        }
        
        // 祝日を除く（簡易実装）
        // TODO: 祝日マスタを用意して正確に計算
        
        return $work_days;
    }
    
    // ===============================================
    // 通知
    // ===============================================
    
    /**
     * 打刻通知の送信
     */
    private function send_punch_notification($employee_id, $type, $timestamp) {
        // 通知クラスがあれば使用
        if ($this->notification) {
            $this->notification->send_punch_notification($employee_id, $type, $timestamp);
            return;
        }
        
        // 管理者メールアドレスを取得
        $admin_emails = $this->db->get_setting('admin_emails');
        
        if (empty($admin_emails)) {
            return;
        }
        
        $employee = $this->db->get_employee($employee_id);
        $time = date('H:i', strtotime($timestamp));
        $type_label = $type === 'in' ? '出勤' : '退勤';
        
        $subject = "【EZ CRAFT】{$type_label}通知 - {$employee['name']}";
        
        $message = "
社員の{$type_label}打刻がありました。

━━━━━━━━━━━━━━━━━━━━
社員コード: {$employee['employee_code']}
氏名: {$employee['name']}
{$type_label}時刻: {$time}
━━━━━━━━━━━━━━━━━━━━

管理画面で詳細を確認:
" . admin_url('admin.php?page=ezcraft-timecard') . "
        ";
        
        foreach ($admin_emails as $email) {
            wp_mail($email, $subject, $message);
        }
    }
    
    /**
     * 日次勤怠チェック
     */
    public function check_daily_attendance() {
        $today = current_time('Y-m-d');
        $employees = $this->db->get_all_employees(array('status' => 'active'));
        
        $missing_clock_out = array();
        $absent_employees = array();
        
        foreach ($employees as $employee) {
            $record = $this->db->get_timecard_by_date($employee['id'], $today);
            
            if (!$record) {
                // 欠勤
                $absent_employees[] = $employee;
            } elseif ($record['clock_in'] && !$record['clock_out']) {
                // 退勤打刻忘れ
                $missing_clock_out[] = $employee;
            }
        }
        
        // 通知送信
        if (!empty($missing_clock_out) || !empty($absent_employees)) {
            $this->send_daily_attendance_report($missing_clock_out, $absent_employees);
        }
    }
    
    /**
     * 日次勤怠レポート送信
     */
    private function send_daily_attendance_report($missing_clock_out, $absent_employees) {
        $admin_emails = $this->db->get_setting('admin_emails');
        
        if (empty($admin_emails)) {
            return;
        }
        
        $subject = '【EZ CRAFT】本日の勤怠状況レポート';
        
        $message = "本日の勤怠状況をお知らせします。\n\n";
        
        if (!empty($missing_clock_out)) {
            $message .= "■ 退勤打刻忘れ\n";
            foreach ($missing_clock_out as $employee) {
                $message .= "・{$employee['name']} ({$employee['employee_code']})\n";
            }
            $message .= "\n";
        }
        
        if (!empty($absent_employees)) {
            $message .= "■ 欠勤\n";
            foreach ($absent_employees as $employee) {
                $message .= "・{$employee['name']} ({$employee['employee_code']})\n";
            }
        }
        
        $message .= "\n管理画面で詳細を確認:\n" . admin_url('admin.php?page=ezcraft-timecard');
        
        foreach ($admin_emails as $email) {
            wp_mail($email, $subject, $message);
        }
    }
    
    // ===============================================
    // オフライン同期
    // ===============================================
    
    /**
     * オフラインデータの同期
     */
    public function sync_offline_data($data) {
        $results = array(
            'success' => 0,
            'failed' => 0,
            'errors' => array()
        );
        
        foreach ($data as $item) {
            if (!isset($item['employee_id']) || !isset($item['type']) || !isset($item['timestamp'])) {
                $results['failed']++;
                $results['errors'][] = 'データ形式が不正です';
                continue;
            }
            
            $result = $this->punch_time(
                $item['employee_id'],
                $item['type'],
                $item['timestamp'],
                $item['location'] ?? null
            );
            
            if (is_wp_error($result)) {
                $results['failed']++;
                $results['errors'][] = $result->get_error_message();
            } else {
                $results['success']++;
            }
        }
        
        return $results;
    }
    
    // ===============================================
    // ユーティリティ
    // ===============================================
    
    /**
     * 曜日を日本語で取得
     */
    private function get_japanese_day_of_week($date) {
        $days = array('日', '月', '火', '水', '木', '金', '土');
        $day_of_week = date('w', strtotime($date));
        return $days[$day_of_week];
    }
    
    /**
     * 勤怠ステータスラベル取得
     */
    private function get_attendance_status_label($status) {
        $labels = array(
            'normal' => '通常出勤',
            'late' => '遅刻',
            'early_leave' => '早退',
            'absence' => '欠勤',
            'paid_leave' => '有給休暇',
            'sick_leave' => '病欠',
            'special_leave' => '特別休暇'
        );
        
        return $labels[$status] ?? $status;
    }
    
    /**
     * 位置情報の記録
     */
    private function record_location($employee_id, $date, $type, $location) {
        $option_key = 'ezcraft_location_' . $employee_id . '_' . $date . '_' . $type;
        update_option($option_key, array(
            'latitude' => $location['latitude'],
            'longitude' => $location['longitude'],
            'timestamp' => current_time('mysql')
        ), false);
    }
    
    /**
     * 位置情報の取得
     */
    private function get_punch_location($employee_id, $date) {
        $location_in = get_option('ezcraft_location_' . $employee_id . '_' . $date . '_in');
        $location_out = get_option('ezcraft_location_' . $employee_id . '_' . $date . '_out');
        
        $locations = array();
        
        if ($location_in) {
            $locations['clock_in'] = $location_in;
        }
        if ($location_out) {
            $locations['clock_out'] = $location_out;
        }
        
        return !empty($locations) ? $locations : null;
    }
    
    // ===============================================
    // Ajax ハンドラー
    // ===============================================
    
    /**
     * Ajax: 打刻
     */
    public function ajax_punch_time() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        $type = sanitize_text_field($_POST['type']);
        $timestamp = isset($_POST['timestamp']) ? sanitize_text_field($_POST['timestamp']) : null;
        
        $location = null;
        if (isset($_POST['location'])) {
            $location = array(
                'latitude' => floatval($_POST['location']['latitude']),
                'longitude' => floatval($_POST['location']['longitude'])
            );
        }
        
        $result = $this->punch_time($employee_id, $type, $timestamp, $location);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * Ajax: 休憩時間
     */
    public function ajax_break_time() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        $action = sanitize_text_field($_POST['break_action']);
        $timestamp = isset($_POST['timestamp']) ? sanitize_text_field($_POST['timestamp']) : null;
        
        $result = $this->record_break_time($employee_id, $action, $timestamp);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * Ajax: 本日のタイムカード取得
     */
    public function ajax_get_today_timecard() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        
        $record = $this->get_today_record($employee_id);
        $status = $this->get_today_status($employee_id);
        
        wp_send_json_success(array(
            'record' => $record,
            'status' => $status
        ));
    }
    
    /**
     * Ajax: 勤怠履歴取得
     */
    public function ajax_get_attendance_history() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        $year = intval($_POST['year']);
        $month = intval($_POST['month']);
        
        $history = $this->get_attendance_history($employee_id, $year, $month);
        
        wp_send_json_success($history);
    }
    
    /**
     * Ajax: 勤怠詳細取得
     */
    public function ajax_get_attendance_detail() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        $date = sanitize_text_field($_POST['date']);
        
        $detail = $this->get_attendance_detail($employee_id, $date);
        
        if ($detail) {
            wp_send_json_success($detail);
        } else {
            wp_send_json_error(array('message' => 'データが見つかりません。'));
        }
    }
    
    /**
     * Ajax: オフラインデータ同期
     */
    public function ajax_sync_offline_data() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $data = json_decode(stripslashes($_POST['data']), true);
        
        if (!is_array($data)) {
            wp_send_json_error(array('message' => 'データ形式が不正です。'));
        }
        
        $result = $this->sync_offline_data($data);
        
        wp_send_json_success($result);
    }
    
    /**
     * Ajax: タイムカード取得（管理者）
     */
    public function ajax_admin_get_timecard() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '権限がありません。'));
        }
        
        $timecard_id = intval($_POST['timecard_id']);
        
        // タイムカードと社員情報を結合して取得
        global $wpdb;
        $sql = $wpdb->prepare(
            "SELECT t.*, e.name as employeeName 
            FROM {$this->db->table_timecard} t
            LEFT JOIN {$this->db->table_employees} e ON t.employee_id = e.id
            WHERE t.id = %d",
            $timecard_id
        );
        
        $timecard = $wpdb->get_row($sql, ARRAY_A);
        
        if ($timecard) {
            // 時刻をフォーマット
            if ($timecard['clock_in']) {
                $timecard['clockIn'] = date('H:i', strtotime($timecard['clock_in']));
            }
            if ($timecard['clock_out']) {
                $timecard['clockOut'] = date('H:i', strtotime($timecard['clock_out']));
            }
            $timecard['breakTime'] = $timecard['break_time'] ?? 0;
            $timecard['attendanceType'] = $timecard['attendance_type'];
            
            wp_send_json_success($timecard);
        } else {
            wp_send_json_error(array('message' => 'データが見つかりません。'));
        }
    }
    
    /**
     * Ajax: タイムカード更新（管理者）
     */
    public function ajax_admin_update_timecard() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '権限がありません。'));
        }
        
        parse_str($_POST['data'], $data);
        
        $timecard_id = intval($data['timecard_id']);
        
        $update_data = array(
            'date' => sanitize_text_field($data['date']),
            'clock_in' => !empty($data['clock_in']) ? $data['date'] . ' ' . $data['clock_in'] . ':00' : null,
            'clock_out' => !empty($data['clock_out']) ? $data['date'] . ' ' . $data['clock_out'] . ':00' : null,
            'break_time' => intval($data['break_time']),
            'attendance_type' => sanitize_text_field($data['attendance_type']),
            'notes' => sanitize_textarea_field($data['notes'])
        );
        
        $result = $this->db->update_timecard($timecard_id, $update_data);
        
        if ($result) {
            wp_send_json_success(array('message' => 'タイムカードを更新しました。'));
        } else {
            wp_send_json_error(array('message' => '更新に失敗しました。'));
        }
    }
}