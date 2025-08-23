<?php
/**
 * EZ CRAFT勤怠管理システム - 社員管理クラス
 * Version: 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 社員管理を行うクラス
 */
class EZ_Craft_Employee {
    
    /**
     * データベースインスタンス
     */
    private $db;
    
    /**
     * 現在ログイン中の社員ID
     */
    private $current_employee_id;
    
    /**
     * セッションキー
     */
    const SESSION_KEY = 'ezcraft_employee_session';
    
    /**
     * コンストラクタ
     */
    public function __construct() {
        $this->db = new EZ_Craft_Database();
        $this->init_hooks();
        $this->check_session();
    }
    
    /**
     * フックの初期化
     */
    private function init_hooks() {
        // Ajaxハンドラー
        add_action('wp_ajax_ezcraft_employee_login', array($this, 'ajax_login'));
        add_action('wp_ajax_nopriv_ezcraft_employee_login', array($this, 'ajax_login'));
        add_action('wp_ajax_ezcraft_employee_logout', array($this, 'ajax_logout'));
        add_action('wp_ajax_ezcraft_get_employee_dashboard', array($this, 'ajax_get_dashboard'));
        add_action('wp_ajax_ezcraft_get_employee_profile', array($this, 'ajax_get_profile'));
        add_action('wp_ajax_ezcraft_update_profile', array($this, 'ajax_update_profile'));
        add_action('wp_ajax_ezcraft_change_password', array($this, 'ajax_change_password'));
        
        // 管理者用Ajax
        add_action('wp_ajax_ezcraft_add_employee', array($this, 'ajax_admin_add_employee'));
        add_action('wp_ajax_ezcraft_edit_employee', array($this, 'ajax_admin_edit_employee'));
        add_action('wp_ajax_ezcraft_delete_employee', array($this, 'ajax_admin_delete_employee'));
        add_action('wp_ajax_ezcraft_search_employees', array($this, 'ajax_admin_search_employees'));
        add_action('wp_ajax_ezcraft_approve_changes', array($this, 'ajax_admin_approve_changes'));
        
        // セッション管理
        add_action('init', array($this, 'start_session'));
        add_action('wp_logout', array($this, 'destroy_session'));
    }
    
    // ===============================================
    // セッション管理
    // ===============================================
    
    /**
     * セッション開始
     */
    public function start_session() {
        if (!session_id() && !headers_sent()) {
            session_start();
        }
    }
    
    /**
     * セッション確認
     */
    private function check_session() {
        if (isset($_SESSION[self::SESSION_KEY])) {
            $this->current_employee_id = $_SESSION[self::SESSION_KEY]['employee_id'];
        }
    }
    
    /**
     * セッション破棄
     */
    public function destroy_session() {
        if (isset($_SESSION[self::SESSION_KEY])) {
            unset($_SESSION[self::SESSION_KEY]);
        }
    }
    
    // ===============================================
    // 認証関連
    // ===============================================
    
    /**
     * ログイン処理
     */
    public function login($employee_code, $password) {
        // 社員情報を取得
        $employee = $this->db->get_employee_by_code($employee_code);
        
        if (!$employee) {
            return new WP_Error('invalid_employee', '社員コードが見つかりません。');
        }
        
        // ステータス確認
        if ($employee['status'] !== 'active') {
            return new WP_Error('inactive_employee', 'このアカウントは無効になっています。');
        }
        
        // パスワード確認
        if (!wp_check_password($password, $employee['password'])) {
            return new WP_Error('invalid_password', 'パスワードが正しくありません。');
        }
        
        // セッション作成
        $this->create_session($employee['id']);
        
        // ログイン履歴を記録
        $this->log_login($employee['id']);
        
        return array(
            'success' => true,
            'employee_id' => $employee['id'],
            'employee_name' => $employee['name'],
            'token' => $this->generate_token($employee['id'])
        );
    }
    
    /**
     * ログアウト処理
     */
    public function logout() {
        $this->destroy_session();
        return array('success' => true);
    }
    
    /**
     * セッション作成
     */
    private function create_session($employee_id) {
        $_SESSION[self::SESSION_KEY] = array(
            'employee_id' => $employee_id,
            'login_time' => current_time('timestamp'),
            'last_activity' => current_time('timestamp')
        );
        
        $this->current_employee_id = $employee_id;
    }
    
