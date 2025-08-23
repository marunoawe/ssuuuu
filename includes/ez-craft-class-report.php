<?php
/**
 * EZ CRAFT勤怠管理システム - 業務報告管理クラス
 * Version: 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 業務報告管理を行うクラス
 */
class EZ_Craft_Report {
    
    /**
     * データベースインスタンス
     */
    private $db;
    
    /**
     * 報告フィールド設定
     */
    private $report_fields;
    
    /**
     * コンストラクタ
     */
    public function __construct() {
        $this->db = new EZ_Craft_Database();
        $this->init_hooks();
        $this->load_report_fields();
    }
    
    /**
     * フックの初期化
     */
    private function init_hooks() {
        // Ajax ハンドラー（社員用）
        add_action('wp_ajax_ezcraft_submit_report', array($this, 'ajax_submit_report'));
        add_action('wp_ajax_ezcraft_get_report_form', array($this, 'ajax_get_report_form'));
        add_action('wp_ajax_ezcraft_get_my_reports', array($this, 'ajax_get_my_reports'));
        add_action('wp_ajax_ezcraft_get_report_detail', array($this, 'ajax_get_report_detail'));
        add_action('wp_ajax_ezcraft_save_draft_report', array($this, 'ajax_save_draft_report'));
        
        // Ajax ハンドラー（管理者用）
        add_action('wp_ajax_ezcraft_get_all_reports', array($this, 'ajax_admin_get_all_reports'));
        add_action('wp_ajax_ezcraft_update_report_status', array($this, 'ajax_admin_update_report_status'));
        add_action('wp_ajax_ezcraft_get_report_by_id', array($this, 'ajax_admin_get_report'));
        add_action('wp_ajax_ezcraft_update_report_fields', array($this, 'ajax_admin_update_fields'));
        add_action('wp_ajax_ezcraft_export_reports_csv', array($this, 'ajax_admin_export_csv'));
        add_action('wp_ajax_ezcraft_bulk_check_reports', array($this, 'ajax_admin_bulk_check'));
        
        // Cron ジョブ
        add_action('ezcraft_daily_report_reminder', array($this, 'send_daily_report_reminder'));
        add_action('ezcraft_weekly_report_summary', array($this, 'send_weekly_summary'));
        
        // スケジュール設定
        if (!wp_next_scheduled('ezcraft_daily_report_reminder')) {
            wp_schedule_event(strtotime('today 17:00'), 'daily', 'ezcraft_daily_report_reminder');
        }
        
        if (!wp_next_scheduled('ezcraft_weekly_report_summary')) {
            wp_schedule_event(strtotime('next monday 09:00'), 'weekly', 'ezcraft_weekly_report_summary');
        }
    }
    
    /**
     * 報告フィールドの読み込み
     */
    private function load_report_fields() {
        $this->report_fields = $this->db->get_setting('report_fields');
        
        if (!$this->report_fields) {
            // デフォルトフィールド
            $this->report_fields = array(
                array(
                    'id' => 'today_work',
                    'label' => '今日の業務内容',
                    'type' => 'textarea',
                    'required' => true,
                    'placeholder' => '本日行った業務内容を記入してください',
                    'rows' => 5
                ),
                array(
                    'id' => 'tomorrow_plan',
                    'label' => '明日の予定',
                    'type' => 'textarea',
                    'required' => true,
                    'placeholder' => '明日の予定を記入してください',
                    'rows' => 5
                ),
                array(
                    'id' => 'notes',
                    'label' => '連絡事項',
                    'type' => 'textarea',
                    'required' => false,
                    'placeholder' => '連絡事項があれば記入してください',
                    'rows' => 3
                ),
                array(
                    'id' => 'issues',
                    'label' => '課題・問題点',
                    'type' => 'textarea',
                    'required' => false,
                    'placeholder' => '課題や問題点があれば記入してください',
                    'rows' => 3
                ),
                array(
                    'id' => 'achievement',
                    'label' => '達成度',
                    'type' => 'select',
                    'required' => false,
                    'options' => array(
                        '100' => '100% - 完了',
                        '80' => '80% - ほぼ完了',
                        '60' => '60% - 進行中',
                        '40' => '40% - 遅れあり',
                        '20' => '20% - 大幅に遅延'
                    )
                )
            );
            
            // 設定として保存
            $this->db->update_setting('report_fields', $this->report_fields);
        }
    }
    
