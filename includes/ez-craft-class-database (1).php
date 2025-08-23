<?php
/**
 * EZ CRAFT勤怠管理システム - データベース操作クラス
 * Version: 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * データベース操作を管理するクラス
 */
class EZ_Craft_Database {
    
    /**
     * テーブル名のプレフィックス
     */
    private $prefix;
    
    /**
     * WordPressデータベースオブジェクト
     */
    private $wpdb;
    
    /**
     * テーブル名
     */
    public $table_employees;
    public $table_timecard;
    public $table_reports;
    public $table_settings;
    
    /**
     * コンストラクタ
     */
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->prefix = $wpdb->prefix . 'ezcraft_';
        
        // テーブル名の設定
        $this->table_employees = $this->prefix . 'employees';
        $this->table_timecard = $this->prefix . 'timecard';
        $this->table_reports = $this->prefix . 'reports';
        $this->table_settings = $this->prefix . 'settings';
    }
    
    // ===============================================
    // 社員管理
    // ===============================================
    
    /**
     * 社員を追加
     */
    public function add_employee($data) {
        // 社員コードの生成
        $employee_code = $this->generate_employee_code();
        
        // パスワードの生成とハッシュ化
        $password = $this->generate_password();
        $hashed_password = wp_hash_password($password);
        
        $insert_data = array(
            'employee_code' => $employee_code,
            'name' => sanitize_text_field($data['name']),
            'phone' => sanitize_text_field($data['phone']),
            'address' => sanitize_textarea_field($data['address']),
            'birthdate' => sanitize_text_field($data['birthdate']),
            'password' => $hashed_password,
            'status' => 'active',
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        );
        
        $result = $this->wpdb->insert(
            $this->table_employees,
            $insert_data,
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );
        
        if ($result === false) {
            return new WP_Error('db_error', 'データベースエラーが発生しました');
        }
        
        return array(
            'id' => $this->wpdb->insert_id,
            'employee_code' => $employee_code,
            'password' => $password
        );
    }
    
    /**
     * 社員情報を取得
     */
    public function get_employee($employee_id) {
        $sql = $this->wpdb->prepare(
            "SELECT * FROM {$this->table_employees} WHERE id = %d",
            $employee_id
        );
        
        return $this->wpdb->get_row($sql, ARRAY_A);
    }
    
    /**
     * 社員コードで社員を取得
     */
    public function get_employee_by_code($employee_code) {
        $sql = $this->wpdb->prepare(
            "SELECT * FROM {$this->table_employees} WHERE employee_code = %s",
            $employee_code
        );
        
        return $this->wpdb->get_row($sql, ARRAY_A);
    }
    
    /**
     * 全社員を取得
     */
    public function get_all_employees($args = array()) {
        $defaults = array(
            'status' => '',
            'orderby' => 'name',
            'order' => 'ASC',
            'limit' => -1,
            'offset' => 0,
            'search' => ''
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $sql = "SELECT * FROM {$this->table_employees} WHERE 1=1";
        
        // ステータスフィルター
        if (!empty($args['status'])) {
            $sql .= $this->wpdb->prepare(" AND status = %s", $args['status']);
        }
        
        // 検索
        if (!empty($args['search'])) {
            $search = '%' . $this->wpdb->esc_like($args['search']) . '%';
            $sql .= $this->wpdb->prepare(
                " AND (name LIKE %s OR employee_code LIKE %s OR phone LIKE %s)",
                $search, $search, $search
            );
        }
        
        // 並び順
        $allowed_orderby = array('name', 'employee_code', 'created_at', 'updated_at');
        $orderby = in_array($args['orderby'], $allowed_orderby) ? $args['orderby'] : 'name';
        $order = strtoupper($args['order']) === 'DESC' ? 'DESC' : 'ASC';
        $sql .= " ORDER BY {$orderby} {$order}";
        
        // 制限
        if ($args['limit'] > 0) {
            $sql .= $this->wpdb->prepare(" LIMIT %d OFFSET %d", $args['limit'], $args['offset']);
        }
        
        return $this->wpdb->get_results($sql, ARRAY_A);
    }
    
    /**
     * 社員情報を更新
     */
    public function update_employee($employee_id, $data) {
        $update_data = array();
        $format = array();
        
        // 更新可能なフィールド
        $allowed_fields = array('name', 'phone', 'address', 'birthdate', 'status');
        
        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $update_data[$field] = sanitize_text_field($data[$field]);
                $format[] = '%s';
            }
        }
        
        if (empty($update_data)) {
            return false;
        }
        
        $update_data['updated_at'] = current_time('mysql');
        $format[] = '%s';
        
        $result = $this->wpdb->update(
            $this->table_employees,
            $update_data,
            array('id' => $employee_id),
            $format,
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * 社員の変更申請を保存
     */
    public function save_employee_pending_changes($employee_id, $changes) {
        $update_data = array(
            'pending_changes' => json_encode($changes),
            'updated_at' => current_time('mysql')
        );
        
        $result = $this->wpdb->update(
            $this->table_employees,
            $update_data,
            array('id' => $employee_id),
            array('%s', '%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * 社員を削除
     */
    public function delete_employee($employee_id) {
        // 関連データも削除
        $this->wpdb->delete($this->table_timecard, array('employee_id' => $employee_id), array('%d'));
        $this->wpdb->delete($this->table_reports, array('employee_id' => $employee_id), array('%d'));
        
        // 社員データを削除
        $result = $this->wpdb->delete(
            $this->table_employees,
            array('id' => $employee_id),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * パスワードを更新
     */
    public function update_employee_password($employee_id, $new_password) {
        $hashed_password = wp_hash_password($new_password);
        
        $result = $this->wpdb->update(
            $this->table_employees,
            array(
                'password' => $hashed_password,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $employee_id),
            array('%s', '%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    // ===============================================
    // タイムカード管理
    // ===============================================
    
    /**
     * 打刻記録を追加
     */
    public function punch_time($employee_id, $type, $timestamp = null) {
        if ($timestamp === null) {
            $timestamp = current_time('mysql');
        }
        
        $date = date('Y-m-d', strtotime($timestamp));
        
        // 既存のレコードを確認
        $existing = $this->get_timecard_by_date($employee_id, $date);
        
        if ($existing) {
            // 更新
            if ($type === 'in') {
                $update_data = array('clock_in' => $timestamp);
            } else {
                $update_data = array('clock_out' => $timestamp);
            }
            
            $update_data['updated_at'] = current_time('mysql');
            
            $result = $this->wpdb->update(
                $this->table_timecard,
                $update_data,
                array('id' => $existing['id']),
                array('%s', '%s'),
                array('%d')
            );
        } else {
            // 新規作成
            $insert_data = array(
                'employee_id' => $employee_id,
                'date' => $date,
                'attendance_type' => 'normal',
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            );
            
            if ($type === 'in') {
                $insert_data['clock_in'] = $timestamp;
            } else {
                $insert_data['clock_out'] = $timestamp;
            }
            
            $result = $this->wpdb->insert(
                $this->table_timecard,
                $insert_data,
                array('%d', '%s', '%s', '%s', '%s', '%s')
            );
        }
        
        return $result !== false;
    }
    
    /**
     * 日付でタイムカードを取得
     */
    public function get_timecard_by_date($employee_id, $date) {
        $sql = $this->wpdb->prepare(
            "SELECT * FROM {$this->table_timecard} WHERE employee_id = %d AND date = %s",
            $employee_id,
            $date
        );
        
        return $this->wpdb->get_row($sql, ARRAY_A);
    }
    
    /**
     * タイムカード履歴を取得
     */
    public function get_timecard_history($employee_id, $start_date, $end_date) {
        $sql = $this->wpdb->prepare(
            "SELECT * FROM {$this->table_timecard} 
            WHERE employee_id = %d AND date BETWEEN %s AND %s 
            ORDER BY date DESC",
            $employee_id,
            $start_date,
            $end_date
        );
        
        return $this->wpdb->get_results($sql, ARRAY_A);
    }
    
    /**
     * 月間のタイムカードを取得
     */
    public function get_monthly_timecard($employee_id, $year, $month) {
        $start_date = sprintf('%04d-%02d-01', $year, $month);
        $end_date = date('Y-m-t', strtotime($start_date));
        
        return $this->get_timecard_history($employee_id, $start_date, $end_date);
    }
    
    /**
     * 休憩時間を更新
     */
    public function update_break_time($employee_id, $date, $break_minutes) {
        $existing = $this->get_timecard_by_date($employee_id, $date);
        
        if (!$existing) {
            return false;
        }
        
        $result = $this->wpdb->update(
            $this->table_timecard,
            array(
                'break_time' => $break_minutes,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $existing['id']),
            array('%d', '%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * タイムカードを更新
     */
    public function update_timecard($timecard_id, $data) {
        $update_data = array();
        $format = array();
        
        $allowed_fields = array('date', 'clock_in', 'clock_out', 'break_time', 'attendance_type', 'notes');
        
        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $update_data[$field] = $data[$field];
                $format[] = in_array($field, array('break_time')) ? '%d' : '%s';
            }
        }
        
        if (empty($update_data)) {
            return false;
        }
        
        $update_data['updated_at'] = current_time('mysql');
        $format[] = '%s';
        
        $result = $this->wpdb->update(
            $this->table_timecard,
            $update_data,
            array('id' => $timecard_id),
            $format,
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * 本日の出勤者数を取得
     */
    public function get_today_attendance_count() {
        $today = current_time('Y-m-d');
        
        $sql = $this->wpdb->prepare(
            "SELECT COUNT(DISTINCT employee_id) FROM {$this->table_timecard} 
            WHERE date = %s AND clock_in IS NOT NULL",
            $today
        );
        
        return (int) $this->wpdb->get_var($sql);
    }
    
    /**
     * 勤怠統計を取得
     */
    public function get_attendance_statistics($start_date, $end_date) {
        $sql = $this->wpdb->prepare(
            "SELECT 
                attendance_type,
                COUNT(*) as count
            FROM {$this->table_timecard}
            WHERE date BETWEEN %s AND %s
            GROUP BY attendance_type",
            $start_date,
            $end_date
        );
        
        $results = $this->wpdb->get_results($sql, ARRAY_A);
        
        $statistics = array(
            'normal' => 0,
            'late' => 0,
            'early_leave' => 0,
            'absence' => 0,
            'paid_leave' => 0
        );
        
        foreach ($results as $row) {
            $statistics[$row['attendance_type']] = (int) $row['count'];
        }
        
        return $statistics;
    }
    
    // ===============================================
    // 業務報告管理
    // ===============================================
    
    /**
     * 業務報告を追加
     */
    public function add_report($employee_id, $data) {
        $report_date = isset($data['report_date']) ? $data['report_date'] : current_time('Y-m-d');
        
        // 既存のレポートを確認
        $existing = $this->get_report_by_date($employee_id, $report_date);
        
        if ($existing) {
            // 更新
            return $this->update_report($existing['id'], $data);
        }
        
        $insert_data = array(
            'employee_id' => $employee_id,
            'report_date' => $report_date,
            'today_work' => sanitize_textarea_field($data['today_work']),
            'tomorrow_plan' => sanitize_textarea_field($data['tomorrow_plan']),
            'notes' => sanitize_textarea_field($data['notes']),
            'is_checked' => 0,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        );
        
        // カスタムフィールド
        if (isset($data['custom_fields'])) {
            $insert_data['custom_fields'] = json_encode($data['custom_fields']);
        }
        
        $result = $this->wpdb->insert(
            $this->table_reports,
            $insert_data,
            array('%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s')
        );
        
        return $result !== false ? $this->wpdb->insert_id : false;
    }
    
    /**
     * 日付で業務報告を取得
     */
    public function get_report_by_date($employee_id, $date) {
        $sql = $this->wpdb->prepare(
            "SELECT * FROM {$this->table_reports} WHERE employee_id = %d AND report_date = %s",
            $employee_id,
            $date
        );
        
        return $this->wpdb->get_row($sql, ARRAY_A);
    }
    
    /**
     * 業務報告を取得
     */
    public function get_report($report_id) {
        $sql = $this->wpdb->prepare(
            "SELECT r.*, e.name as employee_name 
            FROM {$this->table_reports} r
            LEFT JOIN {$this->table_employees} e ON r.employee_id = e.id
            WHERE r.id = %d",
            $report_id
        );
        
        return $this->wpdb->get_row($sql, ARRAY_A);
    }
    
    /**
     * 業務報告一覧を取得
     */
    public function get_reports($args = array()) {
        $defaults = array(
            'employee_id' => 0,
            'start_date' => '',
            'end_date' => '',
            'is_checked' => null,
            'orderby' => 'report_date',
            'order' => 'DESC',
            'limit' => 20,
            'offset' => 0
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $sql = "SELECT r.*, e.name as employee_name 
                FROM {$this->table_reports} r
                LEFT JOIN {$this->table_employees} e ON r.employee_id = e.id
                WHERE 1=1";
        
        // 社員フィルター
        if ($args['employee_id'] > 0) {
            $sql .= $this->wpdb->prepare(" AND r.employee_id = %d", $args['employee_id']);
        }
        
        // 日付フィルター
        if (!empty($args['start_date']) && !empty($args['end_date'])) {
            $sql .= $this->wpdb->prepare(
                " AND r.report_date BETWEEN %s AND %s",
                $args['start_date'],
                $args['end_date']
            );
        }
        
        // 確認状態フィルター
        if ($args['is_checked'] !== null) {
            $sql .= $this->wpdb->prepare(" AND r.is_checked = %d", $args['is_checked']);
        }
        
        // 並び順
        $allowed_orderby = array('report_date', 'created_at', 'employee_name');
        $orderby = in_array($args['orderby'], $allowed_orderby) ? $args['orderby'] : 'report_date';
        $order = strtoupper($args['order']) === 'ASC' ? 'ASC' : 'DESC';
        $sql .= " ORDER BY {$orderby} {$order}";
        
        // 制限
        if ($args['limit'] > 0) {
            $sql .= $this->wpdb->prepare(" LIMIT %d OFFSET %d", $args['limit'], $args['offset']);
        }
        
        return $this->wpdb->get_results($sql, ARRAY_A);
    }
    
    /**
     * 業務報告を更新
     */
    public function update_report($report_id, $data) {
        $update_data = array();
        $format = array();
        
        $allowed_fields = array('today_work', 'tomorrow_plan', 'notes', 'custom_fields');
        
        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                if ($field === 'custom_fields') {
                    $update_data[$field] = json_encode($data[$field]);
                } else {
                    $update_data[$field] = sanitize_textarea_field($data[$field]);
                }
                $format[] = '%s';
            }
        }
        
        if (empty($update_data)) {
            return false;
        }
        
        $update_data['updated_at'] = current_time('mysql');
        $format[] = '%s';
        
        $result = $this->wpdb->update(
            $this->table_reports,
            $update_data,
            array('id' => $report_id),
            $format,
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * 業務報告の確認状態を更新
     */
    public function update_report_check_status($report_id, $is_checked, $checked_by = null) {
        $update_data = array(
            'is_checked' => $is_checked ? 1 : 0,
            'updated_at' => current_time('mysql')
        );
        
        if ($is_checked && $checked_by) {
            $update_data['checked_by'] = $checked_by;
            $update_data['checked_at'] = current_time('mysql');
        } else {
            $update_data['checked_by'] = null;
            $update_data['checked_at'] = null;
        }
        
        $result = $this->wpdb->update(
            $this->table_reports,
            $update_data,
            array('id' => $report_id),
            array('%d', '%s', '%d', '%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * 未確認の業務報告数を取得
     */
    public function get_unchecked_reports_count() {
        $sql = "SELECT COUNT(*) FROM {$this->table_reports} WHERE is_checked = 0";
        return (int) $this->wpdb->get_var($sql);
    }
    
    /**
     * 本日の業務報告数を取得
     */
    public function get_today_reports_count() {
        $today = current_time('Y-m-d');
        
        $sql = $this->wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_reports} WHERE report_date = %s",
            $today
        );
        
        return (int) $this->wpdb->get_var($sql);
    }
    
    // ===============================================
    // 設定管理
    // ===============================================
    
    /**
     * 設定を取得
     */
    public function get_setting($key) {
        $sql = $this->wpdb->prepare(
            "SELECT setting_value FROM {$this->table_settings} WHERE setting_key = %s",
            $key
        );
        
        $value = $this->wpdb->get_var($sql);
        
        // JSON形式の場合はデコード
        $decoded = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }
        
        return $value;
    }
    
    /**
     * 全設定を取得
     */
    public function get_all_settings() {
        $sql = "SELECT setting_key, setting_value FROM {$this->table_settings}";
        $results = $this->wpdb->get_results($sql, ARRAY_A);
        
        $settings = array();
        foreach ($results as $row) {
            $decoded = json_decode($row['setting_value'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $settings[$row['setting_key']] = $decoded;
            } else {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }
        
        return $settings;
    }
    
    /**
     * 設定を更新
     */
    public function update_setting($key, $value) {
        // 配列の場合はJSON形式で保存
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value);
        }
        
        // 既存の設定を確認
        $existing = $this->get_setting($key);
        
        if ($existing !== null) {
            // 更新
            $result = $this->wpdb->update(
                $this->table_settings,
                array(
                    'setting_value' => $value,
                    'updated_at' => current_time('mysql')
                ),
                array('setting_key' => $key),
                array('%s', '%s'),
                array('%s')
            );
        } else {
            // 新規作成
            $result = $this->wpdb->insert(
                $this->table_settings,
                array(
                    'setting_key' => $key,
                    'setting_value' => $value,
                    'created_at' => current_time('mysql'),
                    'updated_at' => current_time('mysql')
                ),
                array('%s', '%s', '%s', '%s')
            );
        }
        
        return $result !== false;
    }
    
    /**
     * 設定を削除
     */
    public function delete_setting($key) {
        $result = $this->wpdb->delete(
            $this->table_settings,
            array('setting_key' => $key),
            array('%s')
        );
        
        return $result !== false;
    }
    
    // ===============================================
    // CSV出力
    // ===============================================
    
    /**
     * 勤怠データをCSV形式で取得
     */
    public function get_attendance_csv_data($start_date, $end_date, $employee_id = 0) {
        $sql = "SELECT 
                    e.employee_code as '社員コード',
                    e.name as '氏名',
                    t.date as '日付',
                    t.clock_in as '出勤時刻',
                    t.clock_out as '退勤時刻',
                    t.break_time as '休憩時間（分）',
                    CASE t.attendance_type
                        WHEN 'normal' THEN '通常出勤'
                        WHEN 'paid_leave' THEN '有給休暇'
                        WHEN 'absence' THEN '欠勤'
                        WHEN 'late' THEN '遅刻'
                        WHEN 'early_leave' THEN '早退'
                        ELSE t.attendance_type
                    END as '勤怠区分',
                    t.notes as '備考'
                FROM {$this->table_timecard} t
                LEFT JOIN {$this->table_employees} e ON t.employee_id = e.id
                WHERE t.date BETWEEN %s AND %s";
        
        $params = array($start_date, $end_date);
        
        if ($employee_id > 0) {
            $sql .= " AND t.employee_id = %d";
            $params[] = $employee_id;
        }
        
        $sql .= " ORDER BY e.employee_code, t.date";
        
        $prepared_sql = $this->wpdb->prepare($sql, $params);
        
        return $this->wpdb->get_results($prepared_sql, ARRAY_A);
    }
    
    /**
     * 業務報告データをCSV形式で取得
     */
    public function get_reports_csv_data($start_date, $end_date, $employee_id = 0) {
        $sql = "SELECT 
                    e.employee_code as '社員コード',
                    e.name as '氏名',
                    r.report_date as '報告日',
                    r.today_work as '今日の業務内容',
                    r.tomorrow_plan as '明日の予定',
                    r.notes as '連絡事項',
                    CASE r.is_checked
                        WHEN 1 THEN '確認済み'
                        ELSE '未確認'
                    END as '確認状態',
                    r.created_at as '提出日時'
                FROM {$this->table_reports} r
                LEFT JOIN {$this->table_employees} e ON r.employee_id = e.id
                WHERE r.report_date BETWEEN %s AND %s";
        
        $params = array($start_date, $end_date);
        
        if ($employee_id > 0) {
            $sql .= " AND r.employee_id = %d";
            $params[] = $employee_id;
        }
        
        $sql .= " ORDER BY e.employee_code, r.report_date";
        
        $prepared_sql = $this->wpdb->prepare($sql, $params);
        
        return $this->wpdb->get_results($prepared_sql, ARRAY_A);
    }
    
    // ===============================================
    // ユーティリティ関数
    // ===============================================
    
    /**
     * 社員コードを生成
     */
    private function generate_employee_code() {
        $prefix = 'EZ';
        $year = date('y');
        
        // 最新の社員コードを取得
        $sql = $this->wpdb->prepare(
            "SELECT employee_code FROM {$this->table_employees} 
            WHERE employee_code LIKE %s 
            ORDER BY employee_code DESC LIMIT 1",
            $prefix . $year . '%'
        );
        
        $last_code = $this->wpdb->get_var($sql);
        
        if ($last_code) {
            $number = intval(substr($last_code, -4)) + 1;
        } else {
            $number = 1;
        }
        
        return $prefix . $year . sprintf('%04d', $number);
    }
    
    /**
     * パスワードを生成
     */
    private function generate_password($length = 8) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ!@#$%';
        $password = '';
        
        for ($i = 0; $i < $length; $i++) {
            $password .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        return $password;
    }
    
    /**
     * 勤務時間を計算
     */
    public function calculate_work_hours($clock_in, $clock_out, $break_time = 0) {
        if (!$clock_in || !$clock_out) {
            return 0;
        }
        
        $start = strtotime($clock_in);
        $end = strtotime($clock_out);
        
        if ($end <= $start) {
            return 0;
        }
        
        $diff_minutes = ($end - $start) / 60;
        $work_minutes = $diff_minutes - $break_time;
        
        return round($work_minutes / 60, 2);
    }
    
    /**
     * 月間勤務統計を取得
     */
    public function get_monthly_statistics($employee_id, $year, $month) {
        $timecard_data = $this->get_monthly_timecard($employee_id, $year, $month);
        
        $statistics = array(
            'work_days' => 0,
            'total_hours' => 0,
            'late_count' => 0,
            'early_leave_count' => 0,
            'absence_count' => 0,
            'paid_leave_count' => 0
        );
        
        foreach ($timecard_data as $record) {
            if ($record['attendance_type'] === 'normal') {
                $statistics['work_days']++;
                $hours = $this->calculate_work_hours(
                    $record['clock_in'],
                    $record['clock_out'],
                    $record['break_time']
                );
                $statistics['total_hours'] += $hours;
            } elseif ($record['attendance_type'] === 'late') {
                $statistics['late_count']++;
            } elseif ($record['attendance_type'] === 'early_leave') {
                $statistics['early_leave_count']++;
            } elseif ($record['attendance_type'] === 'absence') {
                $statistics['absence_count']++;
            } elseif ($record['attendance_type'] === 'paid_leave') {
                $statistics['paid_leave_count']++;
            }
        }
        
        return $statistics;
    }
    
    /**
     * データベースのクリーンアップ
     */
    public function cleanup_old_data($days = 365) {
        $cutoff_date = date('Y-m-d', strtotime("-{$days} days"));
        
        // 古いタイムカードデータを削除
        $this->wpdb->query(
            $this->wpdb->prepare(
                "DELETE FROM {$this->table_timecard} WHERE date < %s",
                $cutoff_date
            )
        );
        
        // 古い業務報告を削除
        $this->wpdb->query(
            $this->wpdb->prepare(
                "DELETE FROM {$this->table_reports} WHERE report_date < %s",
                $cutoff_date
            )
        );
        
        return true;
    }
}