    /**
     * トークン生成
     */
    private function generate_token($employee_id) {
        $data = array(
            'employee_id' => $employee_id,
            'timestamp' => current_time('timestamp'),
            'nonce' => wp_create_nonce('ezcraft_employee_' . $employee_id)
        );
        
        return base64_encode(json_encode($data));
    }
    
    /**
     * トークン検証
     */
    public function verify_token($token) {
        $data = json_decode(base64_decode($token), true);
        
        if (!$data || !isset($data['employee_id']) || !isset($data['nonce'])) {
            return false;
        }
        
        // 有効期限確認（24時間）
        if (current_time('timestamp') - $data['timestamp'] > 86400) {
            return false;
        }
        
        // Nonce確認
        if (!wp_verify_nonce($data['nonce'], 'ezcraft_employee_' . $data['employee_id'])) {
            return false;
        }
        
        return $data['employee_id'];
    }
    
    /**
     * ログイン確認
     */
    public function is_logged_in() {
        return !empty($this->current_employee_id);
    }
    
    /**
     * 現在の社員ID取得
     */
    public function get_current_employee_id() {
        return $this->current_employee_id;
    }
    
    // ===============================================
    // 社員情報管理
    // ===============================================
    
    /**
     * 社員情報取得
     */
    public function get_employee($employee_id = null) {
        if ($employee_id === null) {
            $employee_id = $this->current_employee_id;
        }
        
        if (!$employee_id) {
            return null;
        }
        
        $employee = $this->db->get_employee($employee_id);
        
        if ($employee) {
            // パスワードは削除
            unset($employee['password']);
            
            // 統計情報を追加
            $employee['statistics'] = $this->get_employee_statistics($employee_id);
        }
        
        return $employee;
    }
    
    /**
     * 社員統計情報取得
     */
    public function get_employee_statistics($employee_id) {
        $current_year = date('Y');
        $current_month = date('n');
        
        // 月間統計
        $monthly_stats = $this->db->get_monthly_statistics($employee_id, $current_year, $current_month);
        
        // 年間統計
        $yearly_stats = array(
            'total_work_days' => 0,
            'total_work_hours' => 0,
            'total_paid_leave' => 0
        );
        
        for ($month = 1; $month <= 12; $month++) {
            $stats = $this->db->get_monthly_statistics($employee_id, $current_year, $month);
            $yearly_stats['total_work_days'] += $stats['work_days'];
            $yearly_stats['total_work_hours'] += $stats['total_hours'];
            $yearly_stats['total_paid_leave'] += $stats['paid_leave_count'];
        }
        
        return array(
            'monthly' => $monthly_stats,
            'yearly' => $yearly_stats
        );
    }
    
    /**
     * プロフィール更新
     */
    public function update_profile($employee_id, $data) {
        // 現在の情報を取得
        $current = $this->db->get_employee($employee_id);
        
        if (!$current) {
            return new WP_Error('not_found', '社員が見つかりません。');
        }
        
        // 変更内容を確認
        $changes = array();
        $needs_approval = false;
        
        // 承認が必要なフィールド
        $approval_required_fields = array('name', 'phone', 'address', 'birthdate');
        
        foreach ($data as $key => $value) {
            if (!isset($current[$key]) || $current[$key] != $value) {
                $changes[$key] = $value;
                
                if (in_array($key, $approval_required_fields)) {
                    $needs_approval = true;
                }
            }
        }
        
        if (empty($changes)) {
            return array('success' => true, 'message' => '変更はありません。');
        }
        
        if ($needs_approval) {
            // 承認待ちとして保存
            $this->db->save_employee_pending_changes($employee_id, $changes);
            
            // 管理者に通知
            $this->notify_admin_pending_changes($employee_id, $changes);
            
            return array(
                'success' => true,
                'requires_approval' => true,
                'message' => '変更申請を送信しました。管理者の承認をお待ちください。'
            );
        } else {
            // 即座に更新
            $result = $this->db->update_employee($employee_id, $changes);
            
            if ($result) {
                return array(
                    'success' => true,
                    'message' => 'プロフィールを更新しました。'
                );
            } else {
                return new WP_Error('update_failed', '更新に失敗しました。');
            }
        }
    }
    
