<?php
/**
 * EZ CRAFT勤怠管理システム - 社員ログイン画面
 * 
 * @package EZ_Craft_Attendance
 * @subpackage Templates/Public
 * @version 1.0.0
 */

// 直接アクセスを防ぐ
if (!defined('ABSPATH')) {
    exit;
}

// すでにログイン済みの場合はダッシュボードへリダイレクト
if (isset($_SESSION['ezcraft_employee_session'])) {
    wp_redirect(home_url('/attendance/dashboard'));
    exit;
}

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#5E3FBE">
    
    <title>ログイン - EZ CRAFT勤怠管理システム</title>
    
    <?php wp_head(); ?>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- アニメーションライブラリ -->
    <style>
        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            25% { transform: translateY(-10px) rotate(-5deg); }
            75% { transform: translateY(-10px) rotate(5deg); }
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(0.95); opacity: 0.9; }
        }
        
        @keyframes slideInUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .bg-particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            pointer-events: none;
        }
        
        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            animation: floatUp 15s infinite;
        }
        
        @keyframes floatUp {
            0% {
                transform: translateY(100vh) translateX(0);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(-100vh) translateX(100px);
                opacity: 0;
            }
        }
        
        /* ダークモード対応 */
        @media (prefers-color-scheme: dark) {
            .ez-login-form {
                background: #1E1E1E !important;
                color: #FFFFFF;
            }
            
            .ez-form-input {
                background: #2D2D2D !important;
                color: #FFFFFF;
                border-color: #424242 !important;
            }
        }
    </style>
