<?php
/**
 * EZ CRAFT勤怠管理システム - 勤怠確認画面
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

// 月の選択（デフォルトは今月）
$selected_year = isset($_GET['year']) ? intval($_GET['year']) : current_time('Y');
$selected_month = isset($_GET['month']) ? intval($_GET['month']) : current_time('n');

// 月間勤怠データ取得
$monthly_data = $timecard->get_attendance_history($employee_id, $selected_year, $selected_month);
$monthly_stats = $timecard->get_monthly_statistics($employee_id, $selected_year, $selected_month);

// カレンダー用の日数取得
$days_in_month = date('t', mktime(0, 0, 0, $selected_month, 1, $selected_year));
$first_day_of_week = date('w', mktime(0, 0, 0, $selected_month, 1, $selected_year));

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#5E3FBE">
    
    <title>勤怠確認 - EZ CRAFT勤怠管理システム</title>
    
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
            max-width: 1200px;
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
        
        /* 月選択 */
        .ez-month-selector {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .ez-month-nav {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .ez-month-btn {
            width: 36px;
            height: 36px;
            border: none;
            background: #F3F4F6;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            color: #6B7280;
        }
        
        .ez-month-btn:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .ez-month-display {
            font-size: 18px;
            font-weight: 600;
            color: #1F2937;
            min-width: 120px;
            text-align: center;
        }
        
        /* 統計カード */
        .ez-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .ez-stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        
        .ez-stat-label {
            font-size: 12px;
            color: #6B7280;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
        }
        
        .ez-stat-label i {
            margin-right: 5px;
            font-size: 14px;
        }
        
        .ez-stat-value {
            font-size: 24px;
            font-weight: 700;
            color: #1F2937;
        }
        
        .ez-stat-unit {
            font-size: 14px;
            color: #9CA3AF;
            margin-left: 3px;
        }
        
        /* カレンダー */
        .ez-calendar-container {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .ez-calendar {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .ez-calendar th,
        .ez-calendar td {
            padding: 10px;
            text-align: center;
            border: 1px solid #E5E7EB;
        }
        
        .ez-calendar th {
            background: #F9FAFB;
            font-size: 12px;
            font-weight: 600;
            color: #6B7280;
        }
        
        .ez-calendar th:first-child {
            border-top-left-radius: 10px;
        }
        
        .ez-calendar th:last-child {
            border-top-right-radius: 10px;
        }
        
        .ez-calendar td {
            background: white;
            vertical-align: top;
            height: 80px;
            position: relative;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .ez-calendar td:hover {
            background: #F3F4F6;
        }
        
        .ez-calendar td.today {
            background: #FEF3C7;
        }
        
        .ez-calendar td.sunday {
            color: #DC2626;
        }
        
        .ez-calendar td.saturday {
            color: #2563EB;
        }
        
        .ez-calendar td.other-month {
            color: #D1D5DB;
            background: #FAFAFA;
        }
        
        .ez-day-number {
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .ez-day-info {
            font-size: 10px;
            color: #6B7280;
        }
        
        .ez-attendance-mark {
            display: inline-block;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            margin: 2px;
        }
        
        .ez-attendance-mark.present {
            background: #10B981;
        }
        
        .ez-attendance-mark.late {
            background: #F59E0B;
        }
        
        .ez-attendance-mark.absence {
            background: #EF4444;
        }
        
        /* リスト表示 */
        .ez-list-container {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .ez-list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .ez-list-title {
            font-size: 18px;
            font-weight: 600;
            color: #1F2937;
        }
        
        .ez-view-toggle {
            display: flex;
            gap: 5px;
        }
        
        .ez-view-btn {
            padding: 8px 12px;
            border: 1px solid #E5E7EB;
            background: white;
            color: #6B7280;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .ez-view-btn:first-child {
            border-radius: 8px 0 0 8px;
        }
        
        .ez-view-btn:last-child {
            border-radius: 0 8px 8px 0;
        }
        
        .ez-view-btn.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: transparent;
        }
        
        .ez-attendance-list {
            max-height: 600px;
            overflow-y: auto;
        }
        
        .ez-attendance-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #F3F4F6;
            transition: background 0.3s;
        }
        
        .ez-attendance-item:hover {
            background: #F9FAFB;
        }
        
        .ez-attendance-date {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .ez-date-display {
            font-size: 14px;
            font-weight: 500;
            color: #1F2937;
        }
        
        .ez-day-badge {
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .ez-day-badge.sunday {
            background: #FEE2E2;
            color: #DC2626;
        }
        
        .ez-day-badge.saturday {
            background: #DBEAFE;
            color: #2563EB;
        }
        
        .ez-day-badge.weekday {
            background: #F3F4F6;
            color: #6B7280;
        }
        
        .ez-attendance-times {
            display: flex;
            gap: 20px;
            font-size: 14px;
        }
        
        .ez-time-item {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #6B7280;
        }
        
        .ez-time-item i {
            font-size: 12px;
        }
        
        .ez-time-value {
            color: #1F2937;
            font-weight: 500;
        }
        
        /* ステータスバッジ */
        .ez-status-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .ez-status-badge.normal {
            background: #D1FAE5;
            color: #059669;
        }
        
        .ez-status-badge.late {
            background: #FED7AA;
            color: #C2410C;
        }
        
        .ez-status-badge.early {
            background: #FEF3C7;
            color: #A16207;
        }
        
        .ez-status-badge.absence {
            background: #FEE2E2;
            color: #DC2626;
        }
        
        /* エクスポートボタン */
        .ez-export-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: white;
            border: 2px solid #E5E7EB;
            border-radius: 10px;
            color: #6B7280;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .ez-export-btn:hover {
            border-color: #9333EA;
            color: #9333EA;
            background: #FAF5FF;
        }
        
        /* レスポンシブ */
        @media (max-width: 768px) {
            .ez-container {
                padding: 10px;
            }
            
            .ez-stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .ez-calendar {
                font-size: 12px;
            }
            
            .ez-calendar td {
                height: 60px;
                padding: 5px;
            }
            
            .ez-attendance-times {
                flex-direction: column;
                gap: 5px;
            }
            
            .ez-attendance-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
        
        @media (max-width: 480px) {
            .ez-stats-grid {
                grid-template-columns: 1fr;
            }
            
            .ez-month-selector {
                flex-direction: column;
                gap: 15px;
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
                <i class="fas fa-calendar-check"></i>
                勤怠確認
            </h1>
        </div>

        <!-- 月選択 -->
        <div class="ez-month-selector">
            <div class="ez-month-nav">
                <button class="ez-month-btn" onclick="changeMonth(-1)">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <div class="ez-month-display">
                    <?php echo $selected_year; ?>年<?php echo $selected_month; ?>月
                </div>
                <button class="ez-month-btn" onclick="changeMonth(1)">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
            <button class="ez-export-btn" onclick="exportCSV()">
                <i class="fas fa-download"></i>
                CSVダウンロード
            </button>
        </div>

        <!-- 統計 -->
        <div class="ez-stats-grid">
            <div class="ez-stat-card">
                <div class="ez-stat-label">
                    <i class="fas fa-calendar-day"></i>
                    出勤日数
                </div>
                <div class="ez-stat-value">
                    <?php echo $monthly_stats['work_days'] ?? 0; ?>
                    <span class="ez-stat-unit">日</span>
                </div>
            </div>
            
            <div class="ez-stat-card">
                <div class="ez-stat-label">
                    <i class="fas fa-clock"></i>
                    総勤務時間
                </div>
                <div class="ez-stat-value">
                    <?php echo number_format($monthly_stats['total_hours'] ?? 0, 1); ?>
                    <span class="ez-stat-unit">時間</span>
                </div>
            </div>
            
            <div class="ez-stat-card">
                <div class="ez-stat-label">
                    <i class="fas fa-hourglass-half"></i>
                    残業時間
                </div>
                <div class="ez-stat-value">
                    <?php echo number_format($monthly_stats['overtime_hours'] ?? 0, 1); ?>
                    <span class="ez-stat-unit">時間</span>
                </div>
            </div>
            
            <div class="ez-stat-card">
                <div class="ez-stat-label">
                    <i class="fas fa-exclamation-triangle"></i>
                    遅刻/早退
                </div>
                <div class="ez-stat-value">
                    <?php echo ($monthly_stats['late_count'] ?? 0) + ($monthly_stats['early_leave_count'] ?? 0); ?>
                    <span class="ez-stat-unit">回</span>
                </div>
            </div>
        </div>

        <!-- カレンダー表示 -->
        <div class="ez-calendar-container" id="calendarView">
            <table class="ez-calendar">
                <thead>
                    <tr>
                        <th class="sunday">日</th>
                        <th>月</th>
                        <th>火</th>
                        <th>水</th>
                        <th>木</th>
                        <th>金</th>
                        <th class="saturday">土</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $current_day = 1;
                    $today = current_time('Y-m-d');
                    
                    for ($week = 0; $week < 6; $week++) {
                        echo '<tr>';
                        
                        for ($day = 0; $day < 7; $day++) {
                            if ($week == 0 && $day < $first_day_of_week) {
                                echo '<td class="other-month"></td>';
                            } elseif ($current_day > $days_in_month) {
                                echo '<td class="other-month"></td>';
                            } else {
                                $date = sprintf('%04d-%02d-%02d', $selected_year, $selected_month, $current_day);
                                $record = null;
                                
                                // 該当日のデータを探す
                                foreach ($monthly_data as $data) {
                                    if ($data['date'] == $date) {
                                        $record = $data;
                                        break;
                                    }
                                }
                                
                                $classes = array();
                                if ($day == 0) $classes[] = 'sunday';
                                if ($day == 6) $classes[] = 'saturday';
                                if ($date == $today) $classes[] = 'today';
                                
                                echo '<td class="' . implode(' ', $classes) . '" data-date="' . $date . '">';
                                echo '<div class="ez-day-number">' . $current_day . '</div>';
                                
                                if ($record) {
                                    echo '<div class="ez-day-info">';
                                    
                                    if ($record['clock_in']) {
                                        echo '<div>' . date('H:i', strtotime($record['clock_in']));
                                        if ($record['clock_out']) {
                                            echo '-' . date('H:i', strtotime($record['clock_out']));
                                        }
                                        echo '</div>';
                                    }
                                    
                                    // 勤怠状態マーク
                                    if ($record['attendance_type'] == 'normal') {
                                        echo '<span class="ez-attendance-mark present"></span>';
                                    } elseif ($record['attendance_type'] == 'late') {
                                        echo '<span class="ez-attendance-mark late"></span>';
                                    } elseif ($record['attendance_type'] == 'absence') {
                                        echo '<span class="ez-attendance-mark absence"></span>';
                                    }
                                    
                                    echo '</div>';
                                }
                                
                                echo '</td>';
                                $current_day++;
                            }
                        }
                        
                        echo '</tr>';
                        
                        if ($current_day > $days_in_month) {
                            break;
                        }
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <!-- リスト表示 -->
        <div class="ez-list-container">
            <div class="ez-list-header">
                <h3 class="ez-list-title">詳細一覧</h3>
                <div class="ez-view-toggle">
                    <button class="ez-view-btn active" onclick="toggleView('calendar')">
                        <i class="fas fa-calendar"></i> カレンダー
                    </button>
                    <button class="ez-view-btn" onclick="toggleView('list')">
                        <i class="fas fa-list"></i> リスト
                    </button>
                </div>
            </div>
            
            <div class="ez-attendance-list">
                <?php
                foreach ($monthly_data as $record):
                    $day_of_week = date('w', strtotime($record['date']));
                    $day_names = array('日', '月', '火', '水', '木', '金', '土');
                    $day_classes = array('sunday', 'weekday', 'weekday', 'weekday', 'weekday', 'weekday', 'saturday');
                ?>
                <div class="ez-attendance-item">
                    <div class="ez-attendance-date">
                        <span class="ez-date-display">
                            <?php echo date('m/d', strtotime($record['date'])); ?>
                        </span>
                        <span class="ez-day-badge <?php echo $day_classes[$day_of_week]; ?>">
                            <?php echo $day_names[$day_of_week]; ?>
                        </span>
                        <?php if ($record['attendance_type'] && $record['attendance_type'] != 'normal'): ?>
                        <span class="ez-status-badge <?php echo $record['attendance_type']; ?>">
                            <?php
                            $status_labels = array(
                                'late' => '遅刻',
                                'early' => '早退',
                                'absence' => '欠勤'
                            );
                            echo $status_labels[$record['attendance_type']] ?? $record['attendance_type'];
                            ?>
                        </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="ez-attendance-times">
                        <div class="ez-time-item">
                            <i class="fas fa-sign-in-alt"></i>
                            <span class="ez-time-value">
                                <?php echo $record['clock_in'] ? date('H:i', strtotime($record['clock_in'])) : '--:--'; ?>
                            </span>
                        </div>
                        <div class="ez-time-item">
                            <i class="fas fa-sign-out-alt"></i>
                            <span class="ez-time-value">
                                <?php echo $record['clock_out'] ? date('H:i', strtotime($record['clock_out'])) : '--:--'; ?>
                            </span>
                        </div>
                        <div class="ez-time-item">
                            <i class="fas fa-clock"></i>
                            <span class="ez-time-value">
                                <?php
                                if ($record['clock_in'] && $record['clock_out']) {
                                    $hours = $db->calculate_work_hours(
                                        $record['clock_in'],
                                        $record['clock_out'],
                                        $record['break_time'] ?? 0
                                    );
                                    echo number_format($hours, 1) . 'h';
                                } else {
                                    echo '--';
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        // 月変更
        function changeMonth(direction) {
            const currentYear = <?php echo $selected_year; ?>;
            const currentMonth = <?php echo $selected_month; ?>;
            
            let newMonth = currentMonth + direction;
            let newYear = currentYear;
            
            if (newMonth > 12) {
                newMonth = 1;
                newYear++;
            } else if (newMonth < 1) {
                newMonth = 12;
                newYear--;
            }
            
            window.location.href = `<?php echo home_url('/attendance/my-attendance'); ?>?year=${newYear}&month=${newMonth}`;
        }

        // 表示切替
        function toggleView(view) {
            const buttons = document.querySelectorAll('.ez-view-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            
            if (view === 'calendar') {
                document.getElementById('calendarView').style.display = 'block';
                buttons[0].classList.add('active');
            } else {
                document.getElementById('calendarView').style.display = 'none';
                buttons[1].classList.add('active');
            }
        }

        // CSV出力
        function exportCSV() {
            const year = <?php echo $selected_year; ?>;
            const month = <?php echo $selected_month; ?>;
            
            window.location.href = `<?php echo admin_url('admin-ajax.php'); ?>?action=ezcraft_export_attendance_csv&employee_id=<?php echo $employee_id; ?>&year=${year}&month=${month}&nonce=<?php echo wp_create_nonce('ezcraft_export_csv'); ?>`;
        }

        // カレンダーセルクリック
        document.querySelectorAll('.ez-calendar td[data-date]').forEach(cell => {
            cell.addEventListener('click', function() {
                const date = this.dataset.date;
                // 詳細モーダルを開くなどの処理
                console.log('Date clicked:', date);
            });
        });
    </script>

    <?php wp_footer(); ?>
</body>
</html>