    // ===============================================
    // 業務報告の投稿・管理
    // ===============================================
    
    /**
     * 業務報告の提出
     */
    public function submit_report($employee_id, $data, $is_draft = false) {
        // バリデーション
        $validation = $this->validate_report_data($data);
        if (is_wp_error($validation)) {
            return $validation;
        }
        
        // 報告日の設定
        if (!isset($data['report_date'])) {
            $data['report_date'] = current_time('Y-m-d');
        }
        
        // 既存のレポートをチェック
        $existing = $this->db->get_report_by_date($employee_id, $data['report_date']);
        
        if ($existing && !$is_draft) {
            return new WP_Error('already_submitted', '本日の業務報告は既に提出済みです。');
        }
        
        // データの整形
        $report_data = array(
            'report_date' => $data['report_date'],
            'today_work' => sanitize_textarea_field($data['today_work']),
            'tomorrow_plan' => sanitize_textarea_field($data['tomorrow_plan']),
            'notes' => sanitize_textarea_field($data['notes'] ?? ''),
            'custom_fields' => array()
        );
        
        // カスタムフィールドの処理
        foreach ($this->report_fields as $field) {
            if (isset($data[$field['id']]) && !in_array($field['id'], array('today_work', 'tomorrow_plan', 'notes'))) {
                $report_data['custom_fields'][$field['id']] = $this->sanitize_field_value($data[$field['id']], $field['type']);
            }
        }
        
        // 保存
        $result = $this->db->add_report($employee_id, $report_data);
        
        if (!$result) {
            return new WP_Error('save_failed', '業務報告の保存に失敗しました。');
        }
        
        // 下書きでない場合は通知
        if (!$is_draft) {
            $this->send_report_notification($employee_id, $result);
        }
        
        return array(
            'success' => true,
            'report_id' => $result,
            'message' => $is_draft ? '下書きを保存しました。' : '業務報告を提出しました。'
        );
    }
    
    /**
     * 報告データのバリデーション
     */
    private function validate_report_data($data) {
        $errors = array();
        
        foreach ($this->report_fields as $field) {
            if ($field['required'] && empty($data[$field['id']])) {
                $errors[] = $field['label'] . 'は必須項目です。';
            }
            
            // 型別のバリデーション
            if (!empty($data[$field['id']])) {
                switch ($field['type']) {
                    case 'email':
                        if (!is_email($data[$field['id']])) {
                            $errors[] = $field['label'] . 'の形式が正しくありません。';
                        }
                        break;
                    case 'number':
                        if (!is_numeric($data[$field['id']])) {
                            $errors[] = $field['label'] . 'は数値で入力してください。';
                        }
                        break;
                    case 'url':
                        if (!filter_var($data[$field['id']], FILTER_VALIDATE_URL)) {
                            $errors[] = $field['label'] . 'のURLが正しくありません。';
                        }
                        break;
                    case 'date':
                        if (!strtotime($data[$field['id']])) {
                            $errors[] = $field['label'] . 'の日付が正しくありません。';
                        }
                        break;
                }
            }
        }
        
        if (!empty($errors)) {
            return new WP_Error('validation_error', implode("\n", $errors));
        }
        
        return true;
    }
    
