<?php
/**
 * EZ CRAFT勤怠管理システム - 管理画面ダッシュボード
 * 
 * @package EZ_Craft_Attendance
 * @subpackage Templates/Admin
 * @version 1.0.0
 */

// 直接アクセスを防ぐ
if (!defined('ABSPATH')) {
    exit;
}

// 必要なデータを取得
$db = new EZ_Craft_Database();
$total_employees = count($db->get_all_employees(array('status' => 'active')));
$present_today = $db->get_today_attendance_count();
$reports_today = $db->get_today_reports_count();
$pending_approvals = $db->get_unchecked_reports_count();

// 最近の活動を取得
$recent_activities = array(); // TODO: 実装

// 月間統計を取得
$current_month = date('Y-m');
$attendance_stats = $db->get_attendance_statistics(
    date('Y-m-01'),
    date('Y-m-t')
);

?>

<div class="wrap ezcraft-attendance-admin">
    <!-- ヘッダー -->
    <div class="ez-admin-header">
        <h1>
            <span class="dashicons dashicons-dashboard" style="font-size: 36px; margin-right: 10px;"></span>
            EZ CRAFT勤怠管理システム
        </h1>
        <p class="ez-admin-subtitle">
            <?php echo date('Y年n月j日'); ?> (<?php echo date('l'); ?>)
            <span class="real-time-clock" style="margin-left: 20px; font-weight: bold;">
                <?php echo current_time('H:i:s'); ?>
            </span>
        </p>
    </div>

    <!-- クイックアクション -->
    <div class="ez-quick-actions" style="margin-bottom: 30px;">
        <a href="<?php echo admin_url('admin.php?page=ezcraft-employees'); ?>" class="ez-btn ez-btn-primary">
            <span class="dashicons dashicons-plus-alt"></span>
            社員を追加
        </a>
        <a href="<?php echo admin_url('admin.php?page=ezcraft-timecard'); ?>" class="ez-btn ez-btn-secondary">
            <span class="dashicons dashicons-clock"></span>
            タイムカード確認
        </a>
        <a href="<?php echo admin_url('admin.php?page=ezcraft-reports'); ?>" class="ez-btn ez-btn-secondary">
            <span class="dashicons dashicons-edit-page"></span>
            業務報告確認
        </a>
        <button id="btn-export-csv" class="ez-btn ez-btn-secondary">
            <span class="dashicons dashicons-download"></span>
            CSV出力
        </button>
    </div>

    <!-- 統計カード -->
    <div class="ez-dashboard-grid">
        <!-- 総社員数 -->
        <div class="ez-stat-card">
            <div class="ez-card-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <span class="dashicons dashicons-groups"></span>
            </div>
            <div class="ez-stat-content">
                <div class="ez-stat-label">総社員数</div>
                <div class="ez-stat-value" id="total-employees"><?php echo $total_employees; ?></div>
                <div class="ez-stat-change positive">
                    <span class="dashicons dashicons-arrow-up-alt"></span> アクティブ
                </div>
            </div>
        </div>

        <!-- 本日の出勤者 -->
        <div class="ez-stat-card">
            <div class="ez-card-icon" style="background: linear-gradient(135deg, #00d2ff 0%, #3a47d5 100%);">
                <span class="dashicons dashicons-yes-alt"></span>
            </div>
            <div class="ez-stat-content">
                <div class="ez-stat-label">本日の出勤者</div>
                <div class="ez-stat-value" id="present-today"><?php echo $present_today; ?></div>
                <div class="ez-stat-change">
                    <?php 
                    $attendance_rate = $total_employees > 0 ? round(($present_today / $total_employees) * 100) : 0;
                    ?>
                    出勤率 <?php echo $attendance_rate; ?>%
                </div>
            </div>
        </div>

        <!-- 本日の業務報告 -->
        <div class="ez-stat-card">
            <div class="ez-card-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <span class="dashicons dashicons-edit"></span>
            </div>
            <div class="ez-stat-content">
                <div class="ez-stat-label">本日の業務報告</div>
                <div class="ez-stat-value" id="reports-today"><?php echo $reports_today; ?></div>
                <div class="ez-stat-change">
                    <?php 
                    $report_rate = $present_today > 0 ? round(($reports_today / $present_today) * 100) : 0;
                    ?>
                    提出率 <?php echo $report_rate; ?>%
                </div>
            </div>
        </div>

        <!-- 承認待ち -->
        <div class="ez-stat-card">
            <div class="ez-card-icon" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                <span class="dashicons dashicons-warning"></span>
            </div>
            <div class="ez-stat-content">
                <div class="ez-stat-label">確認待ち</div>
                <div class="ez-stat-value" id="pending-approvals"><?php echo $pending_approvals; ?></div>
                <div class="ez-stat-change <?php echo $pending_approvals > 0 ? 'negative' : 'positive'; ?>">
                    <?php if ($pending_approvals > 0): ?>
                        要確認
                    <?php else: ?>
                        すべて確認済み
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- メインコンテンツ -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-top: 30px;">
        
        <!-- 左側：タイムカードと業務報告 -->
        <div>
            <!-- 最近のタイムカード -->
            <div class="ez-card">
                <div class="ez-card-header">
                    <h2 class="ez-card-title">
                        <span class="dashicons dashicons-clock"></span>
                        最近のタイムカード
                    </h2>
                    <a href="<?php echo admin_url('admin.php?page=ezcraft-timecard'); ?>" class="ez-btn ez-btn-sm">
                        すべて見る
                    </a>
                </div>
                <div class="ez-card-body">
                    <table class="ez-table">
                        <thead>
                            <tr>
                                <th>社員名</th>
                                <th>出勤時刻</th>
                                <th>退勤時刻</th>
                                <th>状態</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // 本日のタイムカードを取得
                            global $wpdb;
                            $today = current_time('Y-m-d');
                            $sql = $wpdb->prepare(
                                "SELECT t.*, e.name as employee_name, e.employee_code 
                                FROM {$db->table_timecard} t
                                LEFT JOIN {$db->table_employees} e ON t.employee_id = e.id
                                WHERE t.date = %s
                                ORDER BY t.clock_in DESC
                                LIMIT 10",
                                $today
                            );
                            $timecards = $wpdb->get_results($sql, ARRAY_A);
                            
                            if ($timecards):
                                foreach ($timecards as $timecard):
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html($timecard['employee_name']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo esc_html($timecard['employee_code']); ?></small>
                                </td>
                                <td>
                                    <?php echo $timecard['clock_in'] ? date('H:i', strtotime($timecard['clock_in'])) : '-'; ?>
                                </td>
                                <td>
                                    <?php echo $timecard['clock_out'] ? date('H:i', strtotime($timecard['clock_out'])) : '-'; ?>
                                </td>
                                <td>
                                    <?php if (!$timecard['clock_in']): ?>
                                        <span class="ez-badge ez-badge-danger">未出勤</span>
                                    <?php elseif (!$timecard['clock_out']): ?>
                                        <span class="ez-badge ez-badge-primary">勤務中</span>
                                    <?php else: ?>
                                        <span class="ez-badge ez-badge-success">退勤済</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="ez-btn ez-btn-sm btn-edit-timecard" data-timecard-id="<?php echo $timecard['id']; ?>">
                                        <span class="dashicons dashicons-edit"></span>
                                    </button>
                                </td>
                            </tr>
                            <?php 
                                endforeach;
                            else:
                            ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 20px;">
                                    本日のタイムカードデータはありません
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 最近の業務報告 -->
            <div class="ez-card" style="margin-top: 30px;">
                <div class="ez-card-header">
                    <h2 class="ez-card-title">
                        <span class="dashicons dashicons-edit-page"></span>
                        最近の業務報告
                    </h2>
                    <a href="<?php echo admin_url('admin.php?page=ezcraft-reports'); ?>" class="ez-btn ez-btn-sm">
                        すべて見る
                    </a>
                </div>
                <div class="ez-card-body">
                    <table class="ez-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;">確認</th>
                                <th>社員名</th>
                                <th>報告日</th>
                                <th>概要</th>
                                <th>状態</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // 最近の業務報告を取得
                            $reports = $db->get_reports(array(
                                'limit' => 10,
                                'orderby' => 'report_date',
                                'order' => 'DESC'
                            ));
                            
                            if ($reports):
                                foreach ($reports as $report):
                            ?>
                            <tr data-report-id="<?php echo $report['id']; ?>" class="<?php echo $report['is_checked'] ? 'checked' : ''; ?>">
                                <td>
                                    <input type="checkbox" 
                                           class="report-check" 
                                           data-report-id="<?php echo $report['id']; ?>"
                                           <?php checked($report['is_checked'], 1); ?>>
                                </td>
                                <td>
                                    <strong><?php echo esc_html($report['employee_name']); ?></strong>
                                </td>
                                <td>
                                    <?php echo date('n/j', strtotime($report['report_date'])); ?>
                                </td>
                                <td>
                                    <small><?php echo mb_substr(esc_html($report['today_work']), 0, 50); ?>...</small>
                                </td>
                                <td>
                                    <?php if ($report['is_checked']): ?>
                                        <span class="ez-badge ez-badge-success">確認済み</span>
                                    <?php else: ?>
                                        <span class="ez-badge ez-badge-warning">未確認</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php 
                                endforeach;
                            else:
                            ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 20px;">
                                    業務報告データはありません
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 右側：サイドバー -->
        <div>
            <!-- 勤怠状況グラフ -->
            <div class="ez-card">
                <div class="ez-card-header">
                    <h2 class="ez-card-title">
                        <span class="dashicons dashicons-chart-pie"></span>
                        月間勤怠状況
                    </h2>
                </div>
                <div class="ez-card-body">
                    <canvas id="status-chart" width="300" height="300"></canvas>
                    <div style="margin-top: 20px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>通常出勤</span>
                            <strong><?php echo $attendance_stats['normal']; ?>件</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>遅刻</span>
                            <strong><?php echo $attendance_stats['late']; ?>件</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>早退</span>
                            <strong><?php echo $attendance_stats['early_leave']; ?>件</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>欠勤</span>
                            <strong><?php echo $attendance_stats['absence']; ?>件</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span>有給休暇</span>
                            <strong><?php echo $attendance_stats['paid_leave']; ?>件</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- お知らせ -->
            <div class="ez-card" style="margin-top: 30px;">
                <div class="ez-card-header">
                    <h2 class="ez-card-title">
                        <span class="dashicons dashicons-megaphone"></span>
                        お知らせ
                    </h2>
                </div>
                <div class="ez-card-body">
                    <?php if ($pending_approvals > 0): ?>
                    <div class="ez-alert ez-alert-warning">
                        <span class="dashicons dashicons-warning"></span>
                        <?php echo $pending_approvals; ?>件の業務報告が未確認です
                    </div>
                    <?php endif; ?>
                    
                    <?php 
                    $absent_today = $total_employees - $present_today;
                    if ($absent_today > 0): 
                    ?>
                    <div class="ez-alert ez-alert-info">
                        <span class="dashicons dashicons-info"></span>
                        本日<?php echo $absent_today; ?>名が未出勤です
                    </div>
                    <?php endif; ?>
                    
                    <div class="ez-alert ez-alert-success">
                        <span class="dashicons dashicons-yes"></span>
                        システムは正常に稼働しています
                    </div>
                </div>
            </div>

            <!-- クイックリンク -->
            <div class="ez-card" style="margin-top: 30px;">
                <div class="ez-card-header">
                    <h2 class="ez-card-title">
                        <span class="dashicons dashicons-admin-links"></span>
                        クイックリンク
                    </h2>
                </div>
                <div class="ez-card-body">
                    <ul style="list-style: none; padding: 0; margin: 0;">
                        <li style="margin-bottom: 10px;">
                            <a href="<?php echo admin_url('admin.php?page=ezcraft-employees'); ?>" 
                               style="display: flex; align-items: center; text-decoration: none; color: #4A90E2;">
                                <span class="dashicons dashicons-groups" style="margin-right: 10px;"></span>
                                社員管理
                            </a>
                        </li>
                        <li style="margin-bottom: 10px;">
                            <a href="<?php echo admin_url('admin.php?page=ezcraft-timecard'); ?>"
                               style="display: flex; align-items: center; text-decoration: none; color: #4A90E2;">
                                <span class="dashicons dashicons-clock" style="margin-right: 10px;"></span>
                                タイムカード管理
                            </a>
                        </li>
                        <li style="margin-bottom: 10px;">
                            <a href="<?php echo admin_url('admin.php?page=ezcraft-reports'); ?>"
                               style="display: flex; align-items: center; text-decoration: none; color: #4A90E2;">
                                <span class="dashicons dashicons-edit-page" style="margin-right: 10px;"></span>
                                業務報告管理
                            </a>
                        </li>
                        <li style="margin-bottom: 10px;">
                            <a href="<?php echo admin_url('admin.php?page=ezcraft-settings'); ?>"
                               style="display: flex; align-items: center; text-decoration: none; color: #4A90E2;">
                                <span class="dashicons dashicons-admin-generic" style="margin-right: 10px;"></span>
                                システム設定
                            </a>
                        </li>
                        <li>
                            <a href="#" id="btn-help"
                               style="display: flex; align-items: center; text-decoration: none; color: #4A90E2;">
                                <span class="dashicons dashicons-editor-help" style="margin-right: 10px;"></span>
                                ヘルプ・サポート
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- CSV出力モーダル -->
    <div id="csv-export-modal" class="ez-modal-overlay" style="display: none;">
        <div class="ez-modal">
            <div class="ez-modal-header">
                <h2 class="ez-modal-title">CSV出力</h2>
                <button class="ez-modal-close">&times;</button>
            </div>
            <div class="ez-modal-body">
                <div class="ez-form-group">
                    <label class="ez-form-label">出力タイプ</label>
                    <select id="export-type" class="ez-form-control">
                        <option value="timecard">タイムカード</option>
                        <option value="reports">業務報告</option>
                        <option value="employees">社員リスト</option>
                    </select>
                </div>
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
                    <button id="btn-export-execute" class="ez-btn ez-btn-primary">
                        <span class="dashicons dashicons-download"></span>
                        ダウンロード
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // CSV出力モーダル
    $('#btn-export-csv').on('click', function() {
        $('#csv-export-modal').fadeIn(300);
    });
    
    $('.ez-modal-close, .ez-modal-overlay').on('click', function(e) {
        if (e.target === this) {
            $('#csv-export-modal').fadeOut(300);
        }
    });
    
    // Chart.js で円グラフを描画
    if (typeof Chart !== 'undefined') {
        var ctx = document.getElementById('status-chart');
        if (ctx) {
            new Chart(ctx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['通常出勤', '遅刻', '早退', '欠勤', '有給休暇'],
                    datasets: [{
                        data: [
                            <?php echo $attendance_stats['normal']; ?>,
                            <?php echo $attendance_stats['late']; ?>,
                            <?php echo $attendance_stats['early_leave']; ?>,
                            <?php echo $attendance_stats['absence']; ?>,
                            <?php echo $attendance_stats['paid_leave']; ?>
                        ],
                        backgroundColor: [
                            '#10B981',
                            '#F59E0B',
                            '#8B5CF6',
                            '#EF4444',
                            '#3B82F6'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 10,
                                font: {
                                    size: 11
                                }
                            }
                        }
                    }
                }
            });
        }
    }
});
</script>