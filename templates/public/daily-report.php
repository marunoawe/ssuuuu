<?php
/**
 * EZ CRAFT勤怠管理システム - 日報入力画面
 * 
 * @package EZ_Craft_Attendance
 * @subpackage Templates/Public
 * @version 1.0.0
 */

// 直接アクセスを防ぐ
if (!defined('ABSPATH')) {
    exit;
}

// ログインチェック
if (!isset($_SESSION['ezcraft_employee_session'])) {
    wp_redirect(home_url('/attendance/login'));
    exit;
}

$employee_id = $_SESSION['ezcraft_employee_session']['employee_id'];
$employee_name = $_SESSION['ezcraft_employee_session']['name'];

// データベースインスタンス
$db = new EZ_Craft_Database();
$report = new EZ_Craft_Report();

// 選択日付（デフォルトは今日）
$selected_date = isset($_GET['date']) ? sanitize_text_field($_GET['date']) : current_time('Y-m-d');

// 既存の報告を取得
$existing_report = $report->get_report_by_date($employee_id, $selected_date);

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#5E3FBE">
    
    <title>日報入力 - EZ CRAFT勤怠管理システム</title>
    
    <?php wp_head(); ?>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #1F2937;
        }
        
        .ez-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* ヘッダー */
        .ez-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .ez-header-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        
        .ez-back-btn {
            display: inline-flex;
            align-items: center;
            color: #6B7280;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }
        
        .ez-back-btn:hover {
            color: #9333EA;
        }
        
        .ez-back-btn i {
            margin-right: 5px;
        }
        
        .ez-page-title {
            font-size: 24px;
            font-weight: 600;
            color: #1F2937;
            display: flex;
            align-items: center;
        }
        
        .ez-page-title i {
            margin-right: 10px;
            color: #9333EA;
        }
        
        /* 日付選択 */
        .ez-date-selector {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .ez-date-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #E5E7EB;
            border-radius: 10px;
            font-size: 16px;
            color: #1F2937;
            transition: border-color 0.3s;
        }
        
        .ez-date-input:focus {
            outline: none;
            border-color: #9333EA;
        }
        
        /* フォームコンテナ */
        .ez-form-container {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .ez-form-group {
            margin-bottom: 25px;
        }
        
        .ez-form-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #4B5563;
            margin-bottom: 8px;
        }
        
        .ez-form-label .required {
            color: #EF4444;
            margin-left: 3px;
        }
        
        .ez-form-input,
        .ez-form-textarea,
        .ez-form-select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #E5E7EB;
            border-radius: 10px;
            font-size: 14px;
            color: #1F2937;
            transition: border-color 0.3s;
            font-family: inherit;
        }
        
        .ez-form-textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .ez-form-input:focus,
        .ez-form-textarea:focus,
        .ez-form-select:focus {
            outline: none;
            border-color: #9333EA;
        }
        
        .ez-form-hint {
            font-size: 12px;
            color: #9CA3AF;
            margin-top: 5px;
        }
        
        /* チェックボックス */
        .ez-checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .ez-checkbox {
            display: flex;
            align-items: center;
        }
        
        .ez-checkbox input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin-right: 8px;
            cursor: pointer;
        }
        
        .ez-checkbox label {
            font-size: 14px;
            color: #4B5563;
            cursor: pointer;
        }
        
        /* ボタン */
        .ez-form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .ez-btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .ez-btn i {
            margin-right: 8px;
        }
        
        .ez-btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            flex: 1;
        }
        
        .ez-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .ez-btn-secondary {
            background: #F3F4F6;
            color: #6B7280;
        }
        
        .ez-btn-secondary:hover {
            background: #E5E7EB;
        }
        
        .ez-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* ステータスバッジ */
        .ez-status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .ez-status-badge.saved {
            background: #D1FAE5;
            color: #059669;
        }
        
        .ez-status-badge.checked {
            background: #DBEAFE;
            color: #2563EB;
        }
        
        .ez-status-badge.draft {
            background: #FEF3C7;
            color: #D97706;
        }
        
        /* アラート */
        .ez-alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .ez-alert i {
            margin-right: 10px;
            font-size: 18px;
        }
        
        .ez-alert-info {
            background: #EFF6FF;
            color: #1E40AF;
            border: 1px solid #BFDBFE;
        }
        
        .ez-alert-success {
            background: #F0FDF4;
            color: #166534;
            border: 1px solid #BBF7D0;
        }
        
        .ez-alert-warning {
            background: #FFFBEB;
            color: #92400E;
            border: 1px solid #FDE68A;
        }
        
        /* 通知トースト */
        .ez-toast {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%) translateY(100px);
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            transition: all 0.3s ease;
        }
        
        .ez-toast.show {
            transform: translateX(-50%) translateY(0);
            opacity: 1;
        }
        
        .ez-toast.success {
            border-left: 4px solid #10B981;
        }
        
        .ez-toast.error {
            border-left: 4px solid #EF4444;
        }
        
        /* ローディング */
        .ez-loading {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .ez-loading.active {
            opacity: 1;
            visibility: visible;
        }
        
        .ez-loading-spinner {
            width: 50px;
            height: 50px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* レスポンシブ */
        @media (max-width: 640px) {
            .ez-container {
                padding: 10px;
            }
            
            .ez-form-container {
                padding: 20px;
            }
            
            .ez-form-actions {
                flex-direction: column;
            }
            
            .ez-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="ez-container">
        <!-- ヘッダー -->
        <div class="ez-header">
            <div class="ez-header-top">
                <a href="<?php echo home_url('/attendance/dashboard'); ?>" class="ez-back-btn">
                    <i class="fas fa-arrow-left"></i> 戻る
                </a>
            </div>
            <h1 class="ez-page-title">
                <i class="fas fa-edit"></i>
                日報入力
            </h1>
        </div>

        <!-- 日付選択 -->
        <div class="ez-date-selector">
            <input type="date" 
                   id="reportDate" 
                   class="ez-date-input" 
                   value="<?php echo esc_attr($selected_date); ?>"
                   max="<?php echo current_time('Y-m-d'); ?>">
        </div>

        <!-- 既存報告の通知 -->
        <?php if ($existing_report): ?>
        <div class="ez-alert ez-alert-info">
            <i class="fas fa-info-circle"></i>
            <div>
                この日の報告は既に提出済みです。
                <?php if ($existing_report['is_checked']): ?>
                <span class="ez-status-badge checked">確認済み</span>
                <?php else: ?>
                <span class="ez-status-badge saved">提出済み</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- フォーム -->
        <div class="ez-form-container">
            <form id="reportForm">
                <!-- 今日の業務内容 -->
                <div class="ez-form-group">
                    <label class="ez-form-label">
                        今日の業務内容<span class="required">*</span>
                    </label>
                    <textarea 
                        name="today_work" 
                        class="ez-form-textarea" 
                        placeholder="本日行った業務内容を具体的に記入してください"
                        required><?php echo $existing_report ? esc_textarea($existing_report['today_work']) : ''; ?></textarea>
                    <div class="ez-form-hint">例：会議参加、資料作成、顧客対応など</div>
                </div>

                <!-- 明日の予定 -->
                <div class="ez-form-group">
                    <label class="ez-form-label">
                        明日の予定<span class="required">*</span>
                    </label>
                    <textarea 
                        name="tomorrow_plan" 
                        class="ez-form-textarea" 
                        placeholder="明日の予定を記入してください"
                        required><?php echo $existing_report ? esc_textarea($existing_report['tomorrow_plan']) : ''; ?></textarea>
                </div>

                <!-- 課題・問題点 -->
                <div class="ez-form-group">
                    <label class="ez-form-label">
                        課題・問題点
                    </label>
                    <textarea 
                        name="issues" 
                        class="ez-form-textarea" 
                        placeholder="業務上の課題や問題点があれば記入してください"><?php echo $existing_report ? esc_textarea($existing_report['issues']) : ''; ?></textarea>
                </div>

                <!-- 連絡事項 -->
                <div class="ez-form-group">
                    <label class="ez-form-label">
                        連絡事項
                    </label>
                    <textarea 
                        name="notes" 
                        class="ez-form-textarea" 
                        placeholder="チームへの連絡事項があれば記入してください"><?php echo $existing_report ? esc_textarea($existing_report['notes']) : ''; ?></textarea>
                </div>

                <!-- 業務カテゴリ -->
                <div class="ez-form-group">
                    <label class="ez-form-label">
                        業務カテゴリ
                    </label>
                    <div class="ez-checkbox-group">
                        <?php
                        $categories = array(
                            'development' => '開発',
                            'meeting' => '会議',
                            'document' => '資料作成',
                            'customer' => '顧客対応',
                            'other' => 'その他'
                        );
                        
                        $selected_categories = $existing_report ? json_decode($existing_report['categories'], true) : array();
                        
                        foreach ($categories as $value => $label):
                        ?>
                        <div class="ez-checkbox">
                            <input type="checkbox" 
                                   id="cat_<?php echo $value; ?>" 
                                   name="categories[]" 
                                   value="<?php echo $value; ?>"
                                   <?php echo in_array($value, $selected_categories) ? 'checked' : ''; ?>>
                            <label for="cat_<?php echo $value; ?>"><?php echo $label; ?></label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ボタン -->
                <div class="ez-form-actions">
                    <button type="button" class="ez-btn ez-btn-secondary" id="saveDraftBtn">
                        <i class="fas fa-save"></i> 下書き保存
                    </button>
                    <button type="submit" class="ez-btn ez-btn-primary">
                        <i class="fas fa-paper-plane"></i> 提出
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- トースト通知 -->
    <div class="ez-toast" id="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage">保存しました</span>
    </div>

    <!-- ローディング -->
    <div class="ez-loading" id="loading">
        <div class="ez-loading-spinner"></div>
    </div>

    <script>
        // 日付変更時
        document.getElementById('reportDate').addEventListener('change', function() {
            window.location.href = '<?php echo home_url('/attendance/daily-report'); ?>?date=' + this.value;
        });

        // フォーム送信
        document.getElementById('reportForm').addEventListener('submit', function(e) {
            e.preventDefault();
            submitReport(false);
        });

        // 下書き保存
        document.getElementById('saveDraftBtn').addEventListener('click', function() {
            submitReport(true);
        });

        // 報告送信
        function submitReport(isDraft) {
            showLoading();
            
            const formData = new FormData(document.getElementById('reportForm'));
            formData.append('action', 'ezcraft_submit_report');
            formData.append('nonce', '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>');
            formData.append('employee_id', <?php echo $employee_id; ?>);
            formData.append('report_date', document.getElementById('reportDate').value);
            formData.append('is_draft', isDraft ? '1' : '0');
            
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showToast(isDraft ? '下書きを保存しました' : '日報を提出しました', 'success');
                    if (!isDraft) {
                        setTimeout(() => {
                            window.location.href = '<?php echo home_url('/attendance/dashboard'); ?>';
                        }, 1500);
                    }
                } else {
                    showToast(data.data.message || 'エラーが発生しました', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showToast('通信エラーが発生しました', 'error');
            });
        }

        // トースト表示
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const icon = toast.querySelector('i');
            
            document.getElementById('toastMessage').textContent = message;
            toast.className = `ez-toast ${type}`;
            
            if (type === 'success') {
                icon.className = 'fas fa-check-circle';
            } else {
                icon.className = 'fas fa-exclamation-circle';
            }
            
            toast.classList.add('show');
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        // ローディング表示
        function showLoading() {
            document.getElementById('loading').classList.add('active');
        }

        function hideLoading() {
            document.getElementById('loading').classList.remove('active');
        }
    </script>

    <?php wp_footer(); ?>
</body>
</html>