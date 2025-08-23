/**
 * EZ CRAFT勤怠管理システム - 社員画面JavaScript
 * Version: 1.0.0
 * モバイル最適化済み
 */

(function($) {
    'use strict';

    // グローバル設定
    const EZCraftPublic = {
        ajax_url: ezcraft_ajax.ajax_url,
        nonce: ezcraft_ajax.nonce,
        employee_id: null,
        currentLocation: null,
        clockTimer: null,
        touchStartY: 0,
        pullToRefreshThreshold: 80
    };

    // ===============================================
    // 初期化
    // ===============================================
    $(document).ready(function() {
        initializeApp();
        setupEventListeners();
        checkLoginStatus();
        initializeClock();
        setupPullToRefresh();
        checkNotifications();
    });

    // ===============================================
    // アプリケーション初期化
    // ===============================================
    function initializeApp() {
        // PWA対応
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(function(error) {
                console.log('Service Worker registration failed:', error);
            });
        }

        // 位置情報の取得（オプション）
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                EZCraftPublic.currentLocation = {
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude
                };
            });
        }

        // ローカルストレージから社員IDを取得
        EZCraftPublic.employee_id = localStorage.getItem('ezcraft_employee_id');

        // タッチデバイス判定
        if ('ontouchstart' in window) {
            $('body').addClass('touch-device');
        }

        // iOS対策（100vh問題）
        setViewportHeight();
        $(window).on('resize orientationchange', setViewportHeight);

        // ダークモード対応
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            $('body').addClass('dark-mode');
        }
    }

    // ===============================================
    // イベントリスナー設定
    // ===============================================
    function setupEventListeners() {
        // ログインフォーム
        $('#login-form').on('submit', handleLogin);

        // ログアウト
        $('#btn-logout').on('click', handleLogout);

        // タイムカード打刻
        $('#btn-clock-in').on('click', function() {
            punchClock('in');
        });

        $('#btn-clock-out').on('click', function() {
            punchClock('out');
        });

        // 休憩ボタン
        $('#btn-break-start').on('click', function() {
            breakTime('start');
        });

        $('#btn-break-end').on('click', function() {
            breakTime('end');
        });

        // 業務報告送信
        $('#report-form').on('submit', submitDailyReport);

        // 月変更ボタン
        $('#prev-month').on('click', function() {
            changeMonth(-1);
        });

        $('#next-month').on('click', function() {
            changeMonth(1);
        });

        // プロフィール編集
        $('#profile-form').on('submit', updateProfile);

        // パスワード表示切り替え
        $('.ez-password-toggle').on('click', function() {
            const $input = $(this).siblings('input');
            const type = $input.attr('type') === 'password' ? 'text' : 'password';
            $input.attr('type', type);
            $(this).find('i').toggleClass('fa-eye fa-eye-slash');
        });

        // ナビゲーションリンク
        $('.ez-nav-link').on('click', function(e) {
            e.preventDefault();
            const target = $(this).data('page');
            navigateToPage(target);
        });

        // リップルエフェクト
        $('.ez-btn').on('click', function(e) {
            const $this = $(this);
            const offset = $this.offset();
            const x = e.pageX - offset.left;
            const y = e.pageY - offset.top;

            const $ripple = $('<span class="ripple"></span>');
            $ripple.css({
                left: x + 'px',
                top: y + 'px'
            });

            $this.append($ripple);

            setTimeout(function() {
                $ripple.remove();
            }, 600);
        });

        // フォーム入力フィールドのフォーカス
        $('.ez-form-input').on('focus', function() {
            $(this).parent().addClass('focused');
        }).on('blur', function() {
            if (!$(this).val()) {
                $(this).parent().removeClass('focused');
            }
        });

        // スワイプジェスチャー
        setupSwipeGestures();

        // オフライン検知
        $(window).on('online', function() {
            showToast('オンラインに復帰しました', 'success');
            syncOfflineData();
        });

        $(window).on('offline', function() {
            showToast('オフラインモードです', 'warning');
        });
    }

    // ===============================================
    // ログイン処理
    // ===============================================
    function handleLogin(e) {
        e.preventDefault();

        const $form = $(this);
        const employeeCode = $('#employee-code').val();
        const password = $('#password').val();
        const $submitBtn = $form.find('button[type="submit"]');

        // バリデーション
        if (!employeeCode || !password) {
            showToast('社員コードとパスワードを入力してください', 'error');
            return;
        }

        // ボタンを無効化
        $submitBtn.prop('disabled', true).html('<span class="ez-spinner"></span> ログイン中...');

        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_employee_login',
                nonce: EZCraftPublic.nonce,
                employee_code: employeeCode,
                password: password
            },
            success: function(response) {
                if (response.success) {
                    // セッション情報を保存
                    localStorage.setItem('ezcraft_employee_id', response.data.employee_id);
                    localStorage.setItem('ezcraft_employee_name', response.data.employee_name);
                    localStorage.setItem('ezcraft_session_token', response.data.token);

                    showToast('ログインしました', 'success');

                    // ダッシュボードへ遷移
                    setTimeout(function() {
                        navigateToPage('dashboard');
                    }, 500);
                } else {
                    showToast(response.data.message || 'ログインに失敗しました', 'error');
                    // フォームを振動させる
                    $form.addClass('shake');
                    setTimeout(function() {
                        $form.removeClass('shake');
                    }, 500);
                }
            },
            error: function() {
                showToast('通信エラーが発生しました', 'error');
            },
            complete: function() {
                $submitBtn.prop('disabled', false).html('ログイン');
            }
        });
    }

    // ===============================================
    // ログアウト処理
    // ===============================================
    function handleLogout() {
        if (!confirm('ログアウトしますか？')) {
            return;
        }

        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_employee_logout',
                nonce: EZCraftPublic.nonce,
                employee_id: EZCraftPublic.employee_id
            },
            success: function() {
                // セッション情報をクリア
                localStorage.removeItem('ezcraft_employee_id');
                localStorage.removeItem('ezcraft_employee_name');
                localStorage.removeItem('ezcraft_session_token');

                showToast('ログアウトしました', 'success');

                // ログイン画面へ遷移
                setTimeout(function() {
                    window.location.href = '/attendance/login';
                }, 500);
            }
        });
    }

    // ===============================================
    // タイムカード打刻
    // ===============================================
    function punchClock(type) {
        if (!EZCraftPublic.employee_id) {
            showToast('ログインしてください', 'error');
            navigateToPage('login');
            return;
        }

        const $btn = type === 'in' ? $('#btn-clock-in') : $('#btn-clock-out');
        const originalText = $btn.html();

        // 振動フィードバック（対応デバイスのみ）
        if (navigator.vibrate) {
            navigator.vibrate(50);
        }

        // ボタンを無効化
        $btn.prop('disabled', true).html('<span class="ez-spinner"></span> 打刻中...');

        // 現在時刻を取得
        const now = new Date();
        const timestamp = formatDateTime(now);

        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_punch_time',
                nonce: EZCraftPublic.nonce,
                employee_id: EZCraftPublic.employee_id,
                type: type,
                timestamp: timestamp,
                location: EZCraftPublic.currentLocation
            },
            success: function(response) {
                if (response.success) {
                    const message = type === 'in' ? '出勤を記録しました' : '退勤を記録しました';
                    showToast(message, 'success');

                    // アニメーション
                    $btn.addClass('punch-success');
                    setTimeout(function() {
                        $btn.removeClass('punch-success');
                    }, 1000);

                    // ボタンの状態を更新
                    updatePunchButtons(response.data.status);

                    // 打刻履歴を更新
                    updateTodayRecord(response.data.record);

                    // 管理者にメール通知（バックエンドで処理）
                } else {
                    showToast(response.data.message || '打刻に失敗しました', 'error');
                }
            },
            error: function() {
                showToast('通信エラーが発生しました', 'error');

                // オフライン時の処理
                if (!navigator.onLine) {
                    saveOfflinePunch(type, timestamp);
                    showToast('オフラインで保存しました。後で同期されます。', 'info');
                }
            },
            complete: function() {
                $btn.prop('disabled', false).html(originalText);
            }
        });
    }

    // ===============================================
    // 休憩時間管理
    // ===============================================
    function breakTime(action) {
        const timestamp = new Date().toISOString();

        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_break_time',
                nonce: EZCraftPublic.nonce,
                employee_id: EZCraftPublic.employee_id,
                break_action: action,
                timestamp: timestamp
            },
            success: function(response) {
                if (response.success) {
                    const message = action === 'start' ? '休憩を開始しました' : '休憩を終了しました';
                    showToast(message, 'success');

                    // ボタンの表示切り替え
                    if (action === 'start') {
                        $('#btn-break-start').hide();
                        $('#btn-break-end').show();
                    } else {
                        $('#btn-break-start').show();
                        $('#btn-break-end').hide();
                    }

                    // 休憩時間を表示
                    updateBreakTime(response.data.break_time);
                }
            }
        });
    }

    // ===============================================
    // 業務報告送信
    // ===============================================
    function submitDailyReport(e) {
        e.preventDefault();

        const $form = $(this);
        const formData = new FormData(this);
        formData.append('action', 'ezcraft_submit_report');
        formData.append('nonce', EZCraftPublic.nonce);
        formData.append('employee_id', EZCraftPublic.employee_id);

        // バリデーション
        const todayWork = $('#today-work').val();
        const tomorrowPlan = $('#tomorrow-plan').val();

        if (!todayWork || !tomorrowPlan) {
            showToast('必須項目を入力してください', 'error');
            return;
        }

        const $submitBtn = $form.find('button[type="submit"]');
        $submitBtn.prop('disabled', true).html('<span class="ez-spinner"></span> 送信中...');

        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showToast('業務報告を送信しました', 'success');

                    // フォームをリセット
                    $form[0].reset();

                    // 完了アニメーション
                    showCompletionAnimation();

                    // 管理者にメール通知（バックエンドで処理）
                } else {
                    showToast(response.data.message || '送信に失敗しました', 'error');
                }
            },
            error: function() {
                showToast('通信エラーが発生しました', 'error');
            },
            complete: function() {
                $submitBtn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> 送信');
            }
        });
    }

    // ===============================================
    // 勤怠履歴表示
    // ===============================================
    function loadAttendanceHistory(year, month) {
        showLoading();

        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_get_attendance_history',
                nonce: EZCraftPublic.nonce,
                employee_id: EZCraftPublic.employee_id,
                year: year,
                month: month
            },
            success: function(response) {
                if (response.success) {
                    displayAttendanceHistory(response.data);
                } else {
                    showToast('データの取得に失敗しました', 'error');
                }
            },
            error: function() {
                showToast('通信エラーが発生しました', 'error');
            },
            complete: function() {
                hideLoading();
            }
        });
    }

    function displayAttendanceHistory(data) {
        const $container = $('#attendance-list');
        $container.empty();

        if (!data || data.length === 0) {
            $container.html('<div class="no-data">データがありません</div>');
            return;
        }

        data.forEach(function(record) {
            const statusClass = getStatusClass(record.status);
            const statusLabel = getStatusLabel(record.status);

            const html = `
                <div class="ez-attendance-item" data-date="${record.date}">
                    <div class="ez-attendance-info">
                        <div class="ez-attendance-date">${formatDate(record.date)}</div>
                        <div class="ez-attendance-time">
                            ${record.clock_in || '--:--'} - ${record.clock_out || '--:--'}
                        </div>
                    </div>
                    <div class="ez-attendance-status ez-status-${statusClass}">
                        ${statusLabel}
                    </div>
                </div>
            `;

            $container.append(html);
        });

        // アイテムクリックで詳細表示
        $('.ez-attendance-item').on('click', function() {
            const date = $(this).data('date');
            showAttendanceDetail(date);
        });
    }

    // ===============================================
    // プロフィール編集
    // ===============================================
    function updateProfile(e) {
        e.preventDefault();

        const $form = $(this);
        const formData = new FormData(this);
        formData.append('action', 'ezcraft_update_profile');
        formData.append('nonce', EZCraftPublic.nonce);
        formData.append('employee_id', EZCraftPublic.employee_id);

        const $submitBtn = $form.find('button[type="submit"]');
        $submitBtn.prop('disabled', true).html('<span class="ez-spinner"></span> 更新中...');

        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    if (response.data.requires_approval) {
                        showToast('変更申請を送信しました。管理者の承認をお待ちください。', 'info');
                    } else {
                        showToast('プロフィールを更新しました', 'success');
                    }
                } else {
                    showToast(response.data.message || '更新に失敗しました', 'error');
                }
            },
            error: function() {
                showToast('通信エラーが発生しました', 'error');
            },
            complete: function() {
                $submitBtn.prop('disabled', false).html('更新');
            }
        });
    }

    // ===============================================
    // リアルタイム時計
    // ===============================================
    function initializeClock() {
        function updateClock() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');

            $('.ez-current-time').text(`${hours}:${minutes}:${seconds}`);

            // 日付表示
            const options = { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric', 
                weekday: 'long' 
            };
            const dateStr = now.toLocaleDateString('ja-JP', options);
            $('.ez-current-date').text(dateStr);
        }

        updateClock();
        EZCraftPublic.clockTimer = setInterval(updateClock, 1000);
    }

    // ===============================================
    // Pull to Refresh
    // ===============================================
    function setupPullToRefresh() {
        let isPulling = false;
        let startY = 0;

        $(document).on('touchstart', function(e) {
            if ($(window).scrollTop() === 0) {
                startY = e.originalEvent.touches[0].clientY;
                isPulling = true;
            }
        });

        $(document).on('touchmove', function(e) {
            if (!isPulling) return;

            const currentY = e.originalEvent.touches[0].clientY;
            const pullDistance = currentY - startY;

            if (pullDistance > 0 && pullDistance < EZCraftPublic.pullToRefreshThreshold * 2) {
                e.preventDefault();
                
                const $refreshIndicator = $('.ez-pull-to-refresh');
                $refreshIndicator.css('transform', `translateY(${Math.min(pullDistance, EZCraftPublic.pullToRefreshThreshold)}px)`);

                if (pullDistance > EZCraftPublic.pullToRefreshThreshold) {
                    $refreshIndicator.addClass('active');
                } else {
                    $refreshIndicator.removeClass('active');
                }
            }
        });

        $(document).on('touchend', function() {
            if (!isPulling) return;

            const $refreshIndicator = $('.ez-pull-to-refresh');
            
            if ($refreshIndicator.hasClass('active')) {
                refreshCurrentPage();
            }

            $refreshIndicator.css('transform', '').removeClass('active');
            isPulling = false;
        });
    }

    // ===============================================
    // スワイプジェスチャー
    // ===============================================
    function setupSwipeGestures() {
        let touchStartX = 0;
        let touchEndX = 0;

        $(document).on('touchstart', function(e) {
            touchStartX = e.originalEvent.touches[0].clientX;
        });

        $(document).on('touchend', function(e) {
            touchEndX = e.originalEvent.changedTouches[0].clientX;
            handleSwipe();
        });

        function handleSwipe() {
            const swipeThreshold = 75;
            const diff = touchStartX - touchEndX;

            if (Math.abs(diff) > swipeThreshold) {
                if (diff > 0) {
                    // 左スワイプ
                    navigateNext();
                } else {
                    // 右スワイプ
                    navigatePrevious();
                }
            }
        }
    }

    // ===============================================
    // ページナビゲーション
    // ===============================================
    function navigateToPage(page) {
        // ページ遷移アニメーション
        $('.ez-page').fadeOut(200, function() {
            $('.ez-page').removeClass('active');
            $(`#page-${page}`).addClass('active').fadeIn(200);
        });

        // ナビゲーションの更新
        $('.ez-nav-link').removeClass('active');
        $(`.ez-nav-link[data-page="${page}"]`).addClass('active');

        // ページ別の初期化処理
        switch(page) {
            case 'dashboard':
                loadDashboardData();
                break;
            case 'timecard':
                loadTodayTimecard();
                break;
            case 'report':
                loadReportForm();
                break;
            case 'attendance':
                const now = new Date();
                loadAttendanceHistory(now.getFullYear(), now.getMonth() + 1);
                break;
            case 'profile':
                loadProfileData();
                break;
        }
    }

    function navigateNext() {
        const pages = ['dashboard', 'timecard', 'report', 'attendance', 'profile'];
        const currentPage = $('.ez-page.active').data('page');
        const currentIndex = pages.indexOf(currentPage);
        
        if (currentIndex < pages.length - 1) {
            navigateToPage(pages[currentIndex + 1]);
        }
    }

    function navigatePrevious() {
        const pages = ['dashboard', 'timecard', 'report', 'attendance', 'profile'];
        const currentPage = $('.ez-page.active').data('page');
        const currentIndex = pages.indexOf(currentPage);
        
        if (currentIndex > 0) {
            navigateToPage(pages[currentIndex - 1]);
        }
    }

    // ===============================================
    // データ読み込み関数
    // ===============================================
    function loadDashboardData() {
        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_get_employee_dashboard',
                nonce: EZCraftPublic.nonce,
                employee_id: EZCraftPublic.employee_id
            },
            success: function(response) {
                if (response.success) {
                    updateDashboard(response.data);
                }
            }
        });
    }

    function loadTodayTimecard() {
        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_get_today_timecard',
                nonce: EZCraftPublic.nonce,
                employee_id: EZCraftPublic.employee_id
            },
            success: function(response) {
                if (response.success) {
                    updatePunchButtons(response.data.status);
                    updateTodayRecord(response.data.record);
                }
            }
        });
    }

    function loadReportForm() {
        // 今日の日付を設定
        const today = new Date().toLocaleDateString('ja-JP');
        $('#report-date').text(today);
    }

    function loadProfileData() {
        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_get_employee_profile',
                nonce: EZCraftPublic.nonce,
                employee_id: EZCraftPublic.employee_id
            },
            success: function(response) {
                if (response.success) {
                    fillProfileForm(response.data);
                }
            }
        });
    }

    // ===============================================
    // UI更新関数
    // ===============================================
    function updateDashboard(data) {
        $('#work-days-month').text(data.workDaysMonth);
        $('#work-hours-month').text(data.workHoursMonth);
        $('#reports-submitted').text(data.reportsSubmitted);
        
        // 最近の勤怠状況
        if (data.recentAttendance) {
            displayRecentAttendance(data.recentAttendance);
        }
    }

    function updatePunchButtons(status) {
        if (status === 'not_clocked_in') {
            $('#btn-clock-in').prop('disabled', false).show();
            $('#btn-clock-out').prop('disabled', true).hide();
            $('#btn-break-start').prop('disabled', true).hide();
        } else if (status === 'clocked_in') {
            $('#btn-clock-in').prop('disabled', true).hide();
            $('#btn-clock-out').prop('disabled', false).show();
            $('#btn-break-start').prop('disabled', false).show();
        } else if (status === 'clocked_out') {
            $('#btn-clock-in').prop('disabled', true).hide();
            $('#btn-clock-out').prop('disabled', true).hide();
            $('#btn-break-start').prop('disabled', true).hide();
        }
    }

    function updateTodayRecord(record) {
        if (record) {
            $('#today-clock-in').text(record.clock_in || '--:--');
            $('#today-clock-out').text(record.clock_out || '--:--');
            $('#today-break-time').text(record.break_time || '0分');
        }
    }

    function fillProfileForm(data) {
        $('#profile-name').val(data.name);
        $('#profile-phone').val(data.phone);
        $('#profile-address').val(data.address);
        $('#profile-birthdate').val(data.birthdate);
        $('#profile-employee-code').text(data.employee_code);
        
        // アバター
        const initials = data.name ? data.name.charAt(0) : '?';
        $('.ez-profile-avatar').text(initials);
        $('.ez-profile-name').text(data.name);
        $('.ez-profile-code').text(data.employee_code);
    }

    // ===============================================
    // 通知システム
    // ===============================================
    function checkNotifications() {
        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_check_notifications',
                nonce: EZCraftPublic.nonce,
                employee_id: EZCraftPublic.employee_id
            },
            success: function(response) {
                if (response.success && response.data.notifications.length > 0) {
                    displayNotifications(response.data.notifications);
                }
            }
        });

        // 定期的にチェック（5分ごと）
        setInterval(checkNotifications, 300000);
    }

    function displayNotifications(notifications) {
        notifications.forEach(function(notification) {
            showNotification(notification.title, notification.message, notification.type);
        });
    }

    function showNotification(title, message, type) {
        // ブラウザ通知対応
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification(title, {
                body: message,
                icon: '/icon-192.png',
                badge: '/badge-72.png'
            });
        }

        // アプリ内通知
        showToast(message, type);
    }

    // ===============================================
    // オフライン対応
    // ===============================================
    function saveOfflinePunch(type, timestamp) {
        const offlineData = JSON.parse(localStorage.getItem('ezcraft_offline_punches') || '[]');
        offlineData.push({
            employee_id: EZCraftPublic.employee_id,
            type: type,
            timestamp: timestamp,
            synced: false
        });
        localStorage.setItem('ezcraft_offline_punches', JSON.stringify(offlineData));
    }

    function syncOfflineData() {
        const offlineData = JSON.parse(localStorage.getItem('ezcraft_offline_punches') || '[]');
        
        if (offlineData.length === 0) return;

        const unsyncedData = offlineData.filter(item => !item.synced);
        
        if (unsyncedData.length === 0) return;

        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_sync_offline_data',
                nonce: EZCraftPublic.nonce,
                data: unsyncedData
            },
            success: function(response) {
                if (response.success) {
                    // 同期済みにマーク
                    offlineData.forEach(function(item) {
                        item.synced = true;
                    });
                    localStorage.setItem('ezcraft_offline_punches', JSON.stringify(offlineData));
                    
                    showToast('オフラインデータを同期しました', 'success');
                }
            }
        });
    }

    // ===============================================
    // ユーティリティ関数
    // ===============================================
    function showToast(message, type) {
        type = type || 'info';
        
        const toastHtml = `
            <div class="ez-toast ez-toast-${type}">
                <span class="ez-toast-icon">
                    <i class="fas fa-${getToastIcon(type)}"></i>
                </span>
                <span class="ez-toast-message">${message}</span>
            </div>
        `;

        $('body').append(toastHtml);

        const $toast = $('.ez-toast').last();
        
        setTimeout(function() {
            $toast.addClass('show');
        }, 100);

        setTimeout(function() {
            $toast.removeClass('show');
            setTimeout(function() {
                $toast.remove();
            }, 300);
        }, 3000);
    }

    function getToastIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        return icons[type] || icons.info;
    }

    function showLoading() {
        const loadingHtml = `
            <div class="ez-loading">
                <div class="ez-spinner"></div>
            </div>
        `;
        $('#attendance-list').html(loadingHtml);
    }

    function hideLoading() {
        $('.ez-loading').remove();
    }

    function showCompletionAnimation() {
        const animationHtml = `
            <div class="completion-animation">
                <div class="checkmark">
                    <i class="fas fa-check"></i>
                </div>
            </div>
        `;

        $('body').append(animationHtml);

        setTimeout(function() {
            $('.completion-animation').fadeOut(500, function() {
                $(this).remove();
            });
        }, 1500);
    }

    function formatDate(dateStr) {
        const date = new Date(dateStr);
        const options = { month: 'short', day: 'numeric', weekday: 'short' };
        return date.toLocaleDateString('ja-JP', options);
    }

    function formatDateTime(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');
        const seconds = String(date.getSeconds()).padStart(2, '0');
        
        return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
    }

    function getStatusClass(status) {
        const classes = {
            present: 'present',
            late: 'late',
            early_leave: 'early',
            absence: 'absence',
            paid_leave: 'leave'
        };
        return classes[status] || 'present';
    }

    function getStatusLabel(status) {
        const labels = {
            present: '出勤',
            late: '遅刻',
            early_leave: '早退',
            absence: '欠勤',
            paid_leave: '有給'
        };
        return labels[status] || '出勤';
    }

    function changeMonth(direction) {
        const $monthDisplay = $('#month-display');
        const currentMonth = $monthDisplay.data('month');
        const currentYear = $monthDisplay.data('year');
        
        let newMonth = currentMonth + direction;
        let newYear = currentYear;
        
        if (newMonth > 12) {
            newMonth = 1;
            newYear++;
        } else if (newMonth < 1) {
            newMonth = 12;
            newYear--;
        }
        
        $monthDisplay.data('month', newMonth);
        $monthDisplay.data('year', newYear);
        $monthDisplay.text(`${newYear}年${newMonth}月`);
        
        loadAttendanceHistory(newYear, newMonth);
    }

    function setViewportHeight() {
        const vh = window.innerHeight * 0.01;
        document.documentElement.style.setProperty('--vh', `${vh}px`);
    }

    function checkLoginStatus() {
        if (!EZCraftPublic.employee_id && window.location.pathname !== '/attendance/login') {
            window.location.href = '/attendance/login';
        }
    }

    function refreshCurrentPage() {
        const currentPage = $('.ez-page.active').data('page');
        navigateToPage(currentPage);
        showToast('更新しました', 'success');
    }

    function showAttendanceDetail(date) {
        $.ajax({
            url: EZCraftPublic.ajax_url,
            type: 'POST',
            data: {
                action: 'ezcraft_get_attendance_detail',
                nonce: EZCraftPublic.nonce,
                employee_id: EZCraftPublic.employee_id,
                date: date
            },
            success: function(response) {
                if (response.success) {
                    showDetailModal(response.data);
                }
            }
        });
    }

    function showDetailModal(data) {
        const modalHtml = `
            <div class="ez-modal-overlay">
                <div class="ez-modal">
                    <div class="ez-modal-handle"></div>
                    <div class="ez-modal-header">
                        <h3 class="ez-modal-title">${data.date}</h3>
                        <button class="ez-modal-close">&times;</button>
                    </div>
                    <div class="ez-modal-body">
                        <div class="detail-item">
                            <label>出勤時刻:</label>
                            <span>${data.clock_in || '--:--'}</span>
                        </div>
                        <div class="detail-item">
                            <label>退勤時刻:</label>
                            <span>${data.clock_out || '--:--'}</span>
                        </div>
                        <div class="detail-item">
                            <label>休憩時間:</label>
                            <span>${data.break_time || '0'}分</span>
                        </div>
                        <div class="detail-item">
                            <label>勤務時間:</label>
                            <span>${data.work_hours || '0'}時間</span>
                        </div>
                        <div class="detail-item">
                            <label>備考:</label>
                            <span>${data.notes || 'なし'}</span>
                        </div>
                    </div>
                </div>
            </div>
        `;

        $('body').append(modalHtml);
        $('.ez-modal-overlay').fadeIn(300);

        // モーダルを閉じる
        $('.ez-modal-close, .ez-modal-overlay').on('click', function(e) {
            if (e.target === this) {
                $('.ez-modal-overlay').fadeOut(300, function() {
                    $(this).remove();
                });
            }
        });
    }

    function updateBreakTime(breakTime) {
        $('#current-break-time').text(breakTime + '分');
    }

    function displayRecentAttendance(data) {
        const $container = $('#recent-attendance');
        $container.empty();

        data.forEach(function(item) {
            const html = `
                <div class="recent-item">
                    <div class="recent-date">${item.date}</div>
                    <div class="recent-status ${item.status}">${item.status_label}</div>
                </div>
            `;
            $container.append(html);
        });
    }

    // PWA対応
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }

})(jQuery);