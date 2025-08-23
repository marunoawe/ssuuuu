<?php
/**
 * EZ CRAFT勤怠管理システム - 社員管理画面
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

// ページネーション設定
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$per_page = 20;
$offset = ($current_page - 1) * $per_page;

// フィルター取得
$filter_status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
$search_term = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';

// 社員一覧を取得
$args = array(
    'status' => $filter_status,
    'search' => $search_term,
    'limit' => $per_page,
    'offset' => $offset,
    'orderby' => 'name',
    'order' => 'ASC'
);

$employees = $db->get_all_employees($args);
$total_employees = count($db->get_all_employees(array('status' => $filter_status, 'search' => $search_term)));
$total_pages = ceil($total_employees / $per_page);

?>

<div class="wrap ezcraft-attendance-admin">
    <!-- ヘッダー -->
    <div class="ez-admin-header">
        <h1>
            <span class="dashicons dashicons-groups" style="font-size: 36px; margin-right: 10px;"></span>
            社員管理
        </h1>
        <p class="ez-admin-subtitle">
            社員の登録・編集・削除を管理します
        </p>
    </div>

    <!-- アクションバー -->
    <div class="ez-action-bar" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: white; padding: 15px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
        <div style="display: flex; gap: 10px; align-items: center;">
            <button id="btn-add-employee" class="ez-btn ez-btn-primary">
                <span class="dashicons dashicons-plus-alt"></span>
                新規社員登録
            </button>
            
            <select id="bulk-action" class="ez-form-control" style="width: auto;">
                <option value="">一括操作</option>
                <option value="activate">有効化</option>
                <option value="deactivate">無効化</option>
                <option value="delete">削除</option>
            </select>
            
            <button id="btn-bulk-apply" class="ez-btn ez-btn-secondary">適用</button>
        </div>
        
        <div style="display: flex; gap: 10px; align-items: center;">
            <!-- 検索フォーム -->
            <form method="get" action="" style="display: flex; gap: 10px;">
                <input type="hidden" name="page" value="ezcraft-employees">
                <input type="text" 
                       name="s" 
                       id="search-employee" 
                       class="ez-form-control" 
                       placeholder="社員を検索..." 
                       value="<?php echo esc_attr($search_term); ?>"
                       style="width: 200px;">
                
                <select name="status" class="ez-form-control" style="width: auto;">
                    <option value="">すべてのステータス</option>
                    <option value="active" <?php selected($filter_status, 'active'); ?>>有効</option>
                    <option value="inactive" <?php selected($filter_status, 'inactive'); ?>>無効</option>
                </select>
                
                <button type="submit" class="ez-btn ez-btn-secondary">
                    <span class="dashicons dashicons-search"></span>
                    検索
                </button>
            </form>
            
            <button id="btn-export-employees" class="ez-btn ez-btn-secondary">
                <span class="dashicons dashicons-download"></span>
                CSV出力
            </button>
        </div>
    </div>

    <!-- 統計情報 -->
    <div class="ez-dashboard-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 30px;">
        <div class="ez-stat-card">
            <div class="ez-stat-label">総社員数</div>
            <div class="ez-stat-value"><?php echo $total_employees; ?></div>
        </div>
        <div class="ez-stat-card">
            <div class="ez-stat-label">アクティブ</div>
            <div class="ez-stat-value" style="color: #10B981;">
                <?php echo count($db->get_all_employees(array('status' => 'active'))); ?>
            </div>
        </div>
        <div class="ez-stat-card">
            <div class="ez-stat-label">非アクティブ</div>
            <div class="ez-stat-value" style="color: #EF4444;">
                <?php echo count($db->get_all_employees(array('status' => 'inactive'))); ?>
            </div>
        </div>
        <div class="ez-stat-card">
            <div class="ez-stat-label">承認待ち</div>
            <div class="ez-stat-value" style="color: #F59E0B;">
                <?php 
                $pending_count = 0;
                foreach ($employees as $emp) {
                    if (!empty($emp['pending_changes'])) {
                        $pending_count++;
                    }
                }
                echo $pending_count;
                ?>
            </div>
        </div>
    </div>

    <!-- 社員一覧テーブル -->
    <div class="ez-table-container">
        <table class="ez-table" id="employee-table">
            <thead>
                <tr>
                    <th style="width: 40px;">
                        <input type="checkbox" id="select-all">
                    </th>
                    <th>社員コード</th>
                    <th>氏名</th>
                    <th>携帯番号</th>
                    <th>住所</th>
                    <th>生年月日</th>
                    <th>ステータス</th>
                    <th>登録日</th>
                    <th style="width: 120px;">操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($employees): ?>
                    <?php foreach ($employees as $employee): ?>
                    <tr data-employee-id="<?php echo $employee['id']; ?>">
                        <td>
                            <input type="checkbox" class="item-checkbox" value="<?php echo $employee['id']; ?>">
                        </td>
                        <td>
                            <strong><?php echo esc_html($employee['employee_code']); ?></strong>
                            <?php if (!empty($employee['pending_changes'])): ?>
                                <span class="ez-badge ez-badge-warning" style="margin-left: 5px;">変更申請</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center;">
                                <div style="width: 35px; height: 35px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; margin-right: 10px;">
                                    <?php echo mb_substr($employee['name'], 0, 1); ?>
                                </div>
                                <div>
                                    <strong><?php echo esc_html($employee['name']); ?></strong>
                                    <?php if (!empty($employee['email'])): ?>
                                        <br>
                                        <small style="color: #6B7280;"><?php echo esc_html($employee['email']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?php echo esc_html($employee['phone'] ?: '-'); ?></td>
                        <td>
                            <?php echo $employee['address'] ? esc_html(mb_substr($employee['address'], 0, 20)) . '...' : '-'; ?>
                        </td>
                        <td>
                            <?php echo $employee['birthdate'] ? date('Y/m/d', strtotime($employee['birthdate'])) : '-'; ?>
                        </td>
                        <td>
                            <?php if ($employee['status'] === 'active'): ?>
                                <span class="ez-badge ez-badge-success">有効</span>
                            <?php else: ?>
                                <span class="ez-badge ez-badge-danger">無効</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo date('Y/m/d', strtotime($employee['created_at'])); ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 5px;">
                                <button class="ez-btn ez-btn-sm btn-view-employee" 
                                        data-employee-id="<?php echo $employee['id']; ?>"
                                        title="詳細">
                                    <span class="dashicons dashicons-visibility"></span>
                                </button>
                                <button class="ez-btn ez-btn-sm btn-edit-employee" 
                                        data-employee-id="<?php echo $employee['id']; ?>"
                                        title="編集">
                                    <span class="dashicons dashicons-edit"></span>
                                </button>
                                <button class="ez-btn ez-btn-sm ez-btn-danger btn-delete-employee" 
                                        data-employee-id="<?php echo $employee['id']; ?>"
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
                            <div style="color: #6B7280;">
                                <span class="dashicons dashicons-groups" style="font-size: 48px; display: block; margin-bottom: 10px;"></span>
                                社員データがありません
                                <br>
                                <button id="btn-add-employee-empty" class="ez-btn ez-btn-primary" style="margin-top: 15px;">
                                    <span class="dashicons dashicons-plus-alt"></span>
                                    最初の社員を登録
                                </button>
                            </div>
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
        
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <?php if ($i == $current_page): ?>
                <span class="ez-btn ez-btn-sm ez-btn-primary"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="<?php echo add_query_arg(array('paged' => $i)); ?>" class="ez-btn ez-btn-sm">
                    <?php echo $i; ?>
                </a>
            <?php endif; ?>
        <?php endfor; ?>
        
        <?php if ($current_page < $total_pages): ?>
            <a href="<?php echo add_query_arg(array('paged' => $current_page + 1)); ?>" class="ez-btn ez-btn-sm">
                <span class="dashicons dashicons-arrow-right-alt2"></span>
            </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<!-- 社員追加/編集モーダル（JavaScript側で生成） -->

<!-- 社員詳細モーダル -->
<div id="employee-detail-modal" class="ez-modal-overlay" style="display: none;">
    <div class="ez-modal" style="max-width: 800px;">
        <div class="ez-modal-header">
            <h2 class="ez-modal-title">社員詳細</h2>
            <button class="ez-modal-close">&times;</button>
        </div>
        <div class="ez-modal-body" id="employee-detail-content">
            <!-- JavaScriptで動的に内容を挿入 -->
        </div>
    </div>
</div>

<!-- CSV出力モーダル -->
<div id="csv-export-modal" class="ez-modal-overlay" style="display: none;">
    <div class="ez-modal">
        <div class="ez-modal-header">
            <h2 class="ez-modal-title">社員リストCSV出力</h2>
            <button class="ez-modal-close">&times;</button>
        </div>
        <div class="ez-modal-body">
            <div class="ez-form-group">
                <label class="ez-form-label">出力対象</label>
                <select id="export-status" class="ez-form-control">
                    <option value="">すべての社員</option>
                    <option value="active">有効な社員のみ</option>
                    <option value="inactive">無効な社員のみ</option>
                </select>
            </div>
            <div class="ez-form-group">
                <label class="ez-form-label">出力項目</label>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;">
                    <label class="ez-checkbox">
                        <input type="checkbox" name="export_fields[]" value="employee_code" checked>
                        社員コード
                    </label>
                    <label class="ez-checkbox">
                        <input type="checkbox" name="export_fields[]" value="name" checked>
                        氏名
                    </label>
                    <label class="ez-checkbox">
                        <input type="checkbox" name="export_fields[]" value="phone" checked>
                        携帯番号
                    </label>
                    <label class="ez-checkbox">
                        <input type="checkbox" name="export_fields[]" value="address" checked>
                        住所
                    </label>
                    <label class="ez-checkbox">
                        <input type="checkbox" name="export_fields[]" value="birthdate" checked>
                        生年月日
                    </label>
                    <label class="ez-checkbox">
                        <input type="checkbox" name="export_fields[]" value="created_at" checked>
                        登録日
                    </label>
                </div>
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

<script>
jQuery(document).ready(function($) {
    // 社員追加ボタン
    $('#btn-add-employee, #btn-add-employee-empty').on('click', function() {
        // モーダルを開く（admin-script.jsで処理）
        if (typeof openAddEmployeeModal === 'function') {
            openAddEmployeeModal();
        }
    });
    
    // 社員詳細表示
    $('.btn-view-employee').on('click', function() {
        var employeeId = $(this).data('employee-id');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ezcraft_get_employee_detail',
                employee_id: employeeId,
                nonce: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    var employee = response.data;
                    var html = `
                        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px;">
                            <div>
                                <div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; color: white;">
                                    <div style="width: 100px; height: 100px; margin: 0 auto 15px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 48px; color: #667eea;">
                                        ${employee.name.charAt(0)}
                                    </div>
                                    <h3 style="margin: 10px 0;">${employee.name}</h3>
                                    <p style="opacity: 0.9;">${employee.employee_code}</p>
                                </div>
                                
                                <div style="margin-top: 20px;">
                                    <h4>勤怠統計（今月）</h4>
                                    <div style="padding: 10px; background: #F9FAFB; border-radius: 8px;">
                                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                            <span>出勤日数:</span>
                                            <strong>${employee.stats ? employee.stats.work_days : 0}日</strong>
                                        </div>
                                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                            <span>総勤務時間:</span>
                                            <strong>${employee.stats ? employee.stats.total_hours : 0}時間</strong>
                                        </div>
                                        <div style="display: flex; justify-content: space-between;">
                                            <span>遅刻回数:</span>
                                            <strong>${employee.stats ? employee.stats.late_count : 0}回</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div>
                                <h3 style="margin-top: 0;">基本情報</h3>
                                <table style="width: 100%; margin-bottom: 30px;">
                                    <tr>
                                        <td style="padding: 10px 0; color: #6B7280;">携帯番号:</td>
                                        <td style="padding: 10px 0;">${employee.phone || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 10px 0; color: #6B7280;">メールアドレス:</td>
                                        <td style="padding: 10px 0;">${employee.email || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 10px 0; color: #6B7280;">住所:</td>
                                        <td style="padding: 10px 0;">${employee.address || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 10px 0; color: #6B7280;">生年月日:</td>
                                        <td style="padding: 10px 0;">${employee.birthdate || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 10px 0; color: #6B7280;">ステータス:</td>
                                        <td style="padding: 10px 0;">
                                            <span class="ez-badge ez-badge-${employee.status === 'active' ? 'success' : 'danger'}">
                                                ${employee.status === 'active' ? '有効' : '無効'}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 10px 0; color: #6B7280;">登録日:</td>
                                        <td style="padding: 10px 0;">${employee.created_at}</td>
                                    </tr>
                                </table>
                                
                                <h3>最近の勤怠記録</h3>
                                <table class="ez-table" style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th>日付</th>
                                            <th>出勤</th>
                                            <th>退勤</th>
                                            <th>状態</th>
                                        </tr>
                                    </thead>
                                    <tbody id="recent-attendance">
                                        <tr>
                                            <td colspan="4" style="text-align: center;">読み込み中...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    `;
                    
                    $('#employee-detail-content').html(html);
                    $('#employee-detail-modal').fadeIn(300);
                    
                    // 最近の勤怠記録を取得
                    loadRecentAttendance(employeeId);
                }
            }
        });
    });
    
    // 最近の勤怠記録を読み込み
    function loadRecentAttendance(employeeId) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ezcraft_get_recent_attendance',
                employee_id: employeeId,
                nonce: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>'
            },
            success: function(response) {
                if (response.success && response.data.length > 0) {
                    var html = '';
                    response.data.forEach(function(record) {
                        html += `
                            <tr>
                                <td>${record.date}</td>
                                <td>${record.clock_in || '-'}</td>
                                <td>${record.clock_out || '-'}</td>
                                <td>
                                    <span class="ez-badge ez-badge-${record.status_class}">
                                        ${record.status_label}
                                    </span>
                                </td>
                            </tr>
                        `;
                    });
                    $('#recent-attendance').html(html);
                } else {
                    $('#recent-attendance').html('<tr><td colspan="4" style="text-align: center;">データがありません</td></tr>');
                }
            }
        });
    }
    
    // CSV出力
    $('#btn-export-employees').on('click', function() {
        $('#csv-export-modal').fadeIn(300);
    });
    
    $('#btn-export-execute').on('click', function() {
        var status = $('#export-status').val();
        var fields = [];
        $('input[name="export_fields[]"]:checked').each(function() {
            fields.push($(this).val());
        });
        
        // ダウンロード用のフォームを作成
        var form = $('<form>', {
            method: 'POST',
            action: ajaxurl
        });
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'action',
            value: 'ezcraft_export_employees_csv'
        }));
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'nonce',
            value: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>'
        }));
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'status',
            value: status
        }));
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'fields',
            value: fields.join(',')
        }));
        
        $('body').append(form);
        form.submit();
        form.remove();
        
        $('#csv-export-modal').fadeOut(300);
    });
    
    // モーダルを閉じる
    $('.ez-modal-close, .ez-modal-overlay').on('click', function(e) {
        if (e.target === this) {
            $('.ez-modal-overlay').fadeOut(300);
        }
    });
    
    // 全選択チェックボックス
    $('#select-all').on('change', function() {
        $('.item-checkbox').prop('checked', $(this).is(':checked'));
    });
    
    // 一括操作
    $('#btn-bulk-apply').on('click', function() {
        var action = $('#bulk-action').val();
        if (!action) {
            alert('操作を選択してください。');
            return;
        }
        
        var selectedIds = [];
        $('.item-checkbox:checked').each(function() {
            selectedIds.push($(this).val());
        });
        
        if (selectedIds.length === 0) {
            alert('社員を選択してください。');
            return;
        }
        
        if (!confirm(selectedIds.length + '名の社員に対して「' + $('#bulk-action option:selected').text() + '」を実行しますか？')) {
            return;
        }
        
        // 一括操作を実行
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ezcraft_bulk_employee_action',
                bulk_action: action,
                employee_ids: selectedIds,
                nonce: '<?php echo wp_create_nonce('ezcraft_ajax_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('操作に失敗しました: ' + response.data.message);
                }
            }
        });
    });
});
</script>