<?php
/**
 * EZ CRAFT勤怠管理システム - タイムカード管理画面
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

// 日付フィルター
$selected_date = isset($_GET['date']) ? sanitize_text_field($_GET['date']) : current_time('Y-m-d');
$selected_month = isset($_GET['month']) ? sanitize_text_field($_GET['month']) : current_time('Y-m');
$selected_employee = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;
$view_mode = isset($_GET['view']) ? sanitize_text_field($_GET['view']) : 'daily'; // daily or monthly

// 社員リスト取得
$all_employees = $db->get_all_employees(array('status' => 'active'));

// データ取得
if ($view_mode === 'monthly') {
    // 月間表示
    $year = date('Y', strtotime($selected_month));
    $month = date('n', strtotime($selected_month));
    $days_in_month = date('t', strtotime($selected_month));
    
    // 全社員の月間データを取得
    $monthly_data = array();
    foreach ($all_employees as $employee) {
        if ($selected_employee === 0 || $selected_employee == $employee['id']) {
            $monthly_data[$employee['id']] = array(
                'employee' => $employee,
                'records' => $db->get_monthly_timecard($employee['id'], $year, $month)
            );
        }
    }
} else {
    // 日次表示
    global $wpdb;
    $sql = "SELECT t.*, e.name as employee_name, e.employee_code 
            FROM {$db->table_timecard} t
            LEFT JOIN {$db->table_employees} e ON t.employee_id = e.id
            WHERE t.date = %s";
    
    $params = array($selected_date);
    
    if ($selected_employee > 0) {
        $sql .= " AND t.employee_id = %d";
        $params[] = $selected_employee;
    }
    
    $sql .= " ORDER BY t.clock_in DESC";
    
    $timecards = $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
}

// 統計データ取得
$today_stats = array(
    'total' => count($all_employees),
    'present' => $db->get_today_attendance_count(),
    'late' => 0,
    'absence' => 0
);

// 遅刻・欠勤の計算
foreach ($all_employees as $employee) {
    $record = $db->get_timecard_by_date($employee['id'], current_time('Y-m-d'));
    if ($record) {
        if ($record['attendance_type'] === 'late') {
            $today_stats['late']++;
        }
    } else {
        $today_stats['absence']++;
    }
}

?>

<div class="wrap ezcraft-attendance-admin">
    <!-- ヘッダー -->
    <div class="ez-admin-header">
        <h1>
            <span class="dashicons dashicons-clock" style="font-size: 36px; margin-right: 10px;"></span>
            タイムカード管理
        </h1>
        <p class="ez-admin-subtitle">
            社員の出退勤記録を管理・編集します
        </p>
    </div>

    <!-- フィルターバー -->
    <div class="ez-action-bar" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: white; padding: 15px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
        <div style="display: flex; gap: 10px; align-items: center;">
            <!-- 表示モード切替 -->
            <div class="ez-btn-group" style="display: flex; border-radius: 8px; overflow: hidden;">
                <a href="<?php echo add_query_arg(array('view' => 'daily', 'date' => current_time('Y-m-d'))); ?>" 
                   class="ez-btn <?php echo $view_mode === 'daily' ? 'ez-btn-primary' : 'ez-btn-secondary'; ?>" 
                   style="border-radius: 0;">
                    <span class="dashicons dashicons-calendar-alt"></span>
                    日次表示
                </a>
                <a href="<?php echo add_query_arg(array('view' => 'monthly', 'month' => current_time('Y-m'))); ?>" 
                   class="ez-btn <?php echo $view_mode === 'monthly' ? 'ez-btn-primary' : 'ez-btn-secondary'; ?>" 
                   style="border-radius: 0;">
                    <span class="dashicons dashicons-calendar"></span>
                    月次表示
                </a>
            </div>
            
            <?php if ($view_mode === 'daily'): ?>
                <!-- 日付選択 -->
                <input type="date" 
                       id="filter-date" 
                       class="ez-form-control" 
                       value="<?php echo esc_attr($selected_date); ?>"
                       style="width: auto;">
            <?php else: ?>
                <!-- 月選択 -->
                <input type="month" 
                       id="filter-month" 
                       class="ez-form-control" 
                       value="<?php echo esc_attr($selected_month); ?>"
                       style="width: auto;">
            <?php endif; ?>
            
            <!-- 社員フィルター -->
            <select id="filter-employee" class="ez-form-control" style="width: 200px;">
                <option value="0">すべての社員</option>
                <?php foreach ($all_employees as $employee): ?>
                    <option value="<?php echo $employee['id']; ?>" <?php selected($selected_employee, $employee['id']); ?>>
                        <?php echo esc_html($employee['name']); ?> (<?php echo esc_html($employee['employee_code']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            
            <button id="btn-apply-filter" class="ez-btn ez-btn-primary">
                <span class="dashicons dashicons-filter"></span>
                適用
            </button>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <button id="btn-add-record" class="ez-btn ez-btn-secondary">
                <span class="dashicons dashicons-plus-alt"></span>
                記録追加
            </button>
            <button id="btn-export-timecard" class="ez-btn ez-btn-secondary">
                <span class="dashicons dashicons-download"></span>
                CSV出力
            </button>
        </div>
    </div>

    <!-- 統計カード -->
    <div class="ez-dashboard-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 30px;">
        <div class="ez-stat-card">
            <div class="ez-stat-label">総社員数</div>
            <div class="ez-stat-value"><?php echo $today_stats['total']; ?></div>
        </div>
        <div class="ez-stat-card">
            <div class="ez-stat-label">本日の出勤</div>
            <div class="ez-stat-value" style="color: #10B981;">
                <?php echo $today_stats['present']; ?>
            </div>
        </div>
        <div class="ez-stat-card">
            <div class="ez-stat-label">遅刻</div>
            <div class="ez-stat-value" style="color: #F59E0B;">
                <?php echo $today_stats['late']; ?>
            </div>
        </div>
        <div class="ez-stat-card">
            <div class="ez-stat-label">欠勤</div>
            <div class="ez-stat-value" style="color: #EF4444;">
                <?php echo $today_stats['absence']; ?>
            </div>
        </div>
    </div>

    <?php if ($view_mode === 'daily'): ?>
        <!-- 日次表示 -->
        <div class="ez-table-container">
            <h2 style="margin-bottom: 20px;">
                <?php echo date('Y年n月j日', strtotime($selected_date)); ?>
                (<?php 
                $days = array('日', '月', '火', '水', '木', '金', '土');
                echo $days[date('w', strtotime($selected_date))]; 
                ?>曜日)
            </h2>
            
            <table class="ez-table">
                <thead>
                    <tr>
                        <th>社員コード</th>
                        <th>氏名</th>
                        <th>出勤時刻</th>
                        <th>退勤時刻</th>
                        <th>休憩時間</th>
                        <th>勤務時間</th>
                        <th>勤怠区分</th>
                        <th>備考</th>
                        <th style="width: 100px;">操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($timecards): ?>
                        <?php foreach ($timecards as $timecard): ?>
                        <?php 
                        // 勤務時間計算
                        $work_hours = 0;
                        if ($timecard['clock_in'] && $timecard['clock_out']) {
                            $work_hours = $db->calculate_work_hours(
                                $timecard['clock_in'],
                                $timecard['clock_out'],
                                $timecard['break_time'] ?? 0
                            );
                        }
                        ?>
                        <tr data-timecard-id="<?php echo $timecard['id']; ?>">
                            <td><?php echo esc_html($timecard['employee_code']); ?></td>
                            <td>
                                <strong><?php echo esc_html($timecard['employee_name']); ?></strong>
                            </td>
                            <td>
                                <?php if ($timecard['clock_in']): ?>
                                    <span class="time-display">
                                        <?php echo date('H:i', strtotime($timecard['clock_in'])); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($timecard['clock_out']): ?>
                                    <span class="time-display">
                                        <?php echo date('H:i', strtotime($timecard['clock_out'])); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo $timecard['break_time'] ?? 0; ?>分
                            </td>
                            <td>
                                <?php if ($work_hours > 0): ?>
                                    <strong><?php echo number_format($work_hours, 1); ?>時間</strong>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                $type_labels = array(
                                    'normal' => array('label' => '通常', 'class' => 'success'),
                                    'late' => array('label' => '遅刻', 'class' => 'warning'),
                                    'early_leave' => array('label' => '早退', 'class' => 'warning'),
                                    'absence' => array('label' => '欠勤', 'class' => 'danger'),
                                    'paid_leave' => array('label' => '有給', 'class' => 'info')
                                );
                                $type_info = $type_labels[$timecard['attendance_type']] ?? array('label' => $timecard['attendance_type'], 'class' => 'secondary');
                                ?>
                                <span class="ez-badge ez-badge-<?php echo $type_info['class']; ?>">
                                    <?php echo $type_info['label']; ?>
                                </span>
                            </td>
                            <td>
                                <?php echo esc_html($timecard['notes'] ?? ''); ?>
                            </td>
                            <td>
                                <button class="ez-btn ez-btn-sm btn-edit-timecard" 
                                        data-timecard-id="<?php echo $timecard['id']; ?>"
                                        title="編集">
                                    <span class="dashicons dashicons-edit"></span>
                                </button>
                                <button class="ez-btn ez-btn-sm ez-btn-danger btn-delete-timecard" 
                                        data-timecard-id="<?php echo $timecard['id']; ?>"
                                        title="削除">
                                    <span class="dashicons dashicons-trash"></span>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px;">
                                <span class="dashicons dashicons-clock" style="font-size: 48px; display: block; margin-bottom: 10px; color: #ccc;"></span>
                                該当するタイムカードデータがありません
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
    <?php else: ?>
        <!-- 月次表示 -->
        <div class="ez-table-container">
            <h2 style="margin-bottom: 20px;">
                <?php echo date('Y年n月', strtotime($selected_month)); ?>の勤怠記録
            </h2>
            
            <?php foreach ($monthly_data as $employee_id => $data): ?>
            <div style="margin-bottom: 40px; background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <h3 style="display: flex; align-items: center; margin-bottom: 20px;">
                    <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; margin-right: 15px;">
                        <?php echo mb_substr($data['employee']['name'], 0, 1); ?>
                    </div>
                    <?php echo esc_html($data['employee']['name']); ?>
                    <span style="margin-left: 10px; font-size: 14px; color: #6B7280;">
                        (<?php echo esc_html($data['employee']['employee_code']); ?>)
                    </span>
                </h3>
                
                <table class="ez-table" style="font-size: 14px;">
                    <thead>
                        <tr>
                            <th style="width: 80px;">日付</th>
                            <th style="width: 60px;">曜日</th>
                            <th>出勤</th>
                            <th>退勤</th>
                            <th>休憩</th>
                            <th>勤務時間</th>
                            <th>区分</th>
                            <th>備考</th>
                            <th style="width: 60px;">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // 月の全日付を生成
                        $total_work_hours = 0;
                        $work_days = 0;
                        
                        for ($day = 1; $day <= $days_in_month; $day++):
                            $date = sprintf('%s-%02d', $selected_month, $day);
                            $day_of_week = date('w', strtotime($date));
                            $days = array('日', '月', '火', '水', '木', '金', '土');
                            
                            // この日のレコードを探す
                            $record = null;
                            foreach ($data['records'] as $r) {
                                if ($r['date'] === $date) {
                                    $record = $r;
                                    break;
                                }
                            }
                            
                            // 週末の背景色
                            $row_class = '';
                            if ($day_of_week == 0) $row_class = 'sunday';
                            if ($day_of_week == 6) $row_class = 'saturday';
                        ?>
                        <tr class="<?php echo $row_class; ?>" <?php if ($record): ?>data-timecard-id="<?php echo $record['id']; ?>"<?php endif; ?>>
                            <td><?php echo date('n/j', strtotime($date)); ?></td>
                            <td>
                                <span class="<?php echo $day_of_week == 0 ? 'text-danger' : ($day_of_week == 6 ? 'text-primary' : ''); ?>">
                                    <?php echo $days[$day_of_week]; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($record && $record['clock_in']): ?>
                                    <?php echo date('H:i', strtotime($record['clock_in'])); ?>
                                <?php elseif ($day_of_week != 0 && $day_of_week != 6): ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($record && $record['clock_out']): ?>
                                    <?php echo date('H:i', strtotime($record['clock_out'])); ?>
                                <?php elseif ($record && $record['clock_in']): ?>
                                    <span class="text-warning">未退勤</span>
                                <?php elseif ($day_of_week != 0 && $day_of_week != 6): ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($record): ?>
                                    <?php echo $record['break_time'] ?? 0; ?>分
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                if ($record && $record['clock_in'] && $record['clock_out']):
                                    $hours = $db->calculate_work_hours(
                                        $record['clock_in'],
                                        $record['clock_out'],
                                        $record['break_time'] ?? 0
                                    );
                                    $total_work_hours += $hours;
                                    $work_days++;
                                    echo number_format($hours, 1) . 'h';
                                endif;
                                ?>
                            </td>
                            <td>
                                <?php if ($record): ?>
                                    <?php 
                                    $type_labels = array(
                                        'normal' => array('label' => '通常', 'class' => 'success'),
                                        'late' => array('label' => '遅刻', 'class' => 'warning'),
                                        'early_leave' => array('label' => '早退', 'class' => 'warning'),
                                        'absence' => array('label' => '欠勤', 'class' => 'danger'),
                                        'paid_leave' => array('label' => '有給', 'class' => 'info')
                                    );
                                    $type_info = $type_labels[$record['attendance_type']] ?? array('label' => $record['attendance_type'], 'class' => 'secondary');
                                    ?>
                                    <span class="ez-badge ez-badge-<?php echo $type_info['class']; ?>" style="font-size: 11px;">
                                        <?php echo $type_info['label']; ?>
                                    </span>
                                <?php elseif ($day_of_week != 0 && $day_of_week != 6 && strtotime($date) <= time()): ?>
                                    <span class="ez-badge ez-badge-danger" style="font-size: 11px;">欠勤</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 12px;">
                                <?php echo $record ? esc_html($record['notes'] ?? '') : ''; ?>
                            </td>
                            <td>
                                <?php if ($record): ?>
                                    <button class="ez-btn ez-btn-sm btn-edit-timecard" 
                                            data-timecard-id="<?php echo $record['id']; ?>"
                                            title="編集"
                                            style="padding: 2px 6px; font-size: 11px;">
                                        <span class="dashicons dashicons-edit" style="font-size: 14px;"></span>
                                    </button>
                                <?php else: ?>
                                    <button class="ez-btn ez-btn-sm btn-add-timecard" 
                                            data-employee-id="<?php echo $employee_id; ?>"
                                            data-date="<?php echo $date; ?>"
                                            title="追加"
                                            style="padding: 2px 6px; font-size: 11px;">
                                        <span class="dashicons dashicons-plus-alt" style="font-size: 14px;"></span>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endfor; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #F9FAFB; font-weight: bold;">
                            <td colspan="5">合計</td>
                            <td><?php echo number_format($total_work_hours, 1); ?>時間</td>
                            <td colspan="3">出勤日数: <?php echo $work_days; ?>日</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- タイムカード編集モーダル（admin-script.jsで処理） -->

<!-- CSV出力モーダル -->
<div id="csv-export-modal" class="ez-modal-overlay" style="display: none;">
    <div class="ez-modal">
        <div class="ez-modal-header">
            <h2 class="ez-modal-title">タイムカードCSV出力</h2>
            <button class="ez-modal-close">&times;</button>
        </div>
        <div class="ez-modal-body">
            <div class="ez-form-group">
                <label class="ez-form-label">期間（開始日）</label>
                <input type="date" id="export-start-date" class="ez-form-control" 
                       value="<?php echo date('Y-m-01'); ?>">
            </div>
            <div class="ez-form-group">
                <label class="ez-form-label">期間（終了日）</label>
                <input type="date" id="export-end-date" class="ez-form-control" 
                       value="<?php echo date('Y-m-t'); ?>">
            </div>
            <div class="ez-form-group">
                <label class="ez-form-label">出力対象</label>
                <select id="export-employee" class="ez-form-control">
                    <option value="0">すべての社員</option>
                    <?php foreach ($all_employees as $employee): ?>
                        <option value="<?php echo $employee['id']; ?>">
                            <?php echo esc_html($employee['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ez-form-group">
                <button id="btn-export-execute" class="ez-btn ez-btn-primary">
                    <span class="dashicons dashicons-download"></span>
                    ダウンロード
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* 週末の行のスタイル */
.ez-table tbody tr.saturday {
    background-color: rgba(59, 130, 246, 0.05);
}
.ez-table tbody tr.sunday {
    background-color: rgba(239, 68, 68, 0.05);
}
.text-danger {
    color: #EF4444;
}
.text-primary {
    color: #3B82F6;
}
.text-warning {
    color: #F59E0B;
}
.text-muted {
    color: #9CA3AF;
}
</style>

