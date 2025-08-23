<?php
/**
 * EZ CRAFT勤怠管理システム - タイムカード打刻画面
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
$timecard = new EZ_Craft_Timecard();

// 本日の打刻記録を取得
$today_record = $timecard->get_today_record($employee_id);
$current_status = $timecard->get_today_status($employee_id);

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#5E3FBE">
    
    <title>タイムカード打刻 - EZ CRAFT勤怠管理システム</title>
    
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
            max-width: 500px;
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
        
        .ez-employee-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .ez-employee-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            font-weight: bold;
        }
        
        .ez-employee-details h2 {
            font-size: 18px;
            color: #1F2937;
            margin-bottom: 5px;
        }
        
        .ez-employee-details p {
            font-size: 14px;
            color: #6B7280;
        }
        
        /* 時計表示 */
        .ez-clock-container {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 20px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .ez-current-time {
            font-size: 48px;
            font-weight: 300;
            color: #1F2937;
            letter-spacing: 2px;
            margin-bottom: 10px;
            font-variant-numeric: tabular-nums;
        }
        
        .ez-current-date {
            font-size: 16px;
            color: #6B7280;
            margin-bottom: 20px;
        }
        
        .ez-status-indicator {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .ez-status-indicator.not-clocked {
            background: #FEE2E2;
            color: #DC2626;
        }
        
        .ez-status-indicator.clocked-in {
            background: #D1FAE5;
            color: #059669;
        }
        
        .ez-status-indicator.clocked-out {
            background: #E5E7EB;
            color: #6B7280;
        }
        
        .ez-status-indicator i {
            margin-right: 8px;
        }
        
        /* 打刻ボタン */
        .ez-punch-container {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .ez-punch-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .ez-punch-btn {
            padding: 20px;
            border: none;
            border-radius: 15px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .ez-punch-btn i {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .ez-punch-btn.clock-in {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white;
        }
        
        .ez-punch-btn.clock-out {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
            color: white;
        }
        
        .ez-punch-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .ez-punch-btn:not(:disabled):hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .ez-punch-btn:not(:disabled):active {
            transform: scale(0.98);
        }
        
        /* 休憩ボタン */
        .ez-break-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        
        .ez-break-btn {
            padding: 12px;
            border: 2px solid #E5E7EB;
            background: white;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            color: #6B7280;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .ez-break-btn:hover {
            border-color: #9333EA;
            color: #9333EA;
            background: #FAF5FF;
        }
        
        .ez-break-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* 本日の記録 */
        .ez-today-record {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .ez-record-title {
            font-size: 16px;
            font-weight: 600;
            color: #1F2937;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        
        .ez-record-title i {
            margin-right: 8px;
            color: #9333EA;
        }
        
        .ez-record-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #F3F4F6;
        }
        
        .ez-record-item:last-child {
            border-bottom: none;
        }
        
        .ez-record-label {
            font-size: 14px;
            color: #6B7280;
        }
        
        .ez-record-value {
            font-size: 14px;
            font-weight: 500;
            color: #1F2937;
        }
        
        /* クイックメニュー */
        .ez-quick-menu {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .ez-menu-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }
        
        .ez-menu-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 15px;
            border-radius: 10px;
            background: #F9FAFB;
            text-decoration: none;
            color: #1F2937;
            transition: all 0.3s ease;
        }
        
        .ez-menu-item:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: translateY(-2px);
        }
        
        .ez-menu-item i {
            font-size: 24px;
            margin-bottom: 8px;
        }
        
        .ez-menu-item span {
            font-size: 12px;
            font-weight: 500;
        }
        
        /* 通知トースト */
        .ez-toast {
            position: fixed;
            bottom: 80px;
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
        
        .ez-toast i {
            margin-right: 10px;
            font-size: 20px;
        }
        
        .ez-toast.success i {
            color: #10B981;
        }
        
        .ez-toast.error i {
            color: #EF4444;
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
            
            .ez-current-time {
                font-size: 36px;
            }
            
            .ez-punch-buttons {
                grid-template-columns: 1fr;
            }
            
            .ez-menu-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        /* PWA対応 */
        .offline-indicator {
            position: fixed;
            top: 10px;
            left: 50%;
            transform: translateX(-50%);
            background: #FEF3C7;
            color: #92400E;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            display: none;
            z-index: 1000;
        }
        
        body.offline .offline-indicator {
            display: block;
        }
    </style>
</head>
<body>
    <!-- オフラインインジケーター -->
    <div class="offline-indicator">
        <i class="fas fa-wifi-slash"></i> オフラインモード
    </div>

    <div class="ez-container">
        <!-- ヘッダー -->
        <div class="ez-header">
            <div class="ez-employee-info">
                <div style="display: flex; align-items: center;">
                    <div class="ez-employee-avatar">
                        <?php echo mb_substr($employee_name, 0, 1); ?>
                    </div>
                    <div class="ez-employee-details" style="margin-left: 15px;">
                        <h2><?php echo esc_html($employee_name); ?></h2>
                        <p>社員コード: <?php echo esc_html($_SESSION['ezcraft_employee_session']['employee_code']); ?></p>
                    </div>
                </div>
                <a href="<?php echo wp_logout_url(home_url('/attendance/login')); ?>" 
                   style="color: #6B7280; font-size: 20px;">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>

        <!-- 時計表示 -->
        <div class="ez-clock-container">
            <div class="ez-current-time" id="currentTime">00:00:00</div>
            <div class="ez-current-date" id="currentDate">0000年00月00日（月）</div>
            
            <div class="ez-status-indicator <?php 
                if (!$today_record || !$today_record['clock_in']) {
                    echo 'not-clocked';
                } elseif ($today_record['clock_in'] && !$today_record['clock_out']) {
                    echo 'clocked-in';
                } else {
                    echo 'clocked-out';
                }
            ?>" id="statusIndicator">
                <?php if (!$today_record || !$today_record['clock_in']): ?>
                    <i class="fas fa-circle"></i> 未出勤
                <?php elseif ($today_record['clock_in'] && !$today_record['clock_out']): ?>
                    <i class="fas fa-circle"></i> 勤務中
                <?php else: ?>
                    <i class="fas fa-check-circle"></i> 退勤済み
                <?php endif; ?>
            </div>
        </div>

        <!-- 打刻ボタン -->
        <div class="ez-punch-container">
            <div class="ez-punch-buttons">
                <button class="ez-punch-btn clock-in" id="clockInBtn" 
                        <?php echo ($today_record && $today_record['clock_in']) ? 'disabled' : ''; ?>>
                    <i class="fas fa-sign-in-alt"></i>
                    出勤
                </button>
                <button class="ez-punch-btn clock-out" id="clockOutBtn"
                        <?php echo (!$today_record || !$today_record['clock_in'] || $today_record['clock_out']) ? 'disabled' : ''; ?>>
                    <i class="fas fa-sign-out-alt"></i>
                    退勤
                </button>
            </div>
            
            <!-- 休憩ボタン -->
            <div class="ez-break-buttons">
                <button class="ez-break-btn" id="breakStartBtn"
                        <?php echo (!$today_record || !$today_record['clock_in'] || $today_record['clock_out']) ? 'disabled' : ''; ?>>
                    <i class="fas fa-pause"></i> 休憩開始
                </button>
                <button class="ez-break-btn" id="breakEndBtn" disabled>
                    <i class="fas fa-play"></i> 休憩終了
                </button>
            </div>
        </div>

        <!-- 本日の記録 -->
        <div class="ez-today-record">
            <div class="ez-record-title">
                <i class="fas fa-clipboard-list"></i>
                本日の勤怠記録
            </div>
            
            <div class="ez-record-item">
                <span class="ez-record-label">出勤時刻</span>
                <span class="ez-record-value" id="todayClockIn">
                    <?php echo $today_record && $today_record['clock_in'] ? 
                        date('H:i', strtotime($today_record['clock_in'])) : '--:--'; ?>
                </span>
            </div>
            
            <div class="ez-record-item">
                <span class="ez-record-label">退勤時刻</span>
                <span class="ez-record-value" id="todayClockOut">
                    <?php echo $today_record && $today_record['clock_out'] ? 
                        date('H:i', strtotime($today_record['clock_out'])) : '--:--'; ?>
                </span>
            </div>
            
            <div class="ez-record-item">
                <span class="ez-record-label">休憩時間</span>
                <span class="ez-record-value" id="todayBreakTime">
                    <?php echo $today_record ? ($today_record['break_time'] ?? 0) : 0; ?>分
                </span>
            </div>
            
            <div class="ez-record-item">
                <span class="ez-record-label">勤務時間</span>
                <span class="ez-record-value" id="todayWorkHours">
                    <?php 
                    if ($today_record && $today_record['clock_in'] && $today_record['clock_out']) {
                        $work_hours = $db->calculate_work_hours(
                            $today_record['clock_in'],
                            $today_record['clock_out'],
                            $today_record['break_time'] ?? 0
                        );
                        echo number_format($work_hours, 1) . '時間';
                    } else {
                        echo '--:--';
                    }
                    ?>
                </span>
            </div>
        </div>

        <!-- クイックメニュー -->
        <div class="ez-quick-menu">
            <div class="ez-menu-grid">
                <a href="<?php echo home_url('/attendance/daily-report'); ?>" class="ez-menu-item">
                    <i class="fas fa-edit"></i>
                    <span>日報入力</span>
                </a>
                <a href="<?php echo home_url('/attendance/my-attendance'); ?>" class="ez-menu-item">
                    <i class="fas fa-calendar-check"></i>
                    <span>勤怠確認</span>
                </a>
                <a href="<?php echo home_url('/attendance/my-profile'); ?>" class="ez-menu-item">
                    <i class="fas fa-user"></i>
                    <span>プロフィール</span>
                </a>
            </div>
        </div>
    </div>

    <!-- トースト通知 -->
    <div class="ez-toast" id="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage">打刻しました</span>
    </div>

    <!-- ローディング -->
    <div class="ez-loading" id="loading">
        <div class="ez-loading-spinner"></div>
    </div>

    <script>
        // グローバル変数
        let isOnline = navigator.onLine;
        let isBreakTime = false;
        let breakStartTime = null;
        
        // オフライン検知
        window.addEventListener('online', () => {
            isOnline = true;
            document.body.classList.remove('offline');
            syncOfflineData();
        });
        
        window.addEventListener('offline', () => {
            isOnline = false;
            document.body.classList.add('offline');
        });

        // 時計更新
        function updateClock() {
            const now = new Date();
            const time = now.toLocaleTimeString('ja-JP', { hour12: false });
            const date = now.toLocaleDateString('ja-JP', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                weekday: 'long'
            });
            
            document.getElementById('currentTime').textContent = time;
            document.getElementById('currentDate').textContent = date;
        }
        
        updateClock();
        setInterval(updateClock, 1000);

        // 打刻処理
        document.getElementById('clockInBtn').addEventListener('click', function() {
            punchTime('in');
        });
        
        document.getElementById('clockOutBtn').addEventListener('click', function() {
            punchTime('out');
        });

        // 休憩処理
        document.getElementById('breakStartBtn').addEventListener('click', function() {
            startBreak();
        });
        
        document.getElementById('breakEndBtn').addEventListener('click', function() {
            endBreak();
        });

        // 打刻関数
        function punchTime(type) {
            showLoading();
            
            const timestamp = new Date().toISOString();
            
            // 位置情報取得（オプション）
            if (navigator.geolocation && isOnline) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        sendPunchRequest(type, timestamp, {
                            latitude: position.coords.latitude,
                            longitude: position.coords.longitude
                        });
                    },
                    (error) => {
                        // 位置情報取得失敗でも打刻は続行
                        sendPunchRequest(type, timestamp, null);
                    }
                );
            } else {
                sendPunchRequest(type, timestamp, null);
            }
        }

        // 打刻リクエスト送信
        function sendPunchRequest(type, timestamp, location) {
            if (!isOnline) {
                // オフライン時はローカルストレージに保存
                saveOfflinePunch(type, timestamp, location);
                updateUIAfterPunch(type, timestamp);
                hideLoading();
                showToast(type === 'in' ? '出勤打刻しました（オフライン）' : '退勤打刻しました（オフライン）', 'success');
                return;
            }
            
            // Ajax送信
            const formData = new FormData();
            formData.append('action', 'ezcraft_punch_time');
            formData.append('nonce', '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>');
            formData.append('employee_id', <?php echo $employee_id; ?>);
            formData.append('type', type);
            formData.append('timestamp', timestamp);
            if (location) {
                formData.append('location', JSON.stringify(location));
            }
            
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    updateUIAfterPunch(type, timestamp);
                    showToast(type === 'in' ? '出勤打刻しました' : '退勤打刻しました', 'success');
                } else {
                    showToast(data.data.message || 'エラーが発生しました', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showToast('通信エラーが発生しました', 'error');
            });
        }

        // UI更新
        function updateUIAfterPunch(type, timestamp) {
            const time = new Date(timestamp).toLocaleTimeString('ja-JP', {
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            });
            
            if (type === 'in') {
                document.getElementById('clockInBtn').disabled = true;
                document.getElementById('clockOutBtn').disabled = false;
                document.getElementById('breakStartBtn').disabled = false;
                document.getElementById('todayClockIn').textContent = time;
                document.getElementById('statusIndicator').className = 'ez-status-indicator clocked-in';
                document.getElementById('statusIndicator').innerHTML = '<i class="fas fa-circle"></i> 勤務中';
            } else {
                document.getElementById('clockOutBtn').disabled = true;
                document.getElementById('breakStartBtn').disabled = true;
                document.getElementById('breakEndBtn').disabled = true;
                document.getElementById('todayClockOut').textContent = time;
                document.getElementById('statusIndicator').className = 'ez-status-indicator clocked-out';
                document.getElementById('statusIndicator').innerHTML = '<i class="fas fa-check-circle"></i> 退勤済み';
                calculateWorkHours();
            }
        }

        // 休憩開始
        function startBreak() {
            isBreakTime = true;
            breakStartTime = new Date();
            document.getElementById('breakStartBtn').disabled = true;
            document.getElementById('breakEndBtn').disabled = false;
            showToast('休憩を開始しました', 'success');
        }

        // 休憩終了
        function endBreak() {
            if (!isBreakTime || !breakStartTime) return;
            
            const breakEndTime = new Date();
            const breakMinutes = Math.floor((breakEndTime - breakStartTime) / 60000);
            
            // 休憩時間を加算
            const currentBreak = parseInt(document.getElementById('todayBreakTime').textContent) || 0;
            const totalBreak = currentBreak + breakMinutes;
            document.getElementById('todayBreakTime').textContent = totalBreak + '分';
            
            isBreakTime = false;
            breakStartTime = null;
            document.getElementById('breakStartBtn').disabled = false;
            document.getElementById('breakEndBtn').disabled = true;
            
            // サーバーに送信
            if (isOnline) {
                const formData = new FormData();
                formData.append('action', 'ezcraft_break_time');
                formData.append('nonce', '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>');
                formData.append('employee_id', <?php echo $employee_id; ?>);
                formData.append('action_type', 'end');
                formData.append('break_minutes', breakMinutes);
                
                fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                    method: 'POST',
                    body: formData
                });
            }
            
            showToast(`休憩を終了しました（${breakMinutes}分）`, 'success');
            calculateWorkHours();
        }

        // 勤務時間計算
        function calculateWorkHours() {
            const clockIn = document.getElementById('todayClockIn').textContent;
            const clockOut = document.getElementById('todayClockOut').textContent;
            const breakTime = parseInt(document.getElementById('todayBreakTime').textContent) || 0;
            
            if (clockIn !== '--:--' && clockOut !== '--:--') {
                const start = new Date('2000-01-01 ' + clockIn);
                const end = new Date('2000-01-01 ' + clockOut);
                const diff = (end - start) / 1000 / 60; // 分単位
                const workMinutes = diff - breakTime;
                const workHours = (workMinutes / 60).toFixed(1);
                
                document.getElementById('todayWorkHours').textContent = workHours + '時間';
            }
        }

        // オフラインデータ保存
        function saveOfflinePunch(type, timestamp, location) {
            const offlineData = JSON.parse(localStorage.getItem('ezcraft_offline_punches') || '[]');
            offlineData.push({
                employee_id: <?php echo $employee_id; ?>,
                type: type,
                timestamp: timestamp,
                location: location
            });
            localStorage.setItem('ezcraft_offline_punches', JSON.stringify(offlineData));
        }

        // オフラインデータ同期
        function syncOfflineData() {
            const offlineData = JSON.parse(localStorage.getItem('ezcraft_offline_punches') || '[]');
            if (offlineData.length === 0) return;
            
            const formData = new FormData();
            formData.append('action', 'ezcraft_sync_offline_data');
            formData.append('nonce', '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>');
            formData.append('data', JSON.stringify(offlineData));
            
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    localStorage.removeItem('ezcraft_offline_punches');
                    showToast('オフラインデータを同期しました', 'success');
                }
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

        // 初期化時にオフラインデータ同期
        if (isOnline) {
            syncOfflineData();
        }
    </script>

    <?php wp_footer(); ?>
</body>
</html>