</head>
<body class="ezcraft-public">
    <div class="ez-login-container">
        <!-- 背景パーティクル効果 -->
        <div class="bg-particles" id="particles"></div>
        
        <div class="ez-login-wrapper">
            <!-- ロゴ -->
            <div class="ez-login-logo">
                <i class="fas fa-fingerprint" style="font-size: 60px; color: #5E3FBE;"></i>
            </div>
            
            <!-- タイトル -->
            <h1 class="ez-login-title">EZ CRAFT</h1>
            <p class="ez-login-subtitle">勤怠管理システム</p>
            
            <!-- ログインフォーム -->
            <form id="login-form" class="ez-login-form">
                <!-- エラーメッセージ表示エリア -->
                <div id="login-error" style="display: none;">
                    <div class="ez-alert ez-alert-error" style="margin-bottom: 20px;">
                        <i class="fas fa-exclamation-circle"></i>
                        <span id="error-message"></span>
                    </div>
                </div>
                
                <!-- 社員コード -->
                <div class="ez-form-group">
                    <label class="ez-form-label" for="employee-code">
                        <i class="fas fa-id-card"></i>
                        社員コード
                    </label>
                    <input type="text" 
                           id="employee-code" 
                           name="employee_code" 
                           class="ez-form-input" 
                           placeholder="例: EZ240001"
                           autocomplete="username"
                           required>
                </div>
                
                <!-- パスワード -->
                <div class="ez-form-group">
                    <label class="ez-form-label" for="password">
                        <i class="fas fa-lock"></i>
                        パスワード
                    </label>
                    <div class="ez-password-wrapper">
                        <input type="password" 
                               id="password" 
                               name="password" 
                               class="ez-form-input" 
                               placeholder="パスワードを入力"
                               autocomplete="current-password"
                               required>
                        <button type="button" class="ez-password-toggle" tabindex="-1">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <!-- 記憶する -->
                <div class="ez-form-group">
                    <label class="ez-checkbox" style="display: flex; align-items: center;">
                        <input type="checkbox" name="remember" id="remember" style="margin-right: 8px;">
                        <span style="font-size: 14px; color: #6B7280;">ログイン状態を保持する</span>
                    </label>
                </div>
                
                <!-- ログインボタン -->
                <button type="submit" class="ez-btn ez-btn-primary" id="login-button">
                    <i class="fas fa-sign-in-alt"></i>
                    ログイン
                </button>
                
                <!-- パスワードを忘れた方 -->
                <div style="text-align: center; margin-top: 20px;">
                    <a href="#" id="forgot-password" style="color: #7C5CE6; text-decoration: none; font-size: 14px;">
                        パスワードをお忘れの方
                    </a>
                </div>
            </form>
            
            <!-- フッター -->
            <div style="text-align: center; margin-top: 40px; color: rgba(255,255,255,0.6); font-size: 12px;">
                <p>&copy; 2024 株式会社EZ CRAFT</p>
                <p style="margin-top: 5px;">
                    <a href="#" style="color: rgba(255,255,255,0.6); text-decoration: none;">利用規約</a>
                    ・
                    <a href="#" style="color: rgba(255,255,255,0.6); text-decoration: none;">プライバシーポリシー</a>
                </p>
            </div>
        </div>
        
        <!-- デモ用クイックログイン（開発環境のみ） -->
        <?php if (WP_DEBUG): ?>
        <div style="position: fixed; bottom: 20px; right: 20px; background: rgba(0,0,0,0.8); padding: 15px; border-radius: 8px; color: white; font-size: 12px;">
            <p style="margin: 0 0 10px 0; font-weight: bold;">デモ用クイックログイン</p>
            <button type="button" class="demo-login" data-code="EZ240001" data-pass="demo1234" 
                    style="display: block; width: 100%; padding: 8px; margin-bottom: 5px; background: #4A90E2; color: white; border: none; border-radius: 4px; cursor: pointer;">
                社員1でログイン
            </button>
            <button type="button" class="demo-login" data-code="EZ240002" data-pass="demo1234" 
                    style="display: block; width: 100%; padding: 8px; background: #4A90E2; color: white; border: none; border-radius: 4px; cursor: pointer;">
                社員2でログイン
            </button>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- パスワードリセットモーダル -->
    <div class="ez-modal-overlay" id="password-reset-modal" style="display: none;">
        <div class="ez-modal">
            <div class="ez-modal-handle"></div>
            <div class="ez-modal-header">
                <h3 class="ez-modal-title">パスワードリセット</h3>
                <button type="button" class="ez-modal-close">&times;</button>
            </div>
            <div class="ez-modal-body">
                <p style="margin-bottom: 20px; color: #6B7280;">
                    登録されているメールアドレスにパスワードリセット用のリンクを送信します。
                </p>
                <form id="password-reset-form">
                    <div class="ez-form-group">
                        <label class="ez-form-label" for="reset-email">
                            <i class="fas fa-envelope"></i>
                            メールアドレス
                        </label>
                        <input type="email" 
                               id="reset-email" 
                               name="email" 
                               class="ez-form-input" 
                               placeholder="example@ez-craft.co.jp"
                               required>
                    </div>
                    <button type="submit" class="ez-btn ez-btn-primary">
                        <i class="fas fa-paper-plane"></i>
                        送信
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php wp_footer(); ?>
    
    <script>
    jQuery(document).ready(function($) {
        // パーティクル生成
        function createParticles() {
            const particlesContainer = $('#particles');
            const particleCount = 50;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = $('<div class="particle"></div>');
                particle.css({
                    left: Math.random() * 100 + '%',
                    animationDelay: Math.random() * 15 + 's',
                    animationDuration: 15 + Math.random() * 10 + 's'
                });
                particlesContainer.append(particle);
            }
        }
        createParticles();
        
        // フォームアニメーション
        $('.ez-login-form').css({
            animation: 'slideInUp 0.5s ease-out'
        });
        
        // パスワード表示/非表示
        $('.ez-password-toggle').on('click', function() {
            const $input = $('#password');
            const $icon = $(this).find('i');
            
            if ($input.attr('type') === 'password') {
                $input.attr('type', 'text');
                $icon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                $input.attr('type', 'password');
                $icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });
        
        // ログイン処理
        $('#login-form').on('submit', function(e) {
            e.preventDefault();
            
            const $form = $(this);
            const $button = $('#login-button');
            const employeeCode = $('#employee-code').val();
            const password = $('#password').val();
            const remember = $('#remember').is(':checked');
            
            // バリデーション
            if (!employeeCode || !password) {
                showError('社員コードとパスワードを入力してください。');
                return;
            }
            
            // ボタンを無効化
            $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> ログイン中...');
            
            // Ajax送信
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'ezcraft_employee_login',
                    nonce: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>',
                    employee_code: employeeCode,
                    password: password,
                    remember: remember
                },
                success: function(response) {
                    if (response.success) {
                        // ログイン成功
                        showSuccess('ログインしました');
                        
                        // セッション情報を保存
                        if (typeof(Storage) !== "undefined") {
                            localStorage.setItem('ezcraft_employee_id', response.data.employee_id);
                            localStorage.setItem('ezcraft_employee_name', response.data.employee_name);
                            localStorage.setItem('ezcraft_session_token', response.data.token);
                        }
                        
                        // アニメーション後にリダイレクト
                        $('.ez-login-form').css({
                            animation: 'pulse 0.5s ease-out'
                        });
                        
                        setTimeout(function() {
                            window.location.href = '<?php echo home_url('/attendance/dashboard'); ?>';
                        }, 500);
                    } else {
                        // ログイン失敗
                        showError(response.data.message || 'ログインに失敗しました。');
                        
                        // フォームを振動させる
                        $form.css({
                            animation: 'shake 0.5s'
                        });
                        
                        setTimeout(function() {
                            $form.css('animation', '');
                        }, 500);
                    }
                },
                error: function() {
                    showError('通信エラーが発生しました。しばらくしてから再度お試しください。');
                },
                complete: function() {
                    $button.prop('disabled', false).html('<i class="fas fa-sign-in-alt"></i> ログイン');
                }
            });
        });
        
        // パスワードリセット
        $('#forgot-password').on('click', function(e) {
            e.preventDefault();
            $('#password-reset-modal').fadeIn(300);
        });
        
        // モーダルを閉じる
        $('.ez-modal-close, .ez-modal-overlay').on('click', function(e) {
            if (e.target === this) {
                $('#password-reset-modal').fadeOut(300);
            }
        });
        
        // パスワードリセットフォーム送信
        $('#password-reset-form').on('submit', function(e) {
            e.preventDefault();
            
            const email = $('#reset-email').val();
            
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'ezcraft_password_reset',
                    nonce: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>',
                    email: email
                },
                success: function(response) {
                    if (response.success) {
                        showSuccess('パスワードリセット用のメールを送信しました。');
                        $('#password-reset-modal').fadeOut(300);
                        $('#password-reset-form')[0].reset();
                    } else {
                        showError(response.data.message || '送信に失敗しました。');
                    }
                },
                error: function() {
                    showError('通信エラーが発生しました。');
                }
            });
        });
        
        // デモ用クイックログイン
        $('.demo-login').on('click', function() {
            const code = $(this).data('code');
            const pass = $(this).data('pass');
            
            $('#employee-code').val(code);
            $('#password').val(pass);
            $('#login-form').submit();
        });
        
        // エラー表示
        function showError(message) {
            $('#error-message').text(message);
            $('#login-error').fadeIn(300);
            
            setTimeout(function() {
                $('#login-error').fadeOut(300);
            }, 5000);
        }
        
        // 成功表示
        function showSuccess(message) {
            const html = `
                <div class="ez-toast ez-toast-success" style="position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 10000;">
                    <i class="fas fa-check-circle"></i>
                    <span>${message}</span>
                </div>
            `;
            $('body').append(html);
            
            setTimeout(function() {
                $('.ez-toast').fadeOut(300, function() {
                    $(this).remove();
                });
            }, 2000);
        }
        
        // Enterキーでのフォーカス移動
        $('#employee-code').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                $('#password').focus();
            }
        });
        
        // 振動アニメーション用CSS
        const shakeStyle = `
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                10%, 30%, 50%, 70%, 90% { transform: translateX(-10px); }
                20%, 40%, 60%, 80% { transform: translateX(10px); }
            }
        `;
        $('<style>').text(shakeStyle).appendTo('head');
        
        // PWA対応
        if ('serviceWorker' in navigator && 'PushManager' in window) {
            // Service Workerの登録
            navigator.serviceWorker.register('/sw.js')
                .then(function(registration) {
                    console.log('Service Worker registered');
                })
                .catch(function(error) {
                    console.log('Service Worker registration failed:', error);
                });
        }
        
        // オフライン検知
        window.addEventListener('online', function() {
            $('.ez-login-container').removeClass('offline');
        });
        
        window.addEventListener('offline', function() {
            $('.ez-login-container').addClass('offline');
            showError('インターネット接続が切断されました。');
        });
    });
    </script>
</body>
</html>