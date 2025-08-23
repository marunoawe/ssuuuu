<?php
/**
 * EZ CRAFT勤怠管理システム - 業務報告管理画面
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
$report_obj = new EZ_Craft_Report();

// フィルター取得
$filter_date = isset($_GET['date']) ? sanitize_text_field($_GET['date']) : '';
$filter_month = isset($_GET['month']) ? sanitize_text_field($_GET['month']) : current_time('Y-m');
$filter_employee = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;
$filter_status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$per_page = 20;

// 日付範囲の設定
if ($filter_date) {
    $start_date = $filter_date;
    $end_date = $filter_date;
} else {
    $start_date = $filter_month . '-01';
    $end_date = date('Y-m-t', strtotime($start_date));
}

// 社員リスト取得
$all_employees = $db->get_all_employees(array('status' => 'active'));

// 業務報告取得
$args = array(
    'start_date' => $start_date,
    'end_date' => $end_date,
    'employee_id' => $filter_employee,
    'is_checked' => $filter_status === 'checked' ? 1 : ($filter_status === 'unchecked' ? 0 : null),
    'limit' => $per_page,
    'offset' => ($current_page - 1) * $per_page,
    'orderby' => 'report_date',
    'order' => 'DESC'
);

$reports = $db->get_reports($args);

// 統計データ
$total_reports = count($db->get_reports(array(
    'start_date' => $start_date,
    'end_date' => $end_date,
    'employee_id' => $filter_employee
)));

$checked_reports = count($db->get_reports(array(
    'start_date' => $start_date,
    'end_date' => $end_date,
    'employee_id' => $filter_employee,
    'is_checked' => 1
)));

$unchecked_reports = $total_reports - $checked_reports;
$total_pages = ceil($total_reports / $per_page);

// 提出率計算
$submission_rate = $report_obj->calculate_submission_rate($start_date, $end_date);

?>

<div class="wrap ezcraft-attendance-admin">
    <!-- ヘッダー -->
    <div class="ez-admin-header">
        <h1>
            <span class="dashicons dashicons-edit-page" style="font-size: 36px; margin-right: 10px;"></span>
            業務報告管理
        </h1>
        <p class="ez-admin-subtitle">
            社員の業務報告を確認・管理します
        </p>
    </div>

    <!-- フィルターバー -->
    <div class="ez-action-bar" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: white; padding: 15px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
        <div style="display: flex; gap: 10px; align-items: center;">
            <!-- 期間選択 -->
            <input type="month" 
                   id="filter-month" 
                   class="ez-form-control" 
                   value="<?php echo esc_attr($filter_month); ?>"
                   style="width: auto;">
            
            <input type="date" 
                   id="filter-specific-date" 
                   class="ez-form-control" 
                   placeholder="特定日"
                   value="<?php echo esc_attr($filter_date); ?>"
                   style="width: auto;">
            
            <!-- 社員フィルター -->
            <select id="filter-employee" class="ez-form-control" style="width: 200px;">
                <option value="0">すべての社員</option>
                <?php foreach ($all_employees as $employee): ?>
                    <option value="<?php echo $employee['id']; ?>" <?php selected($filter_employee, $employee['id']); ?>>
                        <?php echo esc_html($employee['name']); ?> (<?php echo esc_html($employee['employee_code']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            
            <!-- ステータスフィルター -->
            <select id="filter-status" class="ez-form-control" style="width: auto;">
                <option value="">すべて</option>
                <option value="checked" <?php selected($filter_status, 'checked'); ?>>確認済み</option>
                <option value="unchecked" <?php selected($filter_status, 'unchecked'); ?>>未確認</option>
            </select>
            
            <button id="btn-apply-filter" class="ez-btn ez-btn-primary">
                <span class="dashicons dashicons-filter"></span>
                適用
            </button>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <button id="btn-bulk-check" class="ez-btn ez-btn-success">
                <span class="dashicons dashicons-yes"></span>
                一括確認
            </button>
            <button id="btn-export-reports" class="ez-btn ez-btn-secondary">
                <span class="dashicons dashicons-download"></span>
                CSV出力
            </button>
        </div>
    </div>

    <!-- 統計カード -->
    <div class="ez-dashboard-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 30px;">
        <div class="ez-stat-card">
            <div class="ez-stat-label">総報告数</div>
            <div class="ez-stat-value"><?php echo $total_reports; ?></div>
            <div class="ez-stat-change">
                期間: <?php echo date('n/j', strtotime($start_date)); ?> - <?php echo date('n/j', strtotime($end_date)); ?>
            </div>
        </div>
        <div class="ez-stat-card">
            <div class="ez-stat-label">確認済み</div>
            <div class="ez-stat-value" style="color: #10B981;">
                <?php echo $checked_reports; ?>
            </div>
            <div class="ez-stat-change positive">
                <?php echo $total_reports > 0 ? round(($checked_reports / $total_reports) * 100) : 0; ?>%
            </div>
        </div>
        <div class="ez-stat-card">
            <div class="ez-stat-label">未確認</div>
            <div class="ez-stat-value" style="color: #F59E0B;">
                <?php echo $unchecked_reports; ?>
            </div>
            <div class="ez-stat-change <?php echo $unchecked_reports > 0 ? 'negative' : 'positive'; ?>">
                <?php echo $unchecked_reports > 0 ? '要確認' : '全て確認済み'; ?>
            </div>
        </div>
        <div class="ez-stat-card">
            <div class="ez-stat-label">提出率</div>
            <div class="ez-stat-value" style="color: #3B82F6;">
                <?php echo $submission_rate; ?>%
            </div>
            <div class="ez-stat-change">
                全社員平均
            </div>
        </div>
    </div>

    <!-- 業務報告一覧 -->
    <div class="ez-table-container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2>業務報告一覧</h2>
            <div>
                <label class="ez-checkbox" style="display: inline-flex; align-items: center;">
                    <input type="checkbox" id="select-all">
                    <span style="margin-left: 5px;">すべて選択</span>
                </label>
            </div>
        </div>
        
        <table class="ez-table" id="reports-table">
            <thead>
                <tr>
                    <th style="width: 40px;">
                        <input type="checkbox" id="select-all-header">
                    </th>
                    <th style="width: 60px;">確認</th>
                    <th>報告日</th>
                    <th>社員名</th>
                    <th>今日の業務内容</th>
                    <th>明日の予定</th>
                    <th>連絡事項</th>
                    <th>提出時刻</th>
                    <th style="width: 100px;">操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($reports): ?>
                    <?php foreach ($reports as $report): ?>
                    <tr data-report-id="<?php echo $report['id']; ?>" class="<?php echo $report['is_checked'] ? 'report-checked' : ''; ?>">
                        <td>
                            <input type="checkbox" class="report-checkbox" value="<?php echo $report['id']; ?>">
                        </td>
                        <td style="text-align: center;">
                            <input type="checkbox" 
                                   class="report-check" 
                                   data-report-id="<?php echo $report['id']; ?>"
                                   <?php checked($report['is_checked'], 1); ?>
                                   title="確認状態を変更">
                        </td>
                        <td>
                            <strong><?php echo date('n/j', strtotime($report['report_date'])); ?></strong>
                            <?php 
                            $days = array('日', '月', '火', '水', '木', '金', '土');
                            echo '(' . $days[date('w', strtotime($report['report_date']))] . ')';
                            ?>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center;">
                                <div style="width: 32px; height: 32px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 14px; font-weight: bold; margin-right: 10px;">
                                    <?php echo mb_substr($report['employee_name'], 0, 1); ?>
                                </div>
                                <div>
                                    <strong><?php echo esc_html($report['employee_name']); ?></strong>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="report-content" style="max-width: 300px;">
                                <?php 
                                $today_work = esc_html($report['today_work']);
                                if (mb_strlen($today_work) > 100) {
                                    echo '<span class="content-preview">' . mb_substr($today_work, 0, 100) . '...</span>';
                                    echo '<span class="content-full" style="display: none;">' . nl2br($today_work) . '</span>';
                                    echo '<a href="#" class="toggle-content" style="color: #4A90E2; font-size: 12px;">続きを読む</a>';
                                } else {
                                    echo nl2br($today_work);
                                }
                                ?>
                            </div>
                        </td>
                        <td>
                            <div class="report-content" style="max-width: 300px;">
                                <?php 
                                $tomorrow_plan = esc_html($report['tomorrow_plan']);
                                if (mb_strlen($tomorrow_plan) > 100) {
                                    echo '<span class="content-preview">' . mb_substr($tomorrow_plan, 0, 100) . '...</span>';
                                    echo '<span class="content-full" style="display: none;">' . nl2br($tomorrow_plan) . '</span>';
                                    echo '<a href="#" class="toggle-content" style="color: #4A90E2; font-size: 12px;">続きを読む</a>';
                                } else {
                                    echo nl2br($tomorrow_plan);
                                }
                                ?>
                            </div>
                        </td>
                        <td>
                            <?php if ($report['notes']): ?>
                                <div class="report-content" style="max-width: 200px;">
                                    <?php echo nl2br(esc_html(mb_substr($report['notes'], 0, 50))); ?>
                                    <?php if (mb_strlen($report['notes']) > 50): ?>...<?php endif; ?>
                                </div>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo date('H:i', strtotime($report['created_at'])); ?>
                            <?php if ($report['is_checked']): ?>
                                <br>
                                <small style="color: #10B981;">
                                    <span class="dashicons dashicons-yes" style="font-size: 12px;"></span>
                                    <?php echo date('n/j H:i', strtotime($report['checked_at'])); ?>
                                </small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 5px;">
                                <button class="ez-btn ez-btn-sm btn-view-report" 
                                        data-report-id="<?php echo $report['id']; ?>"
                                        title="詳細">
                                    <span class="dashicons dashicons-visibility"></span>
                                </button>
                                <button class="ez-btn ez-btn-sm btn-edit-report" 
                                        data-report-id="<?php echo $report['id']; ?>"
                                        title="編集">
                                    <span class="dashicons dashicons-edit"></span>
                                </button>
                                <button class="ez-btn ez-btn-sm ez-btn-danger btn-delete-report" 
                                        data-report-id="<?php echo $report['id']; ?>"
                                        title="削除">
                                    <span class="dashicons dashicons-trash"></span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 40px;">
                            <span class="dashicons dashicons-edit-page" style="font-size: 48px; display: block; margin-bottom: 10px; color: #ccc;"></span>
                            該当する業務報告がありません
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- ページネーション -->
    <?php if ($total_pages > 1): ?>
    <div style="display: flex; justify-content: center; align-items: center; margin-top: 30px; gap: 5px;">
        <?php if ($current_page > 1): ?>
            <a href="<?php echo add_query_arg(array('paged' => $current_page - 1)); ?>" class="ez-btn ez-btn-sm">
                <span class="dashicons dashicons-arrow-left-alt2"></span>
            </a>
        <?php endif; ?>
        
        <?php 
        $start_page = max(1, $current_page - 2);
        $end_page = min($total_pages, $current_page + 2);
        
        if ($start_page > 1): ?>
            <a href="<?php echo add_query_arg(array('paged' => 1)); ?>" class="ez-btn ez-btn-sm">1</a>
            <?php if ($start_page > 2): ?>
                <span>...</span>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
            <?php if ($i == $current_page): ?>
                <span class="ez-btn ez-btn-sm ez-btn-primary"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="<?php echo add_query_arg(array('paged' => $i)); ?>" class="ez-btn ez-btn-sm">
                    <?php echo $i; ?>
                </a>
            <?php endif; ?>
        <?php endfor; ?>
        
        <?php if ($end_page < $total_pages): ?>
            <?php if ($end_page < $total_pages - 1): ?>
                <span>...</span>
            <?php endif; ?>
            <a href="<?php echo add_query_arg(array('paged' => $total_pages)); ?>" class="ez-btn ez-btn-sm">
                <?php echo $total_pages; ?>
            </a>
        <?php endif; ?>
        
        <?php if ($current_page < $total_pages): ?>
            <a href="<?php echo add_query_arg(array('paged' => $current_page + 1)); ?>" class="ez-btn ez-btn-sm">
                <span class="dashicons dashicons-arrow-right-alt2"></span>
            </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<!-- 業務報告詳細モーダル -->
<div id="report-detail-modal" class="ez-modal-overlay" style="display: none;">
    <div class="ez-modal" style="max-width: 800px;">
        <div class="ez-modal-header">
            <h2 class="ez-modal-title">業務報告詳細</h2>
            <button class="ez-modal-close">&times;</button>
        </div>
        <div class="ez-modal-body" id="report-detail-content">
            <!-- JavaScriptで動的に内容を挿入 -->
        </div>
    </div>
</div>

<!-- CSV出力モーダル -->
<div id="csv-export-modal" class="ez-modal-overlay" style="display: none;">
    <div class="ez-modal">
        <div class="ez-modal-header">
            <h2 class="ez-modal-title">業務報告CSV出力</h2>
            <button class="ez-modal-close">&times;</button>
        </div>
        <div class="ez-modal-body">
            <div class="ez-form-group">
                <label class="ez-form-label">期間（開始日）</label>
                <input type="date" id="export-start-date" class="ez-form-control" 
                       value="<?php echo $start_date; ?>">
            </div>
            <div class="ez-form-group">
                <label class="ez-form-label">期間（終了日）</label>
                <input type="date" id="export-end-date" class="ez-form-control" 
                       value="<?php echo $end_date; ?>">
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
                <label class="ez-form-label">確認状態</label>
                <select id="export-status" class="ez-form-control">
                    <option value="">すべて</option>
                    <option value="checked">確認済みのみ</option>
                    <option value="unchecked">未確認のみ</option>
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
.report-checked {
    background-color: rgba(16, 185, 129, 0.05);
}
.report-content {
    font-size: 13px;
    line-height: 1.4;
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
            page: 'ezcraft-reports',
            month: $('#filter-month').val(),
            date: $('#filter-specific-date').val(),
            employee_id: $('#filter-employee').val(),
            status: $('#filter-status').val()
        };
        
        window.location.href = '<?php echo admin_url('admin.php'); ?>?' + $.param(params);
    });
    
    // 確認状態の変更
    $('.report-check').on('change', function() {
        var reportId = $(this).data('report-id');
        var isChecked = $(this).is(':checked');
        var $row = $(this).closest('tr');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ezcraft_update_report_status',
                report_id: reportId,
                is_checked: isChecked ? 1 : 0,
                nonce: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    if (isChecked) {
                        $row.addClass('report-checked');
                        // 確認時刻を表示
                        var now = new Date();
                        var timeStr = (now.getMonth() + 1) + '/' + now.getDate() + ' ' + 
                                     now.getHours() + ':' + ('0' + now.getMinutes()).slice(-2);
                        $row.find('td:eq(7)').append(
                            '<br><small style="color: #10B981;">' +
                            '<span class="dashicons dashicons-yes" style="font-size: 12px;"></span> ' +
                            timeStr + '</small>'
                        );
                    } else {
                        $row.removeClass('report-checked');
                        $row.find('td:eq(7) small').remove();
                    }
                } else {
                    alert('更新に失敗しました');
                    // チェックボックスを元に戻す
                    $(this).prop('checked', !isChecked);
                }
            }.bind(this)
        });
    });
    
    // 続きを読む
    $(document).on('click', '.toggle-content', function(e) {
        e.preventDefault();
        var $container = $(this).closest('.report-content');
        var $preview = $container.find('.content-preview');
        var $full = $container.find('.content-full');
        
        if ($preview.is(':visible')) {
            $preview.hide();
            $full.show();
            $(this).text('閉じる');
        } else {
            $preview.show();
            $full.hide();
            $(this).text('続きを読む');
        }
    });
    
    // 報告詳細表示
    $('.btn-view-report').on('click', function() {
        var reportId = $(this).data('report-id');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ezcraft_get_report_detail',
                report_id: reportId,
                nonce: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    var report = response.data;
                    var html = `
                        <div style="padding: 20px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                                <div>
                                    <h3 style="margin: 0;">${report.employee_name}</h3>
                                    <p style="color: #6B7280; margin: 5px 0;">報告日: ${report.report_date}</p>
                                </div>
                                <div>
                                    ${report.is_checked ? 
                                        '<span class="ez-badge ez-badge-success">確認済み</span>' : 
                                        '<span class="ez-badge ez-badge-warning">未確認</span>'}
                                </div>
                            </div>
                            
                            <div style="margin-bottom: 30px;">
                                <h4 style="color: #374151; margin-bottom: 10px;">
                                    <span class="dashicons dashicons-edit"></span> 今日の業務内容
                                </h4>
                                <div style="background: #F9FAFB; padding: 15px; border-radius: 8px; white-space: pre-wrap;">
                                    ${report.today_work}
                                </div>
                            </div>
                            
                            <div style="margin-bottom: 30px;">
                                <h4 style="color: #374151; margin-bottom: 10px;">
                                    <span class="dashicons dashicons-calendar-alt"></span> 明日の予定
                                </h4>
                                <div style="background: #F9FAFB; padding: 15px; border-radius: 8px; white-space: pre-wrap;">
                                    ${report.tomorrow_plan}
                                </div>
                            </div>
                            
                            ${report.notes ? `
                            <div style="margin-bottom: 30px;">
                                <h4 style="color: #374151; margin-bottom: 10px;">
                                    <span class="dashicons dashicons-admin-comments"></span> 連絡事項
                                </h4>
                                <div style="background: #FEF3C7; padding: 15px; border-radius: 8px; white-space: pre-wrap;">
                                    ${report.notes}
                                </div>
                            </div>
                            ` : ''}
                            
                            <div style="display: flex; justify-content: space-between; padding-top: 20px; border-top: 1px solid #E5E7EB;">
                                <small style="color: #6B7280;">
                                    提出時刻: ${report.created_at}
                                </small>
                                ${report.checked_at ? `
                                <small style="color: #10B981;">
                                    確認時刻: ${report.checked_at}
                                </small>
                                ` : ''}
                            </div>
                        </div>
                    `;
                    
                    $('#report-detail-content').html(html);
                    $('#report-detail-modal').fadeIn(300);
                }
            }
        });
    });
    
    // 一括確認
    $('#btn-bulk-check').on('click', function() {
        var selectedIds = [];
        $('.report-checkbox:checked').each(function() {
            selectedIds.push($(this).val());
        });
        
        if (selectedIds.length === 0) {
            alert('報告を選択してください。');
            return;
        }
        
        if (!confirm(selectedIds.length + '件の報告を確認済みにしますか？')) {
            return;
        }
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ezcraft_bulk_check_reports',
                report_ids: selectedIds,
                nonce: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('処理に失敗しました');
                }
            }
        });
    });
    
    // CSV出力
    $('#btn-export-reports').on('click', function() {
        $('#csv-export-modal').fadeIn(300);
    });
    
    $('#btn-export-execute').on('click', function() {
        var params = {
            action: 'ezcraft_export_reports_csv',
            start_date: $('#export-start-date').val(),
            end_date: $('#export-end-date').val(),
            employee_id: $('#export-employee').val(),
            status: $('#export-status').val(),
            nonce: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>'
        };
        
        window.location.href = '<?php echo admin_url('admin-ajax.php'); ?>?' + $.param(params);
        $('#csv-export-modal').fadeOut(300);
    });
    
    // 全選択
    $('#select-all, #select-all-header').on('change', function() {
        $('.report-checkbox').prop('checked', $(this).is(':checked'));
        $('#select-all, #select-all-header').prop('checked', $(this).is(':checked'));
    });
    
    // モーダルを閉じる
    $('.ez-modal-close, .ez-modal-overlay').on('click', function(e) {
        if (e.target === this) {
            $('.ez-modal-overlay').fadeOut(300);
        }
    });
});
</script>