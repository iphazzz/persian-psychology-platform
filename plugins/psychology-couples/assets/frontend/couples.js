/* Couples copy-link control and confirmation prompts */
(function () {
    'use strict';

    var config = window.PSY_Couples || {};

    function fallbackCopy(text) {
        var area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        var ok = false;
        try {
            ok = document.execCommand('copy');
        } catch (e) {
            ok = false;
        }
        document.body.removeChild(area);
        return ok;
    }

    function setStatus(container, message) {
        var status = container ? container.parentElement.querySelector('.psy-copy-status') : null;
        if (status) {
            status.textContent = message;
        }
    }

    document.addEventListener('click', function (event) {
        var shareButton = event.target.closest('[data-psy-share]');
        if (shareButton) {
            event.preventDefault();
            var shareUrl = shareButton.getAttribute('data-psy-share') || '';
            if (!shareUrl) {
                return;
            }
            var shareText = config.shareCopied || 'لینک کپی شد.';
            if (navigator.share) {
                navigator.share({ title: config.shareTitle || 'دعوت به آزمون مشترک', url: shareUrl }).then(function () {
                    setStatus(shareButton, '');
                }).catch(function (error) {
                    if (error && error.name === 'AbortError') {
                        return;
                    }
                    fallbackShare(shareButton, shareUrl, shareText);
                });
            } else {
                fallbackShare(shareButton, shareUrl, shareText);
            }
            return;
        }

        var copyButton = event.target.closest('[data-psy-copy]');
        if (!copyButton) {
            return;
        }
        event.preventDefault();
        var url = copyButton.getAttribute('data-psy-copy') || '';
        if (!url) {
            return;
        }
        var original = copyButton.textContent;
        function done(ok) {
            setStatus(copyButton, ok ? (config.copied || 'کپی شد') : (config.copyFailed || 'کپی ممکن نشد'));
            if (ok) {
                copyButton.textContent = config.copied || 'کپی شد';
                window.setTimeout(function () {
                    copyButton.textContent = original;
                }, 2200);
            }
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function () {
                done(true);
            }).catch(function () {
                done(fallbackCopy(url));
            });
        } else {
            done(fallbackCopy(url));
        }
    }, true);

    function fallbackShare(button, url, message) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function () {
                setStatus(button, message);
            }).catch(function () {
                setStatus(button, fallbackCopy(url) ? message : (config.copyFailed || 'کپی ممکن نشد'));
            });
        } else {
            setStatus(button, fallbackCopy(url) ? message : (config.copyFailed || 'کپی ممکن نشد'));
        }
    }
})();