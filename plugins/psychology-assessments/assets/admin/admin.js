/* Platform admin repeaters and assignment builder interactions */
(function () {
    'use strict';

    function syncQuestion(row) {
        if (!row) {
            return;
        }
        var select = row.querySelector('[data-psy-question-type]');
        var wrap = row.querySelector('[data-psy-options-wrap]');
        if (!select || !wrap) {
            return;
        }
        var choice = select.value === 'single_choice' || select.value === 'likert';
        wrap.hidden = !choice;
    }

    function initQuestionRows(root) {
        (root || document).querySelectorAll('[data-psy-question]').forEach(syncQuestion);
    }

    function addRow(button) {
        var name = button.getAttribute('data-psy-add-row');
        var repeater = button.closest('[data-psy-repeater]');
        if (!repeater || !name) {
            return;
        }
        var rows = repeater.querySelector('[data-psy-rows]');
        var template = repeater.querySelector(':scope > template[data-psy-template="' + name + '-row"]');
        if (!template && repeater.parentElement) {
            template = repeater.parentElement.querySelector(':scope > template[data-psy-template="' + name + '-row"]');
        }
        if (!rows || !template) {
            return;
        }

        var index = parseInt(repeater.getAttribute('data-next-index'), 10);
        if (isNaN(index)) {
            index = rows.querySelectorAll(':scope > .psy-repeater__row').length;
        }
        var placeholder = repeater.getAttribute('data-placeholder') || '__INDEX__';
        var html = template.innerHTML.replace(new RegExp(placeholder, 'g'), String(index));

        var holder = document.createElement('div');
        holder.innerHTML = html.trim();
        var row = holder.firstElementChild;
        if (!row) {
            return;
        }
        rows.appendChild(row);
        repeater.setAttribute('data-next-index', String(index + 1));

        if (row.hasAttribute('data-psy-question') || row.querySelector('[data-psy-question-type]')) {
            syncQuestion(row);
        }
        var focusable = row.querySelector('input:not([type="hidden"]), textarea, select');
        if (focusable) {
            focusable.focus({ preventScroll: false });
        }
    }

    function removeRow(button) {
        var row = button.closest('.psy-repeater__row');
        var repeater = button.closest('[data-psy-repeater]');
        if (!row || !repeater) {
            return;
        }
        var rows = repeater.querySelector('[data-psy-rows]');
        var minimum = parseInt(repeater.getAttribute('data-min') || '0', 10);
        if (!rows) {
            return;
        }
        var count = rows.querySelectorAll(':scope > .psy-repeater__row').length;
        if (count <= minimum) {
            window.alert('حداقل ' + minimum + ' مورد برای این بخش لازم است.');
            return;
        }
        row.remove();
    }

    function moveRow(button, direction) {
        var row = button.closest('.psy-repeater__row');
        if (!row || !row.parentElement) {
            return;
        }
        if (direction < 0 && row.previousElementSibling) {
            row.parentElement.insertBefore(row, row.previousElementSibling);
            button.focus();
        } else if (direction > 0 && row.nextElementSibling) {
            row.parentElement.insertBefore(row.nextElementSibling, row);
            button.focus();
        }
    }

    document.addEventListener('click', function (event) {
        var confirmEl = event.target.closest('[data-confirm]');
        if (confirmEl && !window.confirm(confirmEl.getAttribute('data-confirm'))) {
            event.preventDefault();
            event.stopPropagation();
            event.stopImmediatePropagation();
            return;
        }

        var add = event.target.closest('[data-psy-add-row]');
        if (add) {
            event.preventDefault();
            addRow(add);
            return;
        }

        var remove = event.target.closest('.psy-remove-row');
        if (remove) {
            event.preventDefault();
            removeRow(remove);
            return;
        }

        var up = event.target.closest('.psy-move-up');
        if (up) {
            event.preventDefault();
            moveRow(up, -1);
            return;
        }

        var down = event.target.closest('.psy-move-down');
        if (down) {
            event.preventDefault();
            moveRow(down, 1);
        }
    }, true);

    document.addEventListener('change', function (event) {
        if (event.target && event.target.matches('[data-psy-question-type]')) {
            syncQuestion(event.target.closest('[data-psy-question]'));
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initQuestionRows(document);
        });
    } else {
        initQuestionRows(document);
    }
})();
