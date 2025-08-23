/**
 * EZ CRAFT勤怠管理システム - 管理画面JavaScript
 * Version: 1.0.0
 */

(function($) {
    'use strict';

    // グローバル変数
    const EZCraftAdmin = {
        ajax_url: ezcraft_ajax.ajax_url,
        nonce: ezcraft_ajax.nonce,
        currentPage: 1,
        itemsPerPage: 20,
        searchTimeout: null
    };

    // ===============================================
    // 初期化
    // ===============================================
    $(document).ready(function() {
        initializeComponents();
        loadDashboardData();
        bindEvents();
        initializeCharts();
        setupRealTimeClock();
    });

    // ===============================================
    // コンポーネント初期化
    // ===============================================
    function initializeComponents() {
        // DatePicker初期化
        if ($.fn.datepicker) {
            $('.ez-datepicker').datepicker({
                dateFormat: 'yy-mm-dd',
                monthNames: ['1月', '2月', '3月', '4月', '5月', '6月', '7月', '8月', '9月', '10月', '11月', '12月'],
                monthNamesShort: ['1月', '2月', '3月', '4月', '5月', '6月', '7月', '8月', '9月', '10月', '11月', '12月'],
                dayNames: ['日曜日', '月曜日', '火曜日', '水曜日', '木曜日', '金曜日', '土曜日'],
                dayNamesShort: ['日', '月', '火', '水', '木', '金', '土'],
                dayNamesMin: ['日', '月', '火', '水', '木', '金', '土'],
                firstDay: 1,
                showMonthAfterYear: true,
                yearSuffix: '年'
            });
        }

        // タブの初期化
        $('.ez-tabs').each(function() {
            const $tabs = $(this);
            $tabs.find('.ez-tab').on('click', function() {
                const tabId = $(this).data('tab');
                
                // タブの切り替え
                $tabs.find('.ez-tab').removeClass('active');
                $(this).addClass('active');
                
                // コンテンツの切り替え
                $tabs.find('.ez-tab-content').removeClass('active');
                $('#' + tabId).addClass('active');
            });
        });

        // ツールチップ初期化
        initTooltips();

        // データテーブル初期化
        initDataTables();
    }

    // ===============================================
    // イベントバインディング
    // ===============================================
    function bindEvents() {
        // 社員追加ボタン
        $('#btn-add-employee').on('click', openAddEmployeeModal);
        
        // 社員編集ボタン
        $(document).on('click', '.btn-edit-employee', function() {
            const employeeId = $(this).data('employee-id');
            openEditEmployeeModal(employeeId);
        });
        
        // 社員削除ボタン
        $(document).on('click', '.btn-delete-employee', function() {
            const employeeId = $(this).data('employee-id');
            deleteEmployee(employeeId);
        });
        
        // タイムカード編集
        $(document).on('click', '.btn-edit-timecard', function() {
            const timecardId = $(this).data('timecard-id');
            openTimecardEditModal(timecardId);
        });
        
        // 業務報告チェック
        $(document).on('change', '.report-check', function() {
            const reportId = $(this).data('report-id');
            const isChecked = $(this).is(':checked');
            updateReportStatus(reportId, isChecked);
        });
        
        // CSV出力ボタン
        $('#btn-export-csv').on('click', exportToCSV);
        
        // 検索フィールド
        $('#search-employee').on('input', function() {
            clearTimeout(EZCraftAdmin.searchTimeout);
            const searchTerm = $(this).val();
            
            EZCraftAdmin.searchTimeout = setTimeout(function() {
                searchEmployees(searchTerm);
            }, 300);
        });
        
        // 管理者メール追加
        $('#btn-add-admin-email').on('click', addAdminEmailField);
        
        // 業務報告フィールド追加
        $('#btn-add-report-field').on('click', addReportField);
        
        // 保存ボタン
        $('#btn-save-settings').on('click', saveSettings);
        
        // モーダル閉じるボタン
        $(document).on('click', '.ez-modal-close', closeModal);
        
        // モーダル外クリック
        $(document).on('click', '.ez-modal-overlay', function(e) {
            if ($(e.target).hasClass('ez-modal-overlay')) {
                closeModal();
            }
        });
        
        // フォーム送信
        $(document).on('submit', '#form-add-employee', handleAddEmployee);
        $(document).on('submit', '#form-edit-employee', handleEditEmployee);
        $(document).on('submit', '#form-edit-timecard', handleEditTimecard);
        
        // ページネーション
        $(document).on('click', '.pagination-link', function(e) {
            e.preventDefault();
            const page = $(this).data('page');
            loadPage(page);
        });
        
        // フィルター変更
        $('#filter-month, #filter-department, #filter-status').on('change', applyFilters);
        
        // 一括選択
        $('#select-all').on('change', function() {
            $('.item-checkbox').prop('checked', $(this).is(':checked'));
        });
        
        // 一括操作
        $('#bulk-action').on('change', function() {
            const action = $(this).val();
            if (action) {
                performBulkAction(action);
            }
        });
    }

    // ===============================================
    // ダッシュボードデータ読み込み
    // ===============================================
    function loadDashboardData() {
        showLoading();
        
        $.ajax({
            url: EZCraftAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_get_dashboard_data',
                nonce: EZCraftAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    updateDashboard(response.data);
                    hideLoading();
                } else {
                    showError('ダッシュボードデータの読み込みに失敗しました。');
                }
            },
            error: function() {
                showError('通信エラーが発生しました。');
            }
        });
    }

    // ===============================================
    // ダッシュボード更新
    // ===============================================
    function updateDashboard(data) {
        // 統計カードの更新
        $('#total-employees').text(data.totalEmployees);
        $('#present-today').text(data.presentToday);
        $('#reports-today').text(data.reportsToday);
        $('#pending-approvals').text(data.pendingApprovals);
        
        // 最近の活動更新
        updateRecentActivities(data.recentActivities);
        
        // チャート更新
        updateCharts(data.chartData);
    }

    // ===============================================
    // 社員管理
    // ===============================================
    function openAddEmployeeModal() {
        const modalHtml = `
            <div class="ez-modal-overlay">
                <div class="ez-modal">
                    <div class="ez-modal-header">
                        <h2 class="ez-modal-title">新規社員登録</h2>
                        <button class="ez-modal-close">&times;</button>
                    </div>
                    <form id="form-add-employee">
                        <div class="ez-form-group">
                            <label class="ez-form-label">氏名 <span class="required">*</span></label>
                            <input type="text" name="name" class="ez-form-control" required>
                        </div>
                        <div class="ez-form-group">
                            <label class="ez-form-label">携帯番号</label>
                            <input type="tel" name="phone" class="ez-form-control">
                        </div>
                        <div class="ez-form-group">
                            <label class="ez-form-label">住所</label>
                            <textarea name="address" class="ez-form-control"></textarea>
                        </div>
                        <div class="ez-form-group">
                            <label class="ez-form-label">生年月日</label>
                            <input type="date" name="birthdate" class="ez-form-control">
                        </div>
                        <div class="ez-form-group">
                            <div class="ez-alert ez-alert-info">
                                パスワードは自動生成されます。登録完了後に表示されます。
                            </div>
                        </div>
                        <div class="ez-form-group">
                            <button type="submit" class="ez-btn ez-btn-primary">
                                <span class="dashicons dashicons-plus-alt"></span>
                                社員を登録
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        $('.ez-modal-overlay').fadeIn(300);
    }

    function handleAddEmployee(e) {
        e.preventDefault();
        
        const formData = $(this).serialize();
        const $submitBtn = $(this).find('button[type="submit"]');
        
        $submitBtn.prop('disabled', true).html('<span class="ez-spinner"></span> 登録中...');
        
        $.ajax({
            url: EZCraftAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_add_employee',
                nonce: EZCraftAdmin.nonce,
                data: formData
            },
            success: function(response) {
                if (response.success) {
                    showSuccess('社員を登録しました。');
                    
                    // パスワード表示モーダル
                    showPasswordModal(response.data.password, response.data.employeeCode);
                    
                    // テーブル更新
                    reloadEmployeeTable();
                    
                    closeModal();
                } else {
                    showError(response.data.message || '登録に失敗しました。');
                }
            },
            error: function() {
                showError('通信エラーが発生しました。');
            },
            complete: function() {
                $submitBtn.prop('disabled', false).html('<span class="dashicons dashicons-plus-alt"></span> 社員を登録');
            }
        });
    }

    function showPasswordModal(password, employeeCode) {
        const modalHtml = `
            <div class="ez-modal-overlay" id="password-modal">
                <div class="ez-modal">
                    <div class="ez-modal-header">
                        <h2 class="ez-modal-title">登録完了</h2>
                    </div>
                    <div class="ez-alert ez-alert-success">
                        社員の登録が完了しました。以下の情報を社員にお伝えください。
                    </div>
                    <div class="password-info">
                        <div class="info-item">
                            <label>社員コード:</label>
                            <div class="info-value">${employeeCode}</div>
                        </div>
                        <div class="info-item">
                            <label>初期パスワード:</label>
                            <div class="info-value">${password}</div>
                        </div>
                    </div>
                    <div class="ez-form-group">
                        <button class="ez-btn ez-btn-primary" onclick="copyToClipboard('${password}')">
                            <span class="dashicons dashicons-clipboard"></span>
                            パスワードをコピー
                        </button>
                        <button class="ez-btn ez-btn-secondary" onclick="$('#password-modal').fadeOut(300, function() { $(this).remove(); })">
                            閉じる
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        $('#password-modal').fadeIn(300);
    }

    function deleteEmployee(employeeId) {
        if (!confirm('この社員を削除してもよろしいですか？\n関連するすべてのデータが削除されます。')) {
            return;
        }
        
        $.ajax({
            url: EZCraftAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_delete_employee',
                nonce: EZCraftAdmin.nonce,
                employee_id: employeeId
            },
            success: function(response) {
                if (response.success) {
                    showSuccess('社員を削除しました。');
                    reloadEmployeeTable();
                } else {
                    showError(response.data.message || '削除に失敗しました。');
                }
            },
            error: function() {
                showError('通信エラーが発生しました。');
            }
        });
    }

    // ===============================================
    // タイムカード管理
    // ===============================================
    function openTimecardEditModal(timecardId) {
        $.ajax({
            url: EZCraftAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_get_timecard',
                nonce: EZCraftAdmin.nonce,
                timecard_id: timecardId
            },
            success: function(response) {
                if (response.success) {
                    showTimecardEditModal(response.data);
                } else {
                    showError('タイムカードデータの取得に失敗しました。');
                }
            }
        });
    }

    function showTimecardEditModal(data) {
        const modalHtml = `
            <div class="ez-modal-overlay">
                <div class="ez-modal">
                    <div class="ez-modal-header">
                        <h2 class="ez-modal-title">タイムカード編集</h2>
                        <button class="ez-modal-close">&times;</button>
                    </div>
                    <form id="form-edit-timecard">
                        <input type="hidden" name="timecard_id" value="${data.id}">
                        <div class="ez-form-group">
                            <label class="ez-form-label">社員名</label>
                            <input type="text" class="ez-form-control" value="${data.employeeName}" readonly>
                        </div>
                        <div class="ez-form-group">
                            <label class="ez-form-label">日付</label>
                            <input type="date" name="date" class="ez-form-control" value="${data.date}" required>
                        </div>
                        <div class="ez-form-group">
                            <label class="ez-form-label">出勤時刻</label>
                            <input type="time" name="clock_in" class="ez-form-control" value="${data.clockIn}">
                        </div>
                        <div class="ez-form-group">
                            <label class="ez-form-label">退勤時刻</label>
                            <input type="time" name="clock_out" class="ez-form-control" value="${data.clockOut}">
                        </div>
                        <div class="ez-form-group">
                            <label class="ez-form-label">休憩時間（分）</label>
                            <input type="number" name="break_time" class="ez-form-control" value="${data.breakTime}" min="0">
                        </div>
                        <div class="ez-form-group">
                            <label class="ez-form-label">勤怠区分</label>
                            <select name="attendance_type" class="ez-form-control">
                                <option value="normal" ${data.attendanceType === 'normal' ? 'selected' : ''}>通常出勤</option>
                                <option value="paid_leave" ${data.attendanceType === 'paid_leave' ? 'selected' : ''}>有給休暇</option>
                                <option value="absence" ${data.attendanceType === 'absence' ? 'selected' : ''}>欠勤</option>
                                <option value="late" ${data.attendanceType === 'late' ? 'selected' : ''}>遅刻</option>
                                <option value="early_leave" ${data.attendanceType === 'early_leave' ? 'selected' : ''}>早退</option>
                            </select>
                        </div>
                        <div class="ez-form-group">
                            <label class="ez-form-label">備考</label>
                            <textarea name="notes" class="ez-form-control">${data.notes || ''}</textarea>
                        </div>
                        <div class="ez-form-group">
                            <button type="submit" class="ez-btn ez-btn-primary">
                                <span class="dashicons dashicons-saved"></span>
                                更新
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        $('.ez-modal-overlay').fadeIn(300);
    }

    function handleEditTimecard(e) {
        e.preventDefault();
        
        const formData = $(this).serialize();
        const $submitBtn = $(this).find('button[type="submit"]');
        
        $submitBtn.prop('disabled', true).html('<span class="ez-spinner"></span> 更新中...');
        
        $.ajax({
            url: EZCraftAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_update_timecard',
                nonce: EZCraftAdmin.nonce,
                data: formData
            },
            success: function(response) {
                if (response.success) {
                    showSuccess('タイムカードを更新しました。');
                    reloadTimecardTable();
                    closeModal();
                } else {
                    showError(response.data.message || '更新に失敗しました。');
                }
            },
            error: function() {
                showError('通信エラーが発生しました。');
            },
            complete: function() {
                $submitBtn.prop('disabled', false).html('<span class="dashicons dashicons-saved"></span> 更新');
            }
        });
    }

    // ===============================================
    // 業務報告管理
    // ===============================================
    function updateReportStatus(reportId, isChecked) {
        $.ajax({
            url: EZCraftAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_update_report_status',
                nonce: EZCraftAdmin.nonce,
                report_id: reportId,
                is_checked: isChecked ? 1 : 0
            },
            success: function(response) {
                if (response.success) {
                    showSuccess('ステータスを更新しました。');
                    
                    // UIの更新
                    const $row = $(`tr[data-report-id="${reportId}"]`);
                    if (isChecked) {
                        $row.addClass('checked');
                        $row.find('.ez-badge').removeClass('ez-badge-warning').addClass('ez-badge-success').text('確認済み');
                    } else {
                        $row.removeClass('checked');
                        $row.find('.ez-badge').removeClass('ez-badge-success').addClass('ez-badge-warning').text('未確認');
                    }
                } else {
                    showError('更新に失敗しました。');
                    // チェックボックスを元に戻す
                    $(`#report-check-${reportId}`).prop('checked', !isChecked);
                }
            },
            error: function() {
                showError('通信エラーが発生しました。');
                $(`#report-check-${reportId}`).prop('checked', !isChecked);
            }
        });
    }

    // ===============================================
    // CSV出力
    // ===============================================
    function exportToCSV() {
        const startDate = $('#export-start-date').val();
        const endDate = $('#export-end-date').val();
        const exportType = $('#export-type').val();
        
        if (!startDate || !endDate) {
            showError('期間を指定してください。');
            return;
        }
        
        showLoading('CSVファイルを生成中...');
        
        // ダウンロード用のフォームを作成
        const form = $('<form>', {
            method: 'POST',
            action: EZCraftAdmin.ajax_url
        });
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'action',
            value: 'ezcraft_export_csv'
        }));
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'nonce',
            value: EZCraftAdmin.nonce
        }));
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'start_date',
            value: startDate
        }));
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'end_date',
            value: endDate
        }));
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'export_type',
            value: exportType
        }));
        
        $('body').append(form);
        form.submit();
        form.remove();
        
        hideLoading();
        showSuccess('CSVファイルのダウンロードを開始しました。');
    }

    // ===============================================
    // 設定管理
    // ===============================================
    function addAdminEmailField() {
        const emailCount = $('.admin-email-field').length;
        
        if (emailCount >= 3) {
            showError('管理者メールアドレスは3つまでです。');
            return;
        }
        
        const fieldHtml = `
            <div class="ez-form-group admin-email-field">
                <div class="input-group">
                    <input type="email" name="admin_emails[]" class="ez-form-control" placeholder="メールアドレス">
                    <button type="button" class="ez-btn ez-btn-danger btn-remove-email">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </div>
            </div>
        `;
        
        $('#admin-emails-container').append(fieldHtml);
    }

    function addReportField() {
        const fieldId = 'field_' + Date.now();
        const fieldHtml = `
            <div class="report-field-item" data-field-id="${fieldId}">
                <div class="field-header">
                    <span class="dashicons dashicons-menu handle"></span>
                    <input type="text" name="report_fields[${fieldId}][label]" placeholder="項目名" class="ez-form-control" required>
                    <select name="report_fields[${fieldId}][type]" class="ez-form-control">
                        <option value="text">テキスト</option>
                        <option value="textarea">テキストエリア</option>
                        <option value="select">選択</option>
                        <option value="checkbox">チェックボックス</option>
                    </select>
                    <label class="ez-checkbox">
                        <input type="checkbox" name="report_fields[${fieldId}][required]" value="1">
                        必須
                    </label>
                    <button type="button" class="ez-btn ez-btn-danger btn-remove-field">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </div>
            </div>
        `;
        
        $('#report-fields-container').append(fieldHtml);
    }

    function saveSettings() {
        const formData = $('#settings-form').serialize();
        const $saveBtn = $('#btn-save-settings');
        
        $saveBtn.prop('disabled', true).html('<span class="ez-spinner"></span> 保存中...');
        
        $.ajax({
            url: EZCraftAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_save_settings',
                nonce: EZCraftAdmin.nonce,
                data: formData
            },
            success: function(response) {
                if (response.success) {
                    showSuccess('設定を保存しました。');
                } else {
                    showError(response.data.message || '保存に失敗しました。');
                }
            },
            error: function() {
                showError('通信エラーが発生しました。');
            },
            complete: function() {
                $saveBtn.prop('disabled', false).html('<span class="dashicons dashicons-saved"></span> 設定を保存');
            }
        });
    }

    // ===============================================
    // チャート
    // ===============================================
    function initializeCharts() {
        // Chart.jsまたは他のチャートライブラリを使用
        if (typeof Chart !== 'undefined') {
            // 出勤率チャート
            const attendanceCtx = document.getElementById('attendance-chart');
            if (attendanceCtx) {
                new Chart(attendanceCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: [],
                        datasets: [{
                            label: '出勤率',
                            data: [],
                            borderColor: '#4A90E2',
                            backgroundColor: 'rgba(74, 144, 226, 0.1)',
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100
                            }
                        }
                    }
                });
            }
            
            // 勤怠状況円グラフ
            const statusCtx = document.getElementById('status-chart');
            if (statusCtx) {
                new Chart(statusCtx.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['出勤', '有給', '欠勤', '遅刻', '早退'],
                        datasets: [{
                            data: [],
                            backgroundColor: [
                                '#10B981',
                                '#3B82F6',
                                '#EF4444',
                                '#F59E0B',
                                '#8B5CF6'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }
        }
    }

    function updateCharts(data) {
        // チャートデータの更新
        if (data && data.attendance) {
            // 実装は使用するチャートライブラリに依存
        }
    }

    // ===============================================
    // リアルタイム時計
    // ===============================================
    function setupRealTimeClock() {
        function updateClock() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            
            $('.real-time-clock').text(`${hours}:${minutes}:${seconds}`);
        }
        
        updateClock();
        setInterval(updateClock, 1000);
    }

    // ===============================================
    // ユーティリティ関数
    // ===============================================
    function showLoading(message) {
        const loadingHtml = `
            <div class="ez-loading-overlay">
                <div class="ez-loading-container">
                    <div class="ez-spinner"></div>
                    <div class="ez-loading-text">${message || '読み込み中...'}</div>
                </div>
            </div>
        `;
        
        $('body').append(loadingHtml);
    }

    function hideLoading() {
        $('.ez-loading-overlay').fadeOut(300, function() {
            $(this).remove();
        });
    }

    function showSuccess(message) {
        showNotification(message, 'success');
    }

    function showError(message) {
        showNotification(message, 'error');
    }

    function showNotification(message, type) {
        const notificationHtml = `
            <div class="ez-notification ez-notification-${type}">
                <span class="dashicons dashicons-${type === 'success' ? 'yes' : 'warning'}"></span>
                <span class="notification-message">${message}</span>
            </div>
        `;
        
        $('body').append(notificationHtml);
        
        const $notification = $('.ez-notification').last();
        $notification.animate({ right: '20px' }, 300);
        
        setTimeout(function() {
            $notification.animate({ right: '-400px' }, 300, function() {
                $(this).remove();
            });
        }, 3000);
    }

    function closeModal() {
        $('.ez-modal-overlay').fadeOut(300, function() {
            $(this).remove();
        });
    }

    function reloadEmployeeTable() {
        location.reload(); // 簡易実装。Ajax更新も可能
    }

    function reloadTimecardTable() {
        location.reload(); // 簡易実装。Ajax更新も可能
    }

    function searchEmployees(searchTerm) {
        $.ajax({
            url: EZCraftAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_search_employees',
                nonce: EZCraftAdmin.nonce,
                search: searchTerm
            },
            success: function(response) {
                if (response.success) {
                    updateEmployeeTable(response.data);
                }
            }
        });
    }

    function updateEmployeeTable(employees) {
        // テーブルの更新処理
        const tbody = $('#employee-table tbody');
        tbody.empty();
        
        employees.forEach(function(employee) {
            const row = `
                <tr>
                    <td>${employee.code}</td>
                    <td>${employee.name}</td>
                    <td>${employee.phone}</td>
                    <td>${employee.status}</td>
                    <td>
                        <button class="ez-btn ez-btn-sm btn-edit-employee" data-employee-id="${employee.id}">
                            <span class="dashicons dashicons-edit"></span>
                        </button>
                        <button class="ez-btn ez-btn-sm ez-btn-danger btn-delete-employee" data-employee-id="${employee.id}">
                            <span class="dashicons dashicons-trash"></span>
                        </button>
                    </td>
                </tr>
            `;
            tbody.append(row);
        });
    }

    function loadPage(page) {
        EZCraftAdmin.currentPage = page;
        loadDashboardData(); // または該当するデータ読み込み関数
    }

    function applyFilters() {
        const filters = {
            month: $('#filter-month').val(),
            department: $('#filter-department').val(),
            status: $('#filter-status').val()
        };
        
        // フィルター適用処理
        loadFilteredData(filters);
    }

    function loadFilteredData(filters) {
        $.ajax({
            url: EZCraftAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_filter_data',
                nonce: EZCraftAdmin.nonce,
                filters: filters
            },
            success: function(response) {
                if (response.success) {
                    updateDashboard(response.data);
                }
            }
        });
    }

    function performBulkAction(action) {
        const selectedIds = [];
        $('.item-checkbox:checked').each(function() {
            selectedIds.push($(this).val());
        });
        
        if (selectedIds.length === 0) {
            showError('項目を選択してください。');
            return;
        }
        
        if (!confirm(`${selectedIds.length}件の項目に対して「${action}」を実行しますか？`)) {
            return;
        }
        
        $.ajax({
            url: EZCraftAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_bulk_action',
                nonce: EZCraftAdmin.nonce,
                bulk_action: action,
                ids: selectedIds
            },
            success: function(response) {
                if (response.success) {
                    showSuccess('一括操作を実行しました。');
                    location.reload();
                } else {
                    showError(response.data.message || '操作に失敗しました。');
                }
            }
        });
    }

    function initTooltips() {
        // ツールチップの初期化
        $('.has-tooltip').each(function() {
            const $this = $(this);
            const tooltipText = $this.data('tooltip');
            
            $this.hover(
                function() {
                    $('<div class="ez-tooltip">' + tooltipText + '</div>').appendTo('body').fadeIn(200);
                },
                function() {
                    $('.ez-tooltip').remove();
                }
            ).mousemove(function(e) {
                $('.ez-tooltip').css({
                    top: e.pageY - 30,
                    left: e.pageX + 10
                });
            });
        });
    }

    function initDataTables() {
        // データテーブルの初期化（プラグインが利用可能な場合）
        if ($.fn.DataTable) {
            $('.ez-data-table').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.10.25/i18n/Japanese.json'
                },
                pageLength: 20,
                responsive: true
            });
        }
    }

    function updateRecentActivities(activities) {
        const $container = $('#recent-activities');
        $container.empty();
        
        activities.forEach(function(activity) {
            const activityHtml = `
                <div class="activity-item">
                    <div class="activity-icon">
                        <span class="dashicons dashicons-${activity.icon}"></span>
                    </div>
                    <div class="activity-content">
                        <div class="activity-text">${activity.text}</div>
                        <div class="activity-time">${activity.time}</div>
                    </div>
                </div>
            `;
            $container.append(activityHtml);
        });
    }

    // グローバル関数
    window.copyToClipboard = function(text) {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        showSuccess('クリップボードにコピーしました。');
    };

})(jQuery);