    /**
     * フィールド値のサニタイズ
     */
    private function sanitize_field_value($value, $type) {
        switch ($type) {
            case 'text':
            case 'email':
            case 'url':
            case 'select':
            case 'radio':
                return sanitize_text_field($value);
            case 'textarea':
                return sanitize_textarea_field($value);
            case 'number':
                return intval($value);
            case 'checkbox':
                return is_array($value) ? array_map('sanitize_text_field', $value) : sanitize_text_field($value);
            case 'date':
            case 'time':
            case 'datetime':
                return sanitize_text_field($value);
            default:
                return sanitize_text_field($value);
        }
    }
    
    // ===============================================
    // 報告の取得・表示
    // ===============================================
    
    /**
     * 業務報告の取得
     */
    public function get_report($report_id) {
        $report = $this->db->get_report($report_id);
        
        if (!$report) {
            return null;
        }
        
        // カスタムフィールドのデコード
        if (!empty($report['custom_fields'])) {
            $report['custom_fields'] = json_decode($report['custom_fields'], true);
        } else {
            $report['custom_fields'] = array();
        }
        
        // フィールド情報を追加
        $report['fields'] = $this->get_report_fields_with_values($report);
        
        return $report;
    }
    
    /**
     * 社員の報告一覧取得
     */
    public function get_employee_reports($employee_id, $args = array()) {
        $defaults = array(
            'limit' => 30,
            'offset' => 0,
            'start_date' => date('Y-m-01'), // 今月初日
            'end_date' => date('Y-m-t'),    // 今月末日
            'orderby' => 'report_date',
            'order' => 'DESC'
        );
        
        $args = wp_parse_args($args, $defaults);
        $args['employee_id'] = $employee_id;
        
        $reports = $this->db->get_reports($args);
        
        // データの整形
        foreach ($reports as &$report) {
            $report['formatted_date'] = date('n月j日', strtotime($report['report_date']));
            $report['day_of_week'] = $this->get_japanese_day_of_week($report['report_date']);
            $report['status_label'] = $report['is_checked'] ? '確認済み' : '未確認';
            
            // カスタムフィールドのデコード
            if (!empty($report['custom_fields'])) {
                $report['custom_fields'] = json_decode($report['custom_fields'], true);
            }
        }
        
        return $reports;
    }
    
    /**
     * 今日の報告状態を確認
     */
    public function get_today_report_status($employee_id) {
        $today = current_time('Y-m-d');
        $report = $this->db->get_report_by_date($employee_id, $today);
        
        if (!$report) {
            return array(
                'submitted' => false,
                'message' => '本日の業務報告はまだ提出されていません。'
            );
        }
        
        return array(
            'submitted' => true,
            'is_checked' => $report['is_checked'],
            'submitted_at' => $report['created_at'],
            'message' => $report['is_checked'] ? '本日の業務報告は確認済みです。' : '本日の業務報告は提出済みです。'
        );
    }
    
    /**
     * フィールドと値を結合
     */
    private function get_report_fields_with_values($report) {
        $fields_with_values = array();
        
        foreach ($this->report_fields as $field) {
            $field_data = $field;
            
            // 値の設定
            if (in_array($field['id'], array('today_work', 'tomorrow_plan', 'notes'))) {
                $field_data['value'] = $report[$field['id']] ?? '';
            } else {
                $field_data['value'] = $report['custom_fields'][$field['id']] ?? '';
            }
            
            $fields_with_values[] = $field_data;
        }
        
        return $fields_with_values;
    }
    
    // ===============================================
    // 報告の確認・管理（管理者用）
    // ===============================================
    
    /**
     * 報告の確認状態を更新
     */
    public function update_report_status($report_id, $is_checked, $admin_id = null) {
        if (!$admin_id) {
            $admin_id = get_current_user_id();
        }
        
        $result = $this->db->update_report_check_status($report_id, $is_checked, $admin_id);
        
        if (!$result) {
            return new WP_Error('update_failed', 'ステータスの更新に失敗しました。');
        }
        
        // 確認完了通知
        if ($is_checked) {
            $report = $this->db->get_report($report_id);
            $this->send_report_checked_notification($report['employee_id'], $report_id);
        }
        
        return array(
            'success' => true,
            'message' => $is_checked ? '確認済みにしました。' : '未確認に戻しました。'
        );
    }
    
