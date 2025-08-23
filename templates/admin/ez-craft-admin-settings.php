<?php
/**
 * EZ CRAFT勤怠管理システム - 設定画面
 * 
 * @package EZ_Craft_Attendance
 * @subpackage Templates/Admin
 * @version 1.0.0
 */

// 直接アクセスを防ぐ
if (!defined('ABSPATH')) {
    exit;
}

// データベースインスタンス
$db = new EZ_Craft_Database();

// 現在の設定を取得
$settings = $db->get_all_settings();
$admin_emails = $settings['admin_emails'] ?? array();
$work_hours = $settings['work_hours'] ?? array(
    'start' => '09:00',
    'end' => '18:00',
    'break_time' => 60
);
$report_fields = $settings['report_fields'] ?? array();
$attendance_types = $settings['attendance_types'] ?? array(
    'normal' => '通常出勤',
    'paid_leave' => '有給休暇',
    'absence' => '欠勤',
    'late' => '遅刻',
    'early_leave' => '早退'
);

// 通知設定
$notification_settings = $settings['notification_settings'] ?? array();

?>

<div class="wrap ezcraft-attendance-admin">
    <!-- ヘッダー -->
    <div class="ez-admin-header">
        <h1>
            <span class="dashicons dashicons-admin-generic" style="font-size: 36px; margin-right: 10px;"></span>
            システム設定
        </h1>
        <p class="ez-admin-subtitle">
            EZ CRAFT勤怠管理システムの各種設定を管理します
        </p>
    </div>

    <!-- 設定保存メッセージ -->
    <div id="settings-message" style="display: none;"></div>

    <!-- タブナビゲーション -->
    <div class="ez-tabs">
        <ul class="ez-tab-list">
            <li><button class="ez-tab active" data-tab="general">基本設定</button></li>
            <li><button class="ez-tab" data-tab="work-hours">勤務時間</button></li>
            <li><button class="ez-tab" data-tab="notifications">通知設定</button></li>
            <li><button class="ez-tab" data-tab="report-fields">業務報告項目</button></li>
            <li><button class="ez-tab" data-tab="attendance-types">勤怠区分</button></li>
            <li><button class="ez-tab" data-tab="backup">バックアップ</button></li>
        </ul>
    </div>

    <!-- タブコンテンツ -->
    <div class="ez-tab-content-wrapper" style="background: white; border-radius: 0 8px 8px 8px; padding: 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
        
        <!-- 基本設定タブ -->
        <div id="general" class="ez-tab-content active">
            <h2>基本設定</h2>
            
            <div class="ez-form-group">
                <label class="ez-form-label">会社名</label>
                <input type="text" id="company-name" class="ez-form-control" 
                       value="株式会社EZ CRAFT" style="max-width: 400px;">
            </div>
            
            <div class="ez-form-group">
                <label class="ez-form-label">管理者メールアドレス（最大3つ）</label>
                <div id="admin-emails-container">
                    <?php if (empty($admin_emails)): ?>
                        <div class="admin-email-field" style="margin-bottom: 10px;">
                            <div class="input-group" style="display: flex; gap: 10px; max-width: 500px;">
                                <input type="email" name="admin_emails[]" class="ez-form-control" 
                                       placeholder="admin@example.com" style="flex: 1;">
                                <button type="button" class="ez-btn ez-btn-danger btn-remove-email">
                                    <span class="dashicons dashicons-trash"></span>
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($admin_emails as $email): ?>
                        <div class="admin-email-field" style="margin-bottom: 10px;">
                            <div class="input-group" style="display: flex; gap: 10px; max-width: 500px;">
                                <input type="email" name="admin_emails[]" class="ez-form-control" 
                                       value="<?php echo esc_attr($email); ?>" style="flex: 1;">
                                <button type="button" class="ez-btn ez-btn-danger btn-remove-email">
                                    <span class="dashicons dashicons-trash"></span>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" id="btn-add-admin-email" class="ez-btn ez-btn-secondary" style="margin-top: 10px;">
                    <span class="dashicons dashicons-plus-alt"></span>
                    メールアドレスを追加
                </button>
            </div>
            
            <div class="ez-form-group">
                <label class="ez-form-label">タイムゾーン</label>
                <select id="timezone" class="ez-form-control" style="max-width: 300px;">
                    <option value="Asia/Tokyo" selected>Asia/Tokyo (UTC+9)</option>
                </select>
            </div>
            
            <div class="ez-form-group">
                <label class="ez-form-label">言語</label>
                <select id="language" class="ez-form-control" style="max-width: 300px;">
                    <option value="ja" selected>日本語</option>
                    <option value="en">English</option>
                </select>
            </div>
            
            <div class="ez-form-group">
                <label class="ez-form-label">データ保持期間</label>
                <select id="data-retention" class="ez-form-control" style="max-width: 300px;">
                    <option value="365">1年</option>
                    <option value="730">2年</option>
                    <option value="1095">3年</option>
                    <option value="1825">5年</option>
                    <option value="0" selected>無期限</option>
                </select>
                <p class="description" style="margin-top: 5px; color: #6B7280;">
                    指定期間を過ぎた古いデータは自動的に削除されます。
                </p>
            </div>
            
            <button type="button" class="ez-btn ez-btn-primary" id="btn-save-general">
                <span class="dashicons dashicons-saved"></span>
                設定を保存
            </button>
        </div>
        
        <!-- 勤務時間タブ -->
        <div id="work-hours" class="ez-tab-content" style="display: none;">
            <h2>勤務時間設定</h2>
            
            <div class="ez-form-group">
                <label class="ez-form-label">標準勤務開始時刻</label>
                <input type="time" id="work-start" class="ez-form-control" 
                       value="<?php echo esc_attr($work_hours['start']); ?>" style="max-width: 200px;">
            </div>
            
            <div class="ez-form-group">
                <label class="ez-form-label">標準勤務終了時刻</label>
                <input type="time" id="work-end" class="ez-form-control" 
                       value="<?php echo esc_attr($work_hours['end']); ?>" style="max-width: 200px;">
            </div>
            
            <div class="ez-form-group">
                <label class="ez-form-label">標準休憩時間（分）</label>
                <input type="number" id="break-time" class="ez-form-control" 
                       value="<?php echo esc_attr($work_hours['break_time']); ?>" 
                       min="0" max="180" style="max-width: 150px;">
            </div>
            
            <div class="ez-form-group">
                <label class="ez-form-label">遅刻判定時間（分）</label>
                <input type="number" id="late-threshold" class="ez-form-control" 
                       value="10" min="0" max="60" style="max-width: 150px;">
                <p class="description" style="margin-top: 5px; color: #6B7280;">
                    勤務開始時刻から指定分数以上遅れた場合、遅刻と判定されます。
                </p>
            </div>
            
            <div class="ez-form-group">
                <label class="ez-form-label">早退判定時間（分）</label>
                <input type="number" id="early-leave-threshold" class="ez-form-control" 
                       value="30" min="0" max="180" style="max-width: 150px;">
                <p class="description" style="margin-top: 5px; color: #6B7280;">
                    勤務終了時刻より指定分数以上早く退勤した場合、早退と判定されます。
                </p>
            </div>
            
            <div class="ez-form-group">
                <label class="ez-form-label">残業警告時間（時間）</label>
                <input type="number" id="overtime-warning" class="ez-form-control" 
                       value="2" min="0" max="5" step="0.5" style="max-width: 150px;">
                <p class="description" style="margin-top: 5px; color: #6B7280;">
                    標準勤務時間を超えて指定時間以上勤務した場合、管理者に通知されます。
                </p>
            </div>
            
            <button type="button" class="ez-btn ez-btn-primary" id="btn-save-work-hours">
                <span class="dashicons dashicons-saved"></span>
                設定を保存
            </button>
        </div>
        
        <!-- 通知設定タブ -->
        <div id="notifications" class="ez-tab-content" style="display: none;">
            <h2>通知設定</h2>
            
            <div class="ez-form-group">
                <h3>通知方法</h3>
                <label class="ez-checkbox" style="margin-bottom: 10px;">
                    <input type="checkbox" id="enable-email" checked>
                    メール通知を有効にする
                </label>
                <label class="ez-checkbox" style="margin-bottom: 10px;">
                    <input type="checkbox" id="enable-push">
                    プッシュ通知を有効にする（ブラウザ通知）
                </label>
                <label class="ez-checkbox">
                    <input type="checkbox" id="enable-slack">
                    Slack通知を有効にする
                </label>
            </div>
            
            <div class="ez-form-group" id="slack-settings" style="display: none; background: #F9FAFB; padding: 20px; border-radius: 8px;">
                <label class="ez-form-label">Slack Webhook URL</label>
                <input type="url" id="slack-webhook" class="ez-form-control" 
                       placeholder="https://hooks.slack.com/services/..." style="max-width: 500px;">
                <p class="description" style="margin-top: 5px; color: #6B7280;">
                    SlackのIncoming Webhook URLを入力してください。
                </p>
            </div>
            
            <div class="ez-form-group">
                <h3>通知タイミング</h3>
                <table class="ez-table" style="max-width: 700px;">
                    <thead>
                        <tr>
                            <th>通知イベント</th>
                            <th style="width: 80px;">有効</th>
                            <th style="width: 80px;">メール</th>
                            <th style="width: 80px;">プッシュ</th>
                            <th style="width: 80px;">Slack</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>出勤打刻時</td>
                            <td><input type="checkbox" class="notification-event" data-event="punch_in" checked></td>
                            <td><input type="checkbox" class="notification-method" data-event="punch_in" data-method="email" checked></td>
                            <td><input type="checkbox" class="notification-method" data-event="punch_in" data-method="push"></td>
                            <td><input type="checkbox" class="notification-method" data-event="punch_in" data-method="slack"></td>
                        </tr>
                        <tr>
                            <td>退勤打刻時</td>
                            <td><input type="checkbox" class="notification-event" data-event="punch_out" checked></td>
                            <td><input type="checkbox" class="notification-method" data-event="punch_out" data-method="email" checked></td>
                            <td><input type="checkbox" class="notification-method" data-event="punch_out" data-method="push"></td>
                            <td><input type="checkbox" class="notification-method" data-event="punch_out" data-method="slack"></td>
                        </tr>
                        <tr>
                            <td>業務報告提出時</td>
                            <td><input type="checkbox" class="notification-event" data-event="report_submit" checked></td>
                            <td><input type="checkbox" class="notification-method" data-event="report_submit" data-method="email" checked></td>
                            <td><input type="checkbox" class="notification-method" data-event="report_submit" data-method="push"></td>
                            <td><input type="checkbox" class="notification-method" data-event="report_submit" data-method="slack" checked></td>
                        </tr>
                        <tr>
                            <td>業務報告リマインダー</td>
                            <td><input type="checkbox" class="notification-event" data-event="report_reminder" checked></td>
                            <td><input type="checkbox" class="notification-method" data-event="report_reminder" data-method="email" checked></td>
                            <td><input type="checkbox" class="notification-method" data-event="report_reminder" data-method="push" checked></td>
                            <td><input type="checkbox" class="notification-method" data-event="report_reminder" data-method="slack"></td>
                        </tr>
                        <tr>
                            <td>欠勤アラート</td>
                            <td><input type="checkbox" class="notification-event" data-event="absence_alert" checked></td>
                            <td><input type="checkbox" class="notification-method" data-event="absence_alert" data-method="email" checked></td>
                            <td><input type="checkbox" class="notification-method" data-event="absence_alert" data-method="push"></td>
                            <td><input type="checkbox" class="notification-method" data-event="absence_alert" data-method="slack" checked></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="ez-form-group">
                <h3>静音時間</h3>
                <label class="ez-checkbox" style="margin-bottom: 10px;">
                    <input type="checkbox" id="enable-quiet-hours" checked>
                    静音時間を有効にする
                </label>
                <div id="quiet-hours-settings" style="display: flex; gap: 10px; align-items: center; margin-top: 10px;">
                    <input type="time" id="quiet-start" class="ez-form-control" value="22:00" style="width: auto;">
                    <span>～</span>
                    <input type="time" id="quiet-end" class="ez-form-control" value="07:00" style="width: auto;">
                </div>
                <p class="description" style="margin-top: 5px; color: #6B7280;">
                    指定時間内は通知が送信されません（緊急通知を除く）。
                </p>
            </div>
            
            <button type="button" class="ez-btn ez-btn-primary" id="btn-save-notifications">
                <span class="dashicons dashicons-saved"></span>
                設定を保存
            </button>
        </div>
        
        <!-- 業務報告項目タブ -->
        <div id="report-fields" class="ez-tab-content" style="display: none;">
            <h2>業務報告項目設定</h2>
            
            <div class="ez-form-group">
                <p class="description" style="margin-bottom: 20px;">
                    業務報告フォームの項目をカスタマイズできます。ドラッグ＆ドロップで順序を変更できます。
                </p>
                
                <div id="report-fields-container">
                    <?php if (empty($report_fields)): ?>
                        <!-- デフォルトフィールド -->
                        <div class="report-field-item" data-field-id="today_work">
                            <div class="field-header" style="display: flex; align-items: center; gap: 10px; padding: 10px; background: #F9FAFB; border-radius: 8px; margin-bottom: 10px;">
                                <span class="dashicons dashicons-menu handle" style="cursor: move;"></span>
                                <input type="text" name="report_fields[today_work][label]" value="今日の業務内容" class="ez-form-control" style="flex: 1;">
                                <select name="report_fields[today_work][type]" class="ez-form-control" style="width: 150px;">
                                    <option value="textarea" selected>テキストエリア</option>
                                </select>
                                <label class="ez-checkbox" style="margin: 0;">
                                    <input type="checkbox" name="report_fields[today_work][required]" value="1" checked>
                                    必須
                                </label>
                                <button type="button" class="ez-btn ez-btn-danger btn-remove-field" disabled>
                                    <span class="dashicons dashicons-trash"></span>
                                </button>
                            </div>
                        </div>
                        <div class="report-field-item" data-field-id="tomorrow_plan">
                            <div class="field-header" style="display: flex; align-items: center; gap: 10px; padding: 10px; background: #F9FAFB; border-radius: 8px; margin-bottom: 10px;">
                                <span class="dashicons dashicons-menu handle" style="cursor: move;"></span>
                                <input type="text" name="report_fields[tomorrow_plan][label]" value="明日の予定" class="ez-form-control" style="flex: 1;">
                                <select name="report_fields[tomorrow_plan][type]" class="ez-form-control" style="width: 150px;">
                                    <option value="textarea" selected>テキストエリア</option>
                                </select>
                                <label class="ez-checkbox" style="margin: 0;">
                                    <input type="checkbox" name="report_fields[tomorrow_plan][required]" value="1" checked>
                                    必須
                                </label>
                                <button type="button" class="ez-btn ez-btn-danger btn-remove-field" disabled>
                                    <span class="dashicons dashicons-trash"></span>
                                </button>
                            </div>
                        </div>
                        <div class="report-field-item" data-field-id="notes">
                            <div class="field-header" style="display: flex; align-items: center; gap: 10px; padding: 10px; background: #F9FAFB; border-radius: 8px; margin-bottom: 10px;">
                                <span class="dashicons dashicons-menu handle" style="cursor: move;"></span>
                                <input type="text" name="report_fields[notes][label]" value="連絡事項" class="ez-form-control" style="flex: 1;">
                                <select name="report_fields[notes][type]" class="ez-form-control" style="width: 150px;">
                                    <option value="textarea" selected>テキストエリア</option>
                                </select>
                                <label class="ez-checkbox" style="margin: 0;">
                                    <input type="checkbox" name="report_fields[notes][required]" value="1">
                                    必須
                                </label>
                                <button type="button" class="ez-btn ez-btn-danger btn-remove-field" disabled>
                                    <span class="dashicons dashicons-trash"></span>
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($report_fields as $field): ?>
                        <div class="report-field-item" data-field-id="<?php echo esc_attr($field['id']); ?>">
                            <div class="field-header" style="display: flex; align-items: center; gap: 10px; padding: 10px; background: #F9FAFB; border-radius: 8px; margin-bottom: 10px;">
                                <span class="dashicons dashicons-menu handle" style="cursor: move;"></span>
                                <input type="text" name="report_fields[<?php echo esc_attr($field['id']); ?>][label]" 
                                       value="<?php echo esc_attr($field['label']); ?>" class="ez-form-control" style="flex: 1;">
                                <select name="report_fields[<?php echo esc_attr($field['id']); ?>][type]" class="ez-form-control" style="width: 150px;">
                                    <option value="text" <?php selected($field['type'], 'text'); ?>>テキスト</option>
                                    <option value="textarea" <?php selected($field['type'], 'textarea'); ?>>テキストエリア</option>
                                    <option value="number" <?php selected($field['type'], 'number'); ?>>数値</option>
                                    <option value="select" <?php selected($field['type'], 'select'); ?>>選択リスト</option>
                                    <option value="checkbox" <?php selected($field['type'], 'checkbox'); ?>>チェックボックス</option>
                                    <option value="date" <?php selected($field['type'], 'date'); ?>>日付</option>
                                </select>
                                <label class="ez-checkbox" style="margin: 0;">
                                    <input type="checkbox" name="report_fields[<?php echo esc_attr($field['id']); ?>][required]" 
                                           value="1" <?php checked($field['required'], true); ?>>
                                    必須
                                </label>
                                <button type="button" class="ez-btn ez-btn-danger btn-remove-field" 
                                        <?php echo in_array($field['id'], array('today_work', 'tomorrow_plan', 'notes')) ? 'disabled' : ''; ?>>
                                    <span class="dashicons dashicons-trash"></span>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <button type="button" id="btn-add-report-field" class="ez-btn ez-btn-secondary" style="margin-top: 15px;">
                    <span class="dashicons dashicons-plus-alt"></span>
                    項目を追加
                </button>
            </div>
            
            <button type="button" class="ez-btn ez-btn-primary" id="btn-save-report-fields">
                <span class="dashicons dashicons-saved"></span>
                設定を保存
            </button>
        </div>
        
        <!-- 勤怠区分タブ -->
        <div id="attendance-types" class="ez-tab-content" style="display: none;">
            <h2>勤怠区分設定</h2>
            
            <div class="ez-form-group">
                <p class="description" style="margin-bottom: 20px;">
                    勤怠の区分と表示名をカスタマイズできます。
                </p>
                
                <table class="ez-table" style="max-width: 600px;">
                    <thead>
                        <tr>
                            <th>区分コード</th>
                            <th>表示名</th>
                            <th>色</th>
                            <th>有効</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>normal</code></td>
                            <td>
                                <input type="text" name="attendance_types[normal]" class="ez-form-control" 
                                       value="<?php echo esc_attr($attendance_types['normal']); ?>">
                            </td>
                            <td><span class="ez-badge ez-badge-success">緑</span></td>
                            <td><input type="checkbox" checked disabled></td>
                        </tr>
                        <tr>
                            <td><code>late</code></td>
                            <td>
                                <input type="text" name="attendance_types[late]" class="ez-form-control" 
                                       value="<?php echo esc_attr($attendance_types['late']); ?>">
                            </td>
                            <td><span class="ez-badge ez-badge-warning">黄</span></td>
                            <td><input type="checkbox" checked></td>
                        </tr>
                        <tr>
                            <td><code>early_leave</code></td>
                            <td>
                                <input type="text" name="attendance_types[early_leave]" class="ez-form-control" 
                                       value="<?php echo esc_attr($attendance_types['early_leave']); ?>">
                            </td>
                            <td><span class="ez-badge ez-badge-warning">黄</span></td>
                            <td><input type="checkbox" checked></td>
                        </tr>
                        <tr>
                            <td><code>absence</code></td>
                            <td>
                                <input type="text" name="attendance_types[absence]" class="ez-form-control" 
                                       value="<?php echo esc_attr($attendance_types['absence']); ?>">
                            </td>
                            <td><span class="ez-badge ez-badge-danger">赤</span></td>
                            <td><input type="checkbox" checked></td>
                        </tr>
                        <tr>
                            <td><code>paid_leave</code></td>
                            <td>
                                <input type="text" name="attendance_types[paid_leave]" class="ez-form-control" 
                                       value="<?php echo esc_attr($attendance_types['paid_leave']); ?>">
                            </td>
                            <td><span class="ez-badge ez-badge-info">青</span></td>
                            <td><input type="checkbox" checked></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <button type="button" class="ez-btn ez-btn-primary" id="btn-save-attendance-types">
                <span class="dashicons dashicons-saved"></span>
                設定を保存
            </button>
        </div>
        
        <!-- バックアップタブ -->
        <div id="backup" class="ez-tab-content" style="display: none;">
            <h2>バックアップ・リストア</h2>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                <div style="background: #F9FAFB; padding: 20px; border-radius: 8px;">
                    <h3 style="margin-top: 0;">
                        <span class="dashicons dashicons-backup"></span>
                        データバックアップ
                    </h3>
                    <p style="color: #6B7280; margin-bottom: 20px;">
                        現在のデータベースをバックアップファイルとして保存します。
                    </p>
                    <button type="button" class="ez-btn ez-btn-primary" id="btn-create-backup">
                        <span class="dashicons dashicons-download"></span>
                        バックアップを作成
                    </button>
                    
                    <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #E5E7EB;">
                        <h4 style="margin-top: 0;">自動バックアップ</h4>
                        <label class="ez-checkbox">
                            <input type="checkbox" id="enable-auto-backup">
                            自動バックアップを有効にする
                        </label>
                        <select id="backup-frequency" class="ez-form-control" style="margin-top: 10px; max-width: 200px;">
                            <option value="daily">毎日</option>
                            <option value="weekly" selected>週1回</option>
                            <option value="monthly">月1回</option>
                        </select>
                    </div>
                </div>
                
                <div style="background: #FEF3C7; padding: 20px; border-radius: 8px;">
                    <h3 style="margin-top: 0;">
                        <span class="dashicons dashicons-upload"></span>
                        データリストア
                    </h3>
                    <p style="color: #92400E; margin-bottom: 20px;">
                        <strong>警告:</strong> リストアを実行すると、現在のデータは全て上書きされます。
                    </p>
                    <div class="ez-form-group">
                        <label class="ez-form-label">バックアップファイル</label>
                        <input type="file" id="backup-file" accept=".sql,.json" class="ez-form-control">
                    </div>
                    <button type="button" class="ez-btn ez-btn-danger" id="btn-restore-backup">
                        <span class="dashicons dashicons-upload"></span>
                        リストアを実行
                    </button>
                </div>
            </div>
            
            <div style="margin-top: 30px;">
                <h3>バックアップ履歴</h3>
                <table class="ez-table">
                    <thead>
                        <tr>
                            <th>作成日時</th>
                            <th>ファイルサイズ</th>
                            <th>作成者</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 20px; color: #6B7280;">
                                バックアップ履歴はありません
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // タブ切り替え
    $('.ez-tab').on('click', function() {
        $('.ez-tab').removeClass('active');
        $(this).addClass('active');
        
        const tabId = $(this).data('tab');
        $('.ez-tab-content').hide();
        $('#' + tabId).show();
    });
    
    // メールアドレス追加
    $('#btn-add-admin-email').on('click', function() {
        const count = $('.admin-email-field').length;
        if (count >= 3) {
            alert('管理者メールアドレスは3つまでです。');
            return;
        }
        
        const html = `
            <div class="admin-email-field" style="margin-bottom: 10px;">
                <div class="input-group" style="display: flex; gap: 10px; max-width: 500px;">
                    <input type="email" name="admin_emails[]" class="ez-form-control" 
                           placeholder="admin@example.com" style="flex: 1;">
                    <button type="button" class="ez-btn ez-btn-danger btn-remove-email">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </div>
            </div>
        `;
        $('#admin-emails-container').append(html);
    });
    
    // メールアドレス削除
    $(document).on('click', '.btn-remove-email', function() {
        $(this).closest('.admin-email-field').remove();
    });
    
    // Slack設定の表示/非表示
    $('#enable-slack').on('change', function() {
        if ($(this).is(':checked')) {
            $('#slack-settings').show();
        } else {
            $('#slack-settings').hide();
        }
    });
    
    // 静音時間設定の表示/非表示
    $('#enable-quiet-hours').on('change', function() {
        if ($(this).is(':checked')) {
            $('#quiet-hours-settings').show();
        } else {
            $('#quiet-hours-settings').hide();
        }
    });
    
    // 業務報告項目追加
    $('#btn-add-report-field').on('click', function() {
        const fieldId = 'field_' + Date.now();
        const html = `
            <div class="report-field-item" data-field-id="${fieldId}">
                <div class="field-header" style="display: flex; align-items: center; gap: 10px; padding: 10px; background: #F9FAFB; border-radius: 8px; margin-bottom: 10px;">
                    <span class="dashicons dashicons-menu handle" style="cursor: move;"></span>
                    <input type="text" name="report_fields[${fieldId}][label]" placeholder="項目名" class="ez-form-control" style="flex: 1;" required>
                    <select name="report_fields[${fieldId}][type]" class="ez-form-control" style="width: 150px;">
                        <option value="text">テキスト</option>
                        <option value="textarea">テキストエリア</option>
                        <option value="number">数値</option>
                        <option value="select">選択リスト</option>
                        <option value="checkbox">チェックボックス</option>
                        <option value="date">日付</option>
                    </select>
                    <label class="ez-checkbox" style="margin: 0;">
                        <input type="checkbox" name="report_fields[${fieldId}][required]" value="1">
                        必須
                    </label>
                    <button type="button" class="ez-btn ez-btn-danger btn-remove-field">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </div>
            </div>
        `;
        $('#report-fields-container').append(html);
    });
    
    // 業務報告項目削除
    $(document).on('click', '.btn-remove-field', function() {
        if (!$(this).prop('disabled')) {
            $(this).closest('.report-field-item').remove();
        }
    });
    
    // 設定保存（基本設定）
    $('#btn-save-general').on('click', function() {
        const emails = [];
        $('input[name="admin_emails[]"]').each(function() {
            const email = $(this).val();
            if (email) emails.push(email);
        });
        
        const data = {
            action: 'ezcraft_save_settings',
            nonce: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>',
            section: 'general',
            company_name: $('#company-name').val(),
            admin_emails: emails,
            timezone: $('#timezone').val(),
            language: $('#language').val(),
            data_retention: $('#data-retention').val()
        };
        
        saveSettings(data);
    });
    
    // 設定保存共通関数
    function saveSettings(data) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: data,
            success: function(response) {
                if (response.success) {
                    showMessage('success', '設定を保存しました。');
                } else {
                    showMessage('error', '保存に失敗しました: ' + response.data.message);
                }
            },
            error: function() {
                showMessage('error', '通信エラーが発生しました。');
            }
        });
    }
    
    // メッセージ表示
    function showMessage(type, message) {
        const html = `
            <div class="ez-alert ez-alert-${type}" style="margin-bottom: 20px;">
                <span class="dashicons dashicons-${type === 'success' ? 'yes' : 'warning'}"></span>
                ${message}
            </div>
        `;
        $('#settings-message').html(html).show();
        
        setTimeout(function() {
            $('#settings-message').fadeOut();
        }, 3000);
    }
    
    // バックアップ作成
    $('#btn-create-backup').on('click', function() {
        if (!confirm('バックアップを作成しますか？')) {
            return;
        }
        
        window.location.href = '<?php echo admin_url('admin-ajax.php'); ?>?' + $.param({
            action: 'ezcraft_create_backup',
            nonce: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>'
        });
    });
    
    // リストア実行
    $('#btn-restore-backup').on('click', function() {
        const file = $('#backup-file')[0].files[0];
        
        if (!file) {
            alert('バックアップファイルを選択してください。');
            return;
        }
        
        if (!confirm('警告: リストアを実行すると現在のデータは全て上書きされます。\n本当に実行しますか？')) {
            return;
        }
        
        // ファイルアップロード処理
        const formData = new FormData();
        formData.append('action', 'ezcraft_restore_backup');
        formData.append('nonce', '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>');
        formData.append('backup_file', file);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showMessage('success', 'リストアが完了しました。');
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showMessage('error', 'リストアに失敗しました: ' + response.data.message);
                }
            },
            error: function() {
                showMessage('error', '通信エラーが発生しました。');
            }
        });
    });
});
</script>