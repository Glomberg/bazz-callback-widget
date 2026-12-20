(function ($) {
    'use strict';

    var config = window.bazzTelegram || {};
    var pollTimer = null;
    var pollCount = 0;
    var MAX_POLLS = 200;

    function setStatus(text) {
        $('#bazz-telegram-status').text(text || '');
    }

    function setLink(url) {
        var $wrap = $('#bazz-telegram-link-wrap');
        var $link = $('#bazz-telegram-link');

        if (url) {
            $link.attr('href', url).text(url);
            $wrap.show();
        } else {
            $link.attr('href', '#').text('');
            $wrap.hide();
        }
    }

    function isTelegramUrl(url) {
        return typeof url === 'string' && !!config.expectedUrl && url === config.expectedUrl;
    }

    function stopPolling() {
        if (pollTimer) {
            window.clearTimeout(pollTimer);
            pollTimer = null;
        }
    }

    function scheduleNextPoll() {
        if (pollCount >= MAX_POLLS) {
            setStatus('Could not wait for confirmation. Reload the page or try again.');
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

            if (data.connected || data.status === 'connected') {
                stopPolling();
                setLink('');
                setStatus('✅ Connected');
                return;
            }

            if (data.status === 'pending') {
                setLink(isTelegramUrl(data.connect_url) ? data.connect_url : '');
                setStatus('Waiting for confirmation…');
                scheduleNextPoll();
                return;
            }

            stopPolling();
            setStatus('');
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
        if (!config.ajaxUrl) {
            return;
        }

        var $button = $('#bazz-connect-telegram');

        $button.on('click', function () {
            if ($button.prop('disabled')) {
                return;
            }

            stopPolling();
            setLink('');
            $button.prop('disabled', true);
            setStatus('Sending request…');

            $.post(config.ajaxUrl, {
                action: 'bazz_connect_telegram',
                nonce: config.nonce
            }).done(function (response) {
                if (!response || !response.success) {
                    var message = response && response.data && response.data.message
                        ? response.data.message
                        : 'Failed to connect Telegram.';

                    setStatus('❌ ' + message);
                    return;
                }

                var data = response.data || {};
                var connectUrl = data.connect_url || '';

                if (!isTelegramUrl(connectUrl)) {
                    setStatus('❌ Failed to get a valid Telegram connection link.');
                    return;
                }

                setLink(connectUrl);
                setStatus('Waiting for confirmation…');
                startPolling();
            }).fail(function () {
                setStatus('❌ Failed to connect Telegram. Please try again.');
            }).always(function () {
                $button.prop('disabled', false);
            });
        });

        if (config.status === 'pending') {
            if (isTelegramUrl(config.connectUrl)) {
                setLink(config.connectUrl);
            }
            setStatus('Waiting for confirmation…');
            startPolling();
        } else if (config.status === 'connected') {
            setLink('');
            setStatus('✅ Connected');
        }
    });
})(jQuery);