    /**
     * 一括確認
     */
    public function bulk_check_reports($report_ids, $admin_id = null) {
        if (!$admin_id) {
            $admin_id = get_current_user_id();
        }
        
        $success_count = 0;
        $failed_count = 0;
        
        foreach ($report_ids as $report_id) {
            $result = $this->db->update_report_check_status($report_id, true, $admin_id);
            if ($result) {
                $success_count++;
            } else {
                $failed_count++;
            }
        }
        
        return array(
            'success' => $failed_count === 0,
            'success_count' => $success_count,
            'failed_count' => $failed_count,
            'message' => "{$success_count}件の報告を確認済みにしました。"
        );
    }
    
    /**
     * 全報告の取得（管理者用）
     */
    public function get_all_reports($args = array()) {
        $defaults = array(
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-t'),
            'is_checked' => null,
            'orderby' => 'report_date',
            'order' => 'DESC',
            'limit' => 50,
            'offset' => 0
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $reports = $this->db->get_reports($args);
        
        // データの整形
        foreach ($reports as &$report) {
            $report['formatted_date'] = date('Y年n月j日', strtotime($report['report_date']));
            $report['day_of_week'] = $this->get_japanese_day_of_week($report['report_date']);
            $report['status_label'] = $report['is_checked'] ? '確認済み' : '未確認';
            $report['checked_date'] = $report['checked_at'] ? date('n/j H:i', strtotime($report['checked_at'])) : '';
            
            // 要約を作成
            $report['summary'] = mb_substr($report['today_work'], 0, 100) . (mb_strlen($report['today_work']) > 100 ? '...' : '');
        }
        
        return $reports;
    }
    
    // ===============================================
    // フィールド管理（管理者用）
    // ===============================================
    
    /**
     * 報告フィールドの更新
     */
    public function update_report_fields($fields) {
        // バリデーション
        foreach ($fields as $field) {
            if (empty($field['id']) || empty($field['label']) || empty($field['type'])) {
                return new WP_Error('invalid_field', 'フィールドの設定が不正です。');
            }
        }
        
        // 保存
        $result = $this->db->update_setting('report_fields', $fields);
        
        if (!$result) {
            return new WP_Error('save_failed', 'フィールドの保存に失敗しました。');
        }
        
        // キャッシュをクリア
        $this->report_fields = $fields;
        
        return array(
            'success' => true,
            'message' => 'フィールド設定を更新しました。'
        );
    }
    
    /**
     * フィールドタイプ一覧
     */
    public function get_available_field_types() {
        return array(
            'text' => 'テキスト',
            'textarea' => 'テキストエリア',
            'number' => '数値',
            'email' => 'メールアドレス',
            'url' => 'URL',
            'select' => '選択リスト',
            'radio' => 'ラジオボタン',
            'checkbox' => 'チェックボックス',
            'date' => '日付',
            'time' => '時刻',
            'datetime' => '日時',
            'file' => 'ファイル'
        );
    }
    
    // ===============================================
    // 統計・レポート
    // ===============================================
    
    /**
     * 提出率の計算
     */
    public function calculate_submission_rate($start_date, $end_date) {
        $employees = $this->db->get_all_employees(array('status' => 'active'));
        $total_employees = count($employees);
        
        if ($total_employees === 0) {
            return 0;
        }
        
        // 期間内の営業日数を計算
        $work_days = $this->calculate_work_days($start_date, $end_date);
        $expected_reports = $total_employees * $work_days;
        
        // 実際の提出数
        $reports = $this->db->get_reports(array(
            'start_date' => $start_date,
            'end_date' => $end_date
        ));
        
        $actual_reports = count($reports);
        
        if ($expected_reports === 0) {
            return 0;
        }
        
        return round(($actual_reports / $expected_reports) * 100, 1);
    }
    
    /**
     * 社員別の提出状況
     */
    public function get_submission_status_by_employee($start_date, $end_date) {
        $employees = $this->db->get_all_employees(array('status' => 'active'));
        $work_days = $this->calculate_work_days($start_date, $end_date);
        
        $status = array();
        
        foreach ($employees as $employee) {
            $reports = $this->db->get_reports(array(
                'employee_id' => $employee['id'],
                'start_date' => $start_date,
                'end_date' => $end_date
            ));
            
            $status[] = array(
                'employee_id' => $employee['id'],
                'employee_name' => $employee['name'],
                'employee_code' => $employee['employee_code'],
                'expected' => $work_days,
                'submitted' => count($reports),
                'rate' => $work_days > 0 ? round((count($reports) / $work_days) * 100, 1) : 0
            );
        }
        
        // 提出率でソート
        usort($status, function($a, $b) {
            return $b['rate'] <=> $a['rate'];
        });
        
        return $status;
    }
    
    /**
     * 営業日数の計算
     */
    private function calculate_work_days($start_date, $end_date) {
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
        
        return $work_days;
    }
    
    // ===============================================
    // 通知
    // ===============================================
    
    /**
     * 報告提出通知
     */
    private function send_report_notification($employee_id, $report_id) {
        $employee = $this->db->get_employee($employee_id);
        $report = $this->get_report($report_id);
        
        // 管理者メールアドレスを取得
        $admin_emails = $this->db->get_setting('admin_emails');
        
        if (empty($admin_emails)) {
            return;
        }
        
        $subject = "【EZ CRAFT】業務報告提出 - {$employee['name']}";
        
        $message = "
業務報告が提出されました。

━━━━━━━━━━━━━━━━━━━━
■ 提出者
社員コード: {$employee['employee_code']}
氏名: {$employee['name']}
報告日: {$report['report_date']}

■ 今日の業務内容
{$report['today_work']}

■ 明日の予定
{$report['tomorrow_plan']}

■ 連絡事項
{$report['notes']}
━━━━━━━━━━━━━━━━━━━━

管理画面で詳細を確認:
" . admin_url('admin.php?page=ezcraft-reports&report_id=' . $report_id) . "
        ";
        
        foreach ($admin_emails as $email) {
            wp_mail($email, $subject, $message);
        }
    }
    
    /**
     * 日次リマインダー
     */
    public function send_daily_report_reminder() {
        $today = current_time('Y-m-d');
        $employees = $this->db->get_all_employees(array('status' => 'active'));
        
        foreach ($employees as $employee) {
            // 本日の報告を確認
            $report = $this->db->get_report_by_date($employee['id'], $today);
            
            if (!$report && !empty($employee['email'])) {
                $this->send_reminder_email($employee);
            }
        }
    }
    
    /**
     * リマインダーメール送信
     */
    private function send_reminder_email($employee) {
        $subject = '【EZ CRAFT】業務報告提出のお願い';
        
        $message = "
{$employee['name']} 様

本日の業務報告がまだ提出されていません。
業務終了後に必ず提出してください。

ログインURL: " . home_url('/attendance/report') . "

---
株式会社EZ CRAFT
勤怠管理システム
        ";
        
        wp_mail($employee['email'], $subject, $message);
    }
    
    /**
     * 週次サマリー送信
     */
    public function send_weekly_summary() {
        $start_date = date('Y-m-d', strtotime('last monday'));
        $end_date = date('Y-m-d', strtotime('last sunday'));
        
        // 提出状況を集計
        $submission_rate = $this->calculate_submission_rate($start_date, $end_date);
        $employee_status = $this->get_submission_status_by_employee($start_date, $end_date);
        
        // 管理者メールアドレスを取得
        $admin_emails = $this->db->get_setting('admin_emails');
        
        if (empty($admin_emails)) {
            return;
        }
        
        $subject = '【EZ CRAFT】週次業務報告サマリー';
        
        $message = "
先週の業務報告提出状況をお知らせします。

期間: {$start_date} ～ {$end_date}
全体提出率: {$submission_rate}%

■ 社員別提出状況
";
        
        foreach ($employee_status as $status) {
            $message .= "・{$status['employee_name']}: {$status['submitted']}/{$status['expected']}件 ({$status['rate']}%)\n";
        }
        
        $message .= "\n詳細は管理画面でご確認ください:\n" . admin_url('admin.php?page=ezcraft-reports');
        
        foreach ($admin_emails as $email) {
            wp_mail($email, $subject, $message);
        }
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
     * HTMLフォームの生成
     */
    public function generate_report_form($employee_id = null, $date = null) {
        if (!$date) {
            $date = current_time('Y-m-d');
        }
        
        $existing = null;
        if ($employee_id) {
            $existing = $this->db->get_report_by_date($employee_id, $date);
        }
        
        $html = '<form id="report-form" class="ez-report-form">';
        $html .= '<input type="hidden" name="report_date" value="' . esc_attr($date) . '">';
        
        foreach ($this->report_fields as $field) {
            $value = '';
            if ($existing) {
                if (in_array($field['id'], array('today_work', 'tomorrow_plan', 'notes'))) {
                    $value = $existing[$field['id']] ?? '';
                } else {
                    $custom_fields = json_decode($existing['custom_fields'], true);
                    $value = $custom_fields[$field['id']] ?? '';
                }
            }
            
            $html .= $this->generate_field_html($field, $value);
        }
        
        $html .= '<div class="ez-form-group">';
        $html .= '<button type="submit" class="ez-btn ez-btn-primary">';
        $html .= '<i class="fas fa-paper-plane"></i> 送信';
        $html .= '</button>';
        $html .= '<button type="button" class="ez-btn ez-btn-secondary" id="save-draft">';
        $html .= '<i class="fas fa-save"></i> 下書き保存';
        $html .= '</button>';
        $html .= '</div>';
        
        $html .= '</form>';
        
        return $html;
    }
    
    /**
     * フィールドHTMLの生成
     */
    private function generate_field_html($field, $value = '') {
        $required = $field['required'] ? 'required' : '';
        $html = '<div class="ez-form-group">';
        $html .= '<label class="ez-form-label" for="' . esc_attr($field['id']) . '">';
        $html .= esc_html($field['label']);
        if ($field['required']) {
            $html .= ' <span class="required">*</span>';
        }
        $html .= '</label>';
        
        switch ($field['type']) {
            case 'text':
            case 'email':
            case 'url':
            case 'number':
            case 'date':
            case 'time':
            case 'datetime':
                $html .= '<input type="' . esc_attr($field['type']) . '" ';
                $html .= 'id="' . esc_attr($field['id']) . '" ';
                $html .= 'name="' . esc_attr($field['id']) . '" ';
                $html .= 'class="ez-form-input" ';
                $html .= 'value="' . esc_attr($value) . '" ';
                $html .= 'placeholder="' . esc_attr($field['placeholder'] ?? '') . '" ';
                $html .= $required . '>';
                break;
                
            case 'textarea':
                $rows = $field['rows'] ?? 5;
                $html .= '<textarea ';
                $html .= 'id="' . esc_attr($field['id']) . '" ';
                $html .= 'name="' . esc_attr($field['id']) . '" ';
                $html .= 'class="ez-form-textarea" ';
                $html .= 'rows="' . esc_attr($rows) . '" ';
                $html .= 'placeholder="' . esc_attr($field['placeholder'] ?? '') . '" ';
                $html .= $required . '>';
                $html .= esc_textarea($value);
                $html .= '</textarea>';
                break;
                
            case 'select':
                $html .= '<select ';
                $html .= 'id="' . esc_attr($field['id']) . '" ';
                $html .= 'name="' . esc_attr($field['id']) . '" ';
                $html .= 'class="ez-form-control" ';
                $html .= $required . '>';
                $html .= '<option value="">選択してください</option>';
                
                if (!empty($field['options'])) {
                    foreach ($field['options'] as $option_value => $option_label) {
                        $selected = $value == $option_value ? 'selected' : '';
                        $html .= '<option value="' . esc_attr($option_value) . '" ' . $selected . '>';
                        $html .= esc_html($option_label);
                        $html .= '</option>';
                    }
                }
                
                $html .= '</select>';
                break;
                
            case 'radio':
                if (!empty($field['options'])) {
                    foreach ($field['options'] as $option_value => $option_label) {
                        $checked = $value == $option_value ? 'checked' : '';
                        $html .= '<div class="ez-radio">';
                        $html .= '<input type="radio" ';
                        $html .= 'id="' . esc_attr($field['id'] . '_' . $option_value) . '" ';
                        $html .= 'name="' . esc_attr($field['id']) . '" ';
                        $html .= 'value="' . esc_attr($option_value) . '" ';
                        $html .= $checked . ' ' . $required . '>';
                        $html .= '<label for="' . esc_attr($field['id'] . '_' . $option_value) . '">';
                        $html .= esc_html($option_label);
                        $html .= '</label>';
                        $html .= '</div>';
                    }
                }
                break;
                
            case 'checkbox':
                $values = is_array($value) ? $value : array($value);
                if (!empty($field['options'])) {
                    foreach ($field['options'] as $option_value => $option_label) {
                        $checked = in_array($option_value, $values) ? 'checked' : '';
                        $html .= '<div class="ez-checkbox">';
                        $html .= '<input type="checkbox" ';
                        $html .= 'id="' . esc_attr($field['id'] . '_' . $option_value) . '" ';
                        $html .= 'name="' . esc_attr($field['id']) . '[]" ';
                        $html .= 'value="' . esc_attr($option_value) . '" ';
                        $html .= $checked . '>';
                        $html .= '<label for="' . esc_attr($field['id'] . '_' . $option_value) . '">';
                        $html .= esc_html($option_label);
                        $html .= '</label>';
                        $html .= '</div>';
                    }
                }
                break;
        }
        
        $html .= '</div>';
        
        return $html;
    }
    
    // ===============================================
    // Ajax ハンドラー
    // ===============================================
    
    /**
     * Ajax: 業務報告提出
     */
    public function ajax_submit_report() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        
        if (!$employee_id) {
            wp_send_json_error(array('message' => 'ログインが必要です。'));
        }
        
        // FormDataを解析
        $data = $_POST;
        unset($data['action'], $data['nonce'], $data['employee_id']);
        
        $result = $this->submit_report($employee_id, $data);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * Ajax: 報告フォーム取得
     */
    public function ajax_get_report_form() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        $date = sanitize_text_field($_POST['date'] ?? '');
        
        $form_html = $this->generate_report_form($employee_id, $date);
        
        wp_send_json_success(array('html' => $form_html));
    }
    
    /**
     * Ajax: 自分の報告一覧取得
     */
    public function ajax_get_my_reports() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        $year = intval($_POST['year'] ?? date('Y'));
        $month = intval($_POST['month'] ?? date('n'));
        
        $start_date = sprintf('%04d-%02d-01', $year, $month);
        $end_date = date('Y-m-t', strtotime($start_date));
        
        $reports = $this->get_employee_reports($employee_id, array(
            'start_date' => $start_date,
            'end_date' => $end_date
        ));
        
        wp_send_json_success($reports);
    }
    
    /**
     * Ajax: ステータス更新（管理者）
     */
    public function ajax_admin_update_report_status() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '権限がありません。'));
        }
        
        $report_id = intval($_POST['report_id']);
        $is_checked = $_POST['is_checked'] === '1';
        
        $result = $this->update_report_status($report_id, $is_checked);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success($result);
        }
    }
}