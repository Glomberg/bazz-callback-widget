(function ($) {
    'use strict';

    var config = window.bazzTelegram || {};
    var pollTimer = null;
    var pollCount = 0;
    var MAX_POLLS = 200;
    var $keyField = null;

    function setMessage(text) {
        $('#bazz-telegram-message').text(text || '');
    }

    function string(key) {
        return config.strings && config.strings[key] ? config.strings[key] : '';
    }

    function stopPolling() {
        if (pollTimer) {
            window.clearTimeout(pollTimer);
            pollTimer = null;
        }
    }

    function scheduleNextPoll() {
        if (pollCount >= MAX_POLLS) {
            setMessage(string('waitTimeout'));
            return;
        }

        pollTimer = window.setTimeout(pollStatus, 3000);
    }

    function pollStatus() {
        pollTimer = null;
        pollCount++;

        $.post(config.ajaxUrl, {
            action: 'bazz_telegram_status',
            nonce: config.nonce
        }).done(function (response) {
            if (!response || !response.success) {
                scheduleNextPoll();
                return;
            }

            var data = response.data || {};

            if (data.status === 'pending') {
                scheduleNextPoll();
                return;
            }

            // Connected or cancelled: reload to render the server's state.
            stopPolling();
            window.location.reload();
        }).fail(function () {
            scheduleNextPoll();
        });
    }

    function startPolling() {
        stopPolling();
        pollCount = 0;
        pollStatus();
    }

    $(function () {
        if (!config.ajaxUrl || !$('#bazz-telegram-status').length) {
            return;
        }

        $keyField = $('#bazz-telegram-key');
        var $button = $('#bazz-connect-telegram');
        var $disconnect = $('#bazz-disconnect-telegram');

        $button.on('click', function () {
            if ($button.prop('disabled')) {
                return;
            }

            if ($keyField.length && String($keyField.val() || '').trim() !== '') {
                setMessage(string('saveKeyFirst'));
                return;
            }

            stopPolling();
            $button.prop('disabled', true);
            setMessage(string('sending'));

            $.post(config.ajaxUrl, {
                action: 'bazz_connect_telegram',
                nonce: config.nonce
            }).done(function (response) {
                if (!response || !response.success) {
                    var message = response && response.data && response.data.message
                        ? response.data.message
                        : string('connectFailed');

                    setMessage('❌ ' + message);
                    return;
                }

                // Reload so the pending state (link, buttons, polling) comes from the server.
                window.location.reload();
            }).fail(function () {
                setMessage('❌ ' + string('connectFailedRetry'));
            }).always(function () {
                $button.prop('disabled', false);
            });
        });

        $disconnect.on('click', function () {
            if ($disconnect.prop('disabled')) {
                return;
            }

            if (!window.confirm(string('disconnectConfirm'))) {
                return;
            }

            $disconnect.prop('disabled', true);
            setMessage(string('disconnecting'));

            $.post(config.ajaxUrl, {
                action: 'bazz_disconnect_telegram',
                nonce: config.nonce
            }).done(function (response) {
                if (!response || !response.success) {
                    var message = response && response.data && response.data.message
                        ? response.data.message
                        : string('disconnectFailed');

                    setMessage('❌ ' + message);
                    return;
                }

                window.location.reload();
            }).fail(function () {
                setMessage('❌ ' + string('disconnectFailedRetry'));
            }).always(function () {
                $disconnect.prop('disabled', false);
            });
        });

        if (config.status === 'pending') {
            startPolling();
        }
    });
})(jQuery);