    /**
     * パスワード変更
     */
    public function change_password($employee_id, $current_password, $new_password) {
        // 現在のパスワードを確認
        $employee = $this->db->get_employee($employee_id);
        
        if (!$employee) {
            return new WP_Error('not_found', '社員が見つかりません。');
        }
        
        if (!wp_check_password($current_password, $employee['password'])) {
            return new WP_Error('invalid_password', '現在のパスワードが正しくありません。');
        }
        
        // パスワードの強度を確認
        if (strlen($new_password) < 8) {
            return new WP_Error('weak_password', 'パスワードは8文字以上にしてください。');
        }
        
        // パスワード更新
        $result = $this->db->update_employee_password($employee_id, $new_password);
        
        if ($result) {
            // メール通知
            $this->send_password_changed_email($employee['email'], $employee['name']);
            
            return array(
                'success' => true,
                'message' => 'パスワードを変更しました。'
            );
        } else {
            return new WP_Error('update_failed', 'パスワードの変更に失敗しました。');
        }
    }
    
    // ===============================================
    // 管理者用機能
    // ===============================================
    
    /**
     * 社員追加（管理者用）
     */
    public function add_employee($data) {
        // 必須フィールドの確認
        $required_fields = array('name');
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                return new WP_Error('missing_field', $field . 'は必須です。');
            }
        }
        
        // 社員追加
        $result = $this->db->add_employee($data);
        
        if (is_wp_error($result)) {
            return $result;
        }
        
        // メール通知
        if (!empty($data['email'])) {
            $this->send_welcome_email($data['email'], $data['name'], $result['employee_code'], $result['password']);
        }
        
        return $result;
    }
    
    /**
     * 社員編集（管理者用）
     */
    public function edit_employee($employee_id, $data) {
        $result = $this->db->update_employee($employee_id, $data);
        
        if ($result) {
            return array('success' => true);
        } else {
            return new WP_Error('update_failed', '更新に失敗しました。');
        }
    }
    
    /**
     * 社員削除（管理者用）
     */
    public function delete_employee($employee_id) {
        // 自分自身は削除できない
        if ($employee_id == get_current_user_id()) {
            return new WP_Error('cannot_delete_self', '自分自身は削除できません。');
        }
        
        $result = $this->db->delete_employee($employee_id);
        
        if ($result) {
            return array('success' => true);
        } else {
            return new WP_Error('delete_failed', '削除に失敗しました。');
        }
    }
    
    /**
     * 変更承認（管理者用）
     */
    public function approve_changes($employee_id, $approve = true) {
        $employee = $this->db->get_employee($employee_id);
        
        if (!$employee || empty($employee['pending_changes'])) {
            return new WP_Error('no_changes', '承認待ちの変更はありません。');
        }
        
        $changes = json_decode($employee['pending_changes'], true);
        
        if ($approve) {
            // 変更を適用
            $result = $this->db->update_employee($employee_id, $changes);
            
            if ($result) {
                // 承認待ちをクリア
                $this->db->save_employee_pending_changes($employee_id, null);
                
                // 社員に通知
                $this->notify_employee_changes_approved($employee_id, true);
                
                return array('success' => true, 'message' => '変更を承認しました。');
            }
        } else {
            // 変更を却下
            $this->db->save_employee_pending_changes($employee_id, null);
            
            // 社員に通知
            $this->notify_employee_changes_approved($employee_id, false);
            
            return array('success' => true, 'message' => '変更を却下しました。');
        }
        
        return new WP_Error('approval_failed', '処理に失敗しました。');
    }
    
    /**
     * 社員検索（管理者用）
     */
    public function search_employees($search_term) {
        $args = array(
            'search' => $search_term,
            'orderby' => 'name',
            'order' => 'ASC'
        );
        
        return $this->db->get_all_employees($args);
    }
    
    /**
     * 社員リスト取得（管理者用）
     */
    public function get_employees_list($args = array()) {
        $defaults = array(
            'status' => 'active',
            'orderby' => 'name',
            'order' => 'ASC',
            'limit' => 20,
            'offset' => 0
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $employees = $this->db->get_all_employees($args);
        
        // パスワードを除外
        foreach ($employees as &$employee) {
            unset($employee['password']);
        }
        
        return $employees;
    }
    
    // ===============================================
    // 通知関連
    // ===============================================
    
    /**
     * ウェルカムメール送信
     */
    private function send_welcome_email($email, $name, $employee_code, $password) {
        $subject = '【EZ CRAFT】アカウント登録完了のお知らせ';
        
        $message = "
{$name} 様

この度は株式会社EZ CRAFTの勤怠管理システムにご登録いただき、ありがとうございます。
以下のログイン情報をご確認ください。

━━━━━━━━━━━━━━━━━━━━
■ ログイン情報
━━━━━━━━━━━━━━━━━━━━
社員コード: {$employee_code}
初期パスワード: {$password}

ログインURL: " . home_url('/attendance/login') . "
━━━━━━━━━━━━━━━━━━━━

初回ログイン後は、必ずパスワードを変更してください。

ご不明な点がございましたら、管理者までお問い合わせください。

---
株式会社EZ CRAFT
勤怠管理システム
        ";
        
        wp_mail($email, $subject, $message);
    }
    
    /**
     * パスワード変更通知メール
     */
    private function send_password_changed_email($email, $name) {
        $subject = '【EZ CRAFT】パスワード変更完了のお知らせ';
        
        $message = "
{$name} 様

パスワードの変更が完了しました。

もしこの変更に心当たりがない場合は、
すぐに管理者までご連絡ください。

---
株式会社EZ CRAFT
勤怠管理システム
        ";
        
        wp_mail($email, $subject, $message);
    }
    
    /**
     * 管理者への変更申請通知
     */
    private function notify_admin_pending_changes($employee_id, $changes) {
        $employee = $this->db->get_employee($employee_id);
        $admin_emails = $this->db->get_setting('admin_emails');
        
        if (empty($admin_emails)) {
            return;
        }
        
        $subject = '【EZ CRAFT】社員情報変更申請';
        
        $changes_text = '';
        foreach ($changes as $key => $value) {
            $changes_text .= "・{$key}: {$value}\n";
        }
        
        $message = "
社員情報の変更申請がありました。

■ 申請者
社員コード: {$employee['employee_code']}
氏名: {$employee['name']}

■ 変更内容
{$changes_text}

管理画面から承認または却下してください。
" . admin_url('admin.php?page=ezcraft-employees') . "

---
株式会社EZ CRAFT
勤怠管理システム
        ";
        
        foreach ($admin_emails as $email) {
            wp_mail($email, $subject, $message);
        }
    }
    
    /**
     * 社員への承認結果通知
     */
    private function notify_employee_changes_approved($employee_id, $approved) {
        $employee = $this->db->get_employee($employee_id);
        
        if (empty($employee['email'])) {
            return;
        }
        
        $subject = '【EZ CRAFT】変更申請の結果について';
        
        if ($approved) {
            $message = "
{$employee['name']} 様

プロフィール変更申請が承認されました。
変更内容が反映されましたので、ご確認ください。

---
株式会社EZ CRAFT
勤怠管理システム
            ";
        } else {
            $message = "
{$employee['name']} 様

プロフィール変更申請が却下されました。
詳細については管理者にお問い合わせください。

---
株式会社EZ CRAFT
勤怠管理システム
            ";
        }
        
        wp_mail($employee['email'], $subject, $message);
    }
    
    // ===============================================
    // ログ関連
    // ===============================================
    
    /**
     * ログイン履歴記録
     */
    private function log_login($employee_id) {
        $log_data = array(
            'employee_id' => $employee_id,
            'action' => 'login',
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'],
            'timestamp' => current_time('mysql')
        );
        
        // ログをオプションテーブルに保存（簡易実装）
        $logs = get_option('ezcraft_login_logs', array());
        $logs[] = $log_data;
        
        // 最新100件のみ保持
        if (count($logs) > 100) {
            $logs = array_slice($logs, -100);
        }
        
        update_option('ezcraft_login_logs', $logs);
    }
    
    // ===============================================
    // Ajax ハンドラー
    // ===============================================
    
    /**
     * Ajax: ログイン
     */
    public function ajax_login() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_code = sanitize_text_field($_POST['employee_code']);
        $password = $_POST['password'];
        
        $result = $this->login($employee_code, $password);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * Ajax: ログアウト
     */
    public function ajax_logout() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $result = $this->logout();
        wp_send_json_success($result);
    }
    
    /**
     * Ajax: ダッシュボード情報取得
     */
    public function ajax_get_dashboard() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        
        if (!$employee_id) {
            wp_send_json_error(array('message' => 'ログインが必要です。'));
        }
        
        $employee = $this->get_employee($employee_id);
        
        if (!$employee) {
            wp_send_json_error(array('message' => '社員情報が見つかりません。'));
        }
        
        $current_month = date('Y-m');
        $stats = $employee['statistics']['monthly'];
        
        $dashboard_data = array(
            'employee_name' => $employee['name'],
            'employee_code' => $employee['employee_code'],
            'workDaysMonth' => $stats['work_days'],
            'workHoursMonth' => $stats['total_hours'],
            'reportsSubmitted' => $this->db->get_reports(array(
                'employee_id' => $employee_id,
                'start_date' => $current_month . '-01',
                'end_date' => $current_month . '-31'
            ))
        );
        
        wp_send_json_success($dashboard_data);
    }
    
    /**
     * Ajax: プロフィール取得
     */
    public function ajax_get_profile() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        
        if (!$employee_id) {
            wp_send_json_error(array('message' => 'ログインが必要です。'));
        }
        
        $employee = $this->get_employee($employee_id);
        
        if (!$employee) {
            wp_send_json_error(array('message' => '社員情報が見つかりません。'));
        }
        
        wp_send_json_success($employee);
    }
    
    /**
     * Ajax: プロフィール更新
     */
    public function ajax_update_profile() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        
        if (!$employee_id) {
            wp_send_json_error(array('message' => 'ログインが必要です。'));
        }
        
        $data = array();
        
        if (isset($_POST['name'])) {
            $data['name'] = sanitize_text_field($_POST['name']);
        }
        if (isset($_POST['phone'])) {
            $data['phone'] = sanitize_text_field($_POST['phone']);
        }
        if (isset($_POST['address'])) {
            $data['address'] = sanitize_textarea_field($_POST['address']);
        }
        if (isset($_POST['birthdate'])) {
            $data['birthdate'] = sanitize_text_field($_POST['birthdate']);
        }
        
        $result = $this->update_profile($employee_id, $data);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * Ajax: パスワード変更
     */
    public function ajax_change_password() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        $employee_id = intval($_POST['employee_id']);
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        
        $result = $this->change_password($employee_id, $current_password, $new_password);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * Ajax: 社員追加（管理者）
     */
    public function ajax_admin_add_employee() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '権限がありません。'));
        }
        
        parse_str($_POST['data'], $data);
        
        $result = $this->add_employee($data);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * Ajax: 社員編集（管理者）
     */
    public function ajax_admin_edit_employee() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '権限がありません。'));
        }
        
        $employee_id = intval($_POST['employee_id']);
        parse_str($_POST['data'], $data);
        
        $result = $this->edit_employee($employee_id, $data);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * Ajax: 社員削除（管理者）
     */
    public function ajax_admin_delete_employee() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '権限がありません。'));
        }
        
        $employee_id = intval($_POST['employee_id']);
        
        $result = $this->delete_employee($employee_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * Ajax: 社員検索（管理者）
     */
    public function ajax_admin_search_employees() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '権限がありません。'));
        }
        
        $search_term = sanitize_text_field($_POST['search']);
        
        $results = $this->search_employees($search_term);
        
        wp_send_json_success($results);
    }
    
    /**
     * Ajax: 変更承認（管理者）
     */
    public function ajax_admin_approve_changes() {
        check_ajax_referer('ezcraft_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '権限がありません。'));
        }
        
        $employee_id = intval($_POST['employee_id']);
        $approve = $_POST['approve'] === 'true';
        
        $result = $this->approve_changes($employee_id, $approve);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success($result);
        }
    }
}