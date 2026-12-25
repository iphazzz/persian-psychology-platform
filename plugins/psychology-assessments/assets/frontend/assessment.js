/* Assessment autosave and interaction */
(function () {
    'use strict';

    var config = window.PSY_Assessments;
    if (!config || !config.restUrl || !config.nonce || !window.fetch || !window.FormData) {
        return;
    }

    var form = document.querySelector('[data-psy-answer-form]');
    if (!form) {
        return;
    }

    var statusEl = document.querySelector('[data-psy-save-status]');
    var session = form.querySelector('input[name="session"]');
    var indexInput = form.querySelector('input[name="index"]');
    var questionId = form.getAttribute('data-question-id');
    var answerType = form.getAttribute('data-answer-type');
    var timer = null;
    var lastPayload = '';
    var submitting = false;
    var dirty = false;

    function setStatus(state, message) {
        if (!statusEl) {
            return;
        }
        statusEl.setAttribute('data-state', state);
        statusEl.textContent = message;
    }

    function collectPayload() {
        var data = {
            question_id: parseInt(questionId, 10) || 0
        };

        if (answerType === 'choice') {
            var checked = form.querySelector('input[name="option_id"]:checked');
            data.option_id = checked ? parseInt(checked.value, 10) || 0 : 0;
        } else {
            var field = form.querySelector('[name="answer_text"]');
            data.answer_text = field ? field.value : '';
        }
        return data;
    }

    function sendNow(force) {
        if (submitting || !session || !session.value || !questionId) {
            return;
        }
        if (!navigator.onLine) {
            setStatus('error', config.strings.offline);
            return;
        }

        var payload = collectPayload();
        var serialized = JSON.stringify(payload);
        if (!force && serialized === lastPayload) {
            return;
        }
        lastPayload = serialized;
        setStatus('saving', config.strings.saving);

        fetch(config.restUrl + 'sessions/' + encodeURIComponent(session.value) + '/answers', {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': config.nonce
            },
            body: serialized
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('save_failed');
            }
            return response.json();
        }).then(function () {
            if (JSON.stringify(collectPayload()) === serialized) {
                dirty = false;
            }
            setStatus('saved', config.strings.saved);
        }).catch(function () {
            lastPayload = '';
            dirty = true;
            setStatus('error', config.strings.error);
        });
    }

    function schedule(delay, force) {
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
            sendNow(force);
        }, delay);
    }

    form.addEventListener('change', function (event) {
        if (answerType === 'choice' && event.target && event.target.name === 'option_id') {
            dirty = true;
            schedule(200, true);
        }
    });

    form.addEventListener('input', function (event) {
        if (answerType === 'text' && event.target && event.target.name === 'answer_text') {
            dirty = true;
            schedule(900, false);
        }
    });

    form.addEventListener('submit', function (event) {
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        dirty = false;
        window.clearTimeout(timer);
        // The normal POST saves the same answer and moves the step. Reset the
        // guard if the browser restores this page from bfcache.
        var button = event.submitter;
        if (button && button.value === 'prev') {
            // A previous request posts the currently selected answer as well.
        }
        if (indexInput) {
            form.setAttribute('data-submitting-index', indexInput.value || '');
        }
    });

    window.addEventListener('offline', function () {
        setStatus('error', config.strings.offline);
    });

    window.addEventListener('pageshow', function () {
        submitting = false;
    });

    window.addEventListener('beforeunload', function (event) {
        if (dirty) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
})();
