<?php
/**
 * EZ CRAFT勤怠管理システム - プロフィール編集画面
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

// データベースインスタンス
$db = new EZ_Craft_Database();
$employee = new EZ_Craft_Employee();

// 社員情報取得
$employee_data = $db->get_employee($employee_id);
$pending_changes = $employee_data['pending_changes'] ? json_decode($employee_data['pending_changes'], true) : null;

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#5E3FBE">
    
    <title>プロフィール編集 - EZ CRAFT勤怠管理システム</title>
    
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
        
        /* プロフィールカード */
        .ez-profile-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .ez-profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #E5E7EB;
        }
        
        .ez-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            font-weight: bold;
            margin-right: 20px;
        }
        
        .ez-profile-info h2 {
            font-size: 20px;
            color: #1F2937;
            margin-bottom: 5px;
        }
        
        .ez-profile-info p {
            font-size: 14px;
            color: #6B7280;
        }
        
        /* タブナビゲーション */
        .ez-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #E5E7EB;
        }
        
        .ez-tab {
            padding: 12px 20px;
            background: transparent;
            border: none;
            color: #6B7280;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        
        .ez-tab:hover {
            color: #9333EA;
        }
        
        .ez-tab.active {
            color: #9333EA;
        }
        
        .ez-tab.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 2px;
            background: #9333EA;
        }
        
        /* タブコンテンツ */
        .ez-tab-content {
            display: none;
        }
        
        .ez-tab-content.active {
            display: block;
        }
        
        /* フォーム */
        .ez-form-group {
            margin-bottom: 20px;
        }
        
        .ez-form-label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: #4B5563;
            margin-bottom: 8px;
        }
        
        .ez-form-label .required {
            color: #EF4444;
            margin-left: 3px;
        }
        
        .ez-form-input {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #E5E7EB;
            border-radius: 10px;
            font-size: 14px;
            color: #1F2937;
            transition: border-color 0.3s;
        }
        
        .ez-form-input:focus {
            outline: none;
            border-color: #9333EA;
        }
        
        .ez-form-input:disabled {
            background: #F9FAFB;
            color: #9CA3AF;
            cursor: not-allowed;
        }
        
        .ez-form-hint {
            font-size: 12px;
            color: #9CA3AF;
            margin-top: 5px;
        }
        
        /* 承認待ちメッセージ */
        .ez-pending-notice {
            background: #FEF3C7;
            border: 1px solid #FDE68A;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .ez-pending-notice i {
            color: #F59E0B;
            margin-right: 10px;
            font-size: 18px;
        }
        
        .ez-pending-notice-text {
            flex: 1;
        }
        
        .ez-pending-title {
            font-size: 14px;
            font-weight: 600;
            color: #92400E;
            margin-bottom: 5px;
        }
        
        .ez-pending-changes {
            font-size: 12px;
            color: #78350F;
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
            font-size: 14px;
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
        
        /* パスワード強度 */
        .ez-password-strength {
            margin-top: 10px;
        }
        
        .ez-strength-bar {
            height: 4px;
            background: #E5E7EB;
            border-radius: 2px;
            overflow: hidden;
        }
        
        .ez-strength-fill {
            height: 100%;
            transition: all 0.3s;
        }
        
        .ez-strength-fill.weak {
            width: 33%;
            background: #EF4444;
        }
        
        .ez-strength-fill.medium {
            width: 66%;
            background: #F59E0B;
        }
        
        .ez-strength-fill.strong {
            width: 100%;
            background: #10B981;
        }
        
        .ez-strength-text {
            font-size: 12px;
            margin-top: 5px;
        }
        
        .ez-strength-text.weak {
            color: #EF4444;
        }
        
        .ez-strength-text.medium {
            color: #F59E0B;
        }
        
        .ez-strength-text.strong {
            color: #10B981;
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
        
        /* レスポンシブ */
        @media (max-width: 640px) {
            .ez-container {
                padding: 10px;
            }
            
            .ez-profile-card {
                padding: 20px;
            }
            
            .ez-tabs {
                flex-wrap: wrap;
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
                <i class="fas fa-user-cog"></i>
                プロフィール編集
            </h1>
        </div>

        <!-- プロフィールカード -->
        <div class="ez-profile-card">
            <div class="ez-profile-header">
                <div class="ez-avatar">
                    <?php echo mb_substr($employee_data['name'], 0, 1); ?>
                </div>
                <div class="ez-profile-info">
                    <h2><?php echo esc_html($employee_data['name']); ?></h2>
                    <p>社員コード: <?php echo esc_html($employee_data['employee_code']); ?></p>
                </div>
            </div>

            <!-- 承認待ち通知 -->
            <?php if ($pending_changes): ?>
            <div class="ez-pending-notice">
                <i class="fas fa-exclamation-triangle"></i>
                <div class="ez-pending-notice-text">
                    <div class="ez-pending-title">変更申請が承認待ちです</div>
                    <div class="ez-pending-changes">
                        申請内容: 
                        <?php
                        $change_fields = array();
                        if (isset($pending_changes['phone'])) $change_fields[] = '電話番号';
                        if (isset($pending_changes['address'])) $change_fields[] = '住所';
                        echo implode('、', $change_fields);
                        ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- タブナビゲーション -->
            <div class="ez-tabs">
                <button class="ez-tab active" onclick="switchTab('basic')">
                    基本情報
                </button>
                <button class="ez-tab" onclick="switchTab('password')">
                    パスワード変更
                </button>
            </div>

            <!-- 基本情報タブ -->
            <div class="ez-tab-content active" id="basicTab">
                <form id="profileForm">
                    <div class="ez-form-group">
                        <label class="ez-form-label">社員コード</label>
                        <input type="text" 
                               class="ez-form-input" 
                               value="<?php echo esc_attr($employee_data['employee_code']); ?>" 
                               disabled>
                    </div>

                    <div class="ez-form-group">
                        <label class="ez-form-label">氏名<span class="required">*</span></label>
                        <input type="text" 
                               name="name" 
                               class="ez-form-input" 
                               value="<?php echo esc_attr($employee_data['name']); ?>" 
                               required>
                        <div class="ez-form-hint">※氏名の変更は管理者の承認が必要です</div>
                    </div>

                    <div class="ez-form-group">
                        <label class="ez-form-label">電話番号</label>
                        <input type="tel" 
                               name="phone" 
                               class="ez-form-input" 
                               value="<?php echo esc_attr($employee_data['phone']); ?>" 
                               placeholder="090-1234-5678">
                    </div>

                    <div class="ez-form-group">
                        <label class="ez-form-label">住所</label>
                        <input type="text" 
                               name="address" 
                               class="ez-form-input" 
                               value="<?php echo esc_attr($employee_data['address']); ?>" 
                               placeholder="東京都渋谷区...">
                    </div>

                    <div class="ez-form-group">
                        <label class="ez-form-label">生年月日</label>
                        <input type="date" 
                               name="birthdate" 
                               class="ez-form-input" 
                               value="<?php echo esc_attr($employee_data['birthdate']); ?>">
                    </div>

                    <div class="ez-form-actions">
                        <button type="button" class="ez-btn ez-btn-secondary" onclick="resetForm()">
                            <i class="fas fa-undo"></i> リセット
                        </button>
                        <button type="submit" class="ez-btn ez-btn-primary">
                            <i class="fas fa-save"></i> 変更を保存
                        </button>
                    </div>
                </form>
            </div>

            <!-- パスワード変更タブ -->
            <div class="ez-tab-content" id="passwordTab">
                <form id="passwordForm">
                    <div class="ez-form-group">
                        <label class="ez-form-label">現在のパスワード<span class="required">*</span></label>
                        <input type="password" 
                               name="current_password" 
                               class="ez-form-input" 
                               required>
                    </div>

                    <div class="ez-form-group">
                        <label class="ez-form-label">新しいパスワード<span class="required">*</span></label>
                        <input type="password" 
                               name="new_password" 
                               id="newPassword"
                               class="ez-form-input" 
                               required>
                        <div class="ez-password-strength">
                            <div class="ez-strength-bar">
                                <div class="ez-strength-fill" id="strengthFill"></div>
                            </div>
                            <div class="ez-strength-text" id="strengthText"></div>
                        </div>
                        <div class="ez-form-hint">8文字以上で、英数字を含めてください</div>
                    </div>

                    <div class="ez-form-group">
                        <label class="ez-form-label">新しいパスワード（確認）<span class="required">*</span></label>
                        <input type="password" 
                               name="confirm_password" 
                               class="ez-form-input" 
                               required>
                    </div>

                    <div class="ez-form-actions">
                        <button type="submit" class="ez-btn ez-btn-primary">
                            <i class="fas fa-key"></i> パスワードを変更
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- トースト通知 -->
    <div class="ez-toast" id="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage">保存しました</span>
    </div>

    <script>
        // タブ切り替え
        function switchTab(tab) {
            // タブボタンの状態変更
            document.querySelectorAll('.ez-tab').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // コンテンツの表示切替
            document.querySelectorAll('.ez-tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            if (tab === 'basic') {
                document.getElementById('basicTab').classList.add('active');
            } else {
                document.getElementById('passwordTab').classList.add('active');
            }
        }

        // プロフィールフォーム送信
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'ezcraft_update_profile');
            formData.append('nonce', '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>');
            formData.append('employee_id', <?php echo $employee_id; ?>);
            
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('プロフィールを更新しました', 'success');
                } else {
                    showToast(data.data.message || 'エラーが発生しました', 'error');
                }
            })
            .catch(error => {
                showToast('通信エラーが発生しました', 'error');
            });
        });

        // パスワードフォーム送信
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const newPassword = this.new_password.value;
            const confirmPassword = this.confirm_password.value;
            
            if (newPassword !== confirmPassword) {
                showToast('パスワードが一致しません', 'error');
                return;
            }
            
            if (newPassword.length < 8) {
                showToast('パスワードは8文字以上で設定してください', 'error');
                return;
            }
            
            const formData = new FormData(this);
            formData.append('action', 'ezcraft_change_password');
            formData.append('nonce', '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>');
            formData.append('employee_id', <?php echo $employee_id; ?>);
            
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('パスワードを変更しました', 'success');
                    this.reset();
                } else {
                    showToast(data.data.message || 'エラーが発生しました', 'error');
                }
            })
            .catch(error => {
                showToast('通信エラーが発生しました', 'error');
            });
        });

        // パスワード強度チェック
        document.getElementById('newPassword').addEventListener('input', function() {
            const password = this.value;
            const strengthFill = document.getElementById('strengthFill');
            const strengthText = document.getElementById('strengthText');
            
            if (password.length === 0) {
                strengthFill.className = 'ez-strength-fill';
                strengthText.textContent = '';
                return;
            }
            
            let strength = 0;
            
            // 長さチェック
            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;
            
            // 文字種チェック
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^a-zA-Z0-9]/.test(password)) strength++;
            
            if (strength <= 2) {
                strengthFill.className = 'ez-strength-fill weak';
                strengthText.className = 'ez-strength-text weak';
                strengthText.textContent = '弱い';
            } else if (strength <= 4) {
                strengthFill.className = 'ez-strength-fill medium';
                strengthText.className = 'ez-strength-text medium';
                strengthText.textContent = '普通';
            } else {
                strengthFill.className = 'ez-strength-fill strong';
                strengthText.className = 'ez-strength-text strong';
                strengthText.textContent = '強い';
            }
        });

        // フォームリセット
        function resetForm() {
            document.getElementById('profileForm').reset();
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
    </script>

    <?php wp_footer(); ?>
</body>
</html>