<script>
jQuery(document).ready(function($) {
    // フィルター適用
    $('#btn-apply-filter').on('click', function() {
        var params = {
            page: 'ezcraft-timecard',
            view: '<?php echo $view_mode; ?>'
        };
        
        if ('<?php echo $view_mode; ?>' === 'daily') {
            params.date = $('#filter-date').val();
        } else {
            params.month = $('#filter-month').val();
        }
        
        params.employee_id = $('#filter-employee').val();
        
        window.location.href = '<?php echo admin_url('admin.php'); ?>?' + $.param(params);
    });
    
    // 日付変更時に自動適用
    $('#filter-date, #filter-month').on('change', function() {
        $('#btn-apply-filter').click();
    });
    
    // CSV出力
    $('#btn-export-timecard').on('click', function() {
        $('#csv-export-modal').fadeIn(300);
    });
    
    $('#btn-export-execute').on('click', function() {
        var startDate = $('#export-start-date').val();
        var endDate = $('#export-end-date').val();
        var employeeId = $('#export-employee').val();
        
        // ダウンロード処理
        window.location.href = '<?php echo admin_url('admin-ajax.php'); ?>?' + $.param({
            action: 'ezcraft_export_timecard_csv',
            start_date: startDate,
            end_date: endDate,
            employee_id: employeeId,
            nonce: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>'
        });
        
        $('#csv-export-modal').fadeOut(300);
    });
    
    // モーダルを閉じる
    $('.ez-modal-close, .ez-modal-overlay').on('click', function(e) {
        if (e.target === this) {
            $('.ez-modal-overlay').fadeOut(300);
        }
    });
    
    // 記録追加
    $('#btn-add-record, .btn-add-timecard').on('click', function() {
        var employeeId = $(this).data('employee-id') || 0;
        var date = $(this).data('date') || '<?php echo $selected_date; ?>';
        
        // モーダルを開く（admin-script.jsで処理）
        // openAddTimecardModal(employeeId, date);
    });
});
</script>