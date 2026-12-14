// Shared interface helpers, loaded on every page (customer site, staff
// area, login pages). Each part is based on a usability principle:
//
//  1. Confirm dialog   - figure-ground and error prevention: the page behind
//                        is dimmed so the question stands out, and the buttons
//                        say what will happen ("Cancel Order" / "Go back")
//                        instead of "OK" / "Cancel".
//  2. Busy buttons     - feedback and error prevention: a pressed button shows
//                        a spinner and cannot be pressed twice.
//  3. First error      - error recovery: after a form comes back with errors,
//                        the cursor goes to the first wrong field.
//  4. Display options  - accessibility: larger text, high contrast and easier
//                        reading, remembered on this device.
//  5. Listen           - accessibility: reads text aloud with the device's voice.
//  6. Staff timeout    - accessibility (time limits): a warning two minutes
//                        before the automatic logout, with "Stay logged in".
//  7. Message notices  - the one-time "saved" / "error" message closes by
//                        itself, pauses while you point at it, and has an X.
//  11. Tabs           - the product page's "Specifications & Size",
//                        "Description" and "Reviews" (arrow keys move).
//
// Everything still works without JavaScript; the server checks everything.

document.addEventListener('DOMContentLoaded', function () {

    // Keep wide tables keyboard-scrollable without adding tab stops to tables that fit.
    const tableRegions = document.querySelectorAll('.table-wrap');
    if ('ResizeObserver' in window && tableRegions.length) {
        const observer = new ResizeObserver(entries => {
            for (const entry of entries) {
                const region = entry.target.closest('.table-wrap');
                if (region.scrollWidth > region.clientWidth + 1) {
                    region.tabIndex = 0;
                    region.setAttribute('role', 'region');
                    if (!region.hasAttribute('aria-label') && !region.hasAttribute('aria-labelledby')) {
                        region.setAttribute('aria-label', 'Scrollable table');
                    }
                } else {
                    region.removeAttribute('tabindex');
                    region.removeAttribute('role');
                }
            }
        });
        for (const region of tableRegions) {
            observer.observe(region);
            const table = region.querySelector(':scope > table');
            if (table) observer.observe(table);
        }
    }

    // =================================================================
    // 1. Confirm dialog
    // =================================================================
    // Any form with data-confirm="Question?" asks before it is sent.
    // The "yes" button repeats the words on the form's own button
    // (e.g. "Delete"), or data-confirm-yes if the form sets one.
    var dialog = null;

    function buildDialog() {
        dialog = document.createElement('dialog');
        dialog.className = 'confirm-dialog';
        dialog.setAttribute('aria-labelledby', 'confirm-title');
        dialog.innerHTML =
            '<form method="dialog">' +
            '  <h2 id="confirm-title" class="confirm-title">Are you sure?</h2>' +
            '  <p class="confirm-message"></p>' +
            '  <div class="confirm-buttons">' +
            '    <button value="no" class="btn confirm-no">Go back</button>' +
            '    <button value="yes" class="btn btn-primary confirm-yes">Yes</button>' +
            '  </div>' +
            '</form>';
        document.body.appendChild(dialog);
    }

    function askFirst(form, submitter) {
        if (!dialog) {
            buildDialog();
        }
        var yes = dialog.querySelector('.confirm-yes');
        var buttonText = submitter ? submitter.textContent.trim() : '';

        dialog.querySelector('.confirm-message').textContent = form.dataset.confirm;
        yes.textContent = form.dataset.confirmYes || buttonText || 'Yes';

        // Deleting or cancelling looks dangerous (red), everything else normal
        var isDanger = (submitter && /danger/.test(submitter.className)) || form.dataset.danger === '1';
        yes.className = 'btn confirm-yes ' + (isDanger ? 'btn-danger btn-danger-site' : 'btn-primary');

        dialog.returnValue = '';
        dialog.showModal();
        // The safe choice has the focus, so pressing Enter by accident does nothing harmful
        dialog.querySelector('.confirm-no').focus();

        dialog.addEventListener('close', function onClose() {
            dialog.removeEventListener('close', onClose);
            if (dialog.returnValue === 'yes') {
                form.dataset.confirmed = '1';
                // requestSubmit keeps the value of the button that was pressed
                if (submitter) {
                    form.requestSubmit(submitter);
                } else {
                    form.requestSubmit();
                }
            }
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.dataset.confirm || form.dataset.confirmed === '1') {
            return;
        }
        if (typeof HTMLDialogElement === 'undefined') {
            // A very old browser: fall back to the plain question box
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
            return;
        }
        event.preventDefault();
        askFirst(form, event.submitter);
    }, true); // "true" so this runs before the busy-button code below

    // =================================================================
    // 2. Busy buttons
    // =================================================================
    // When a POST form is sent, its button shows a spinner and is disabled
    // a moment later (after the browser has read the button's value), so
    // a double click cannot send the form twice.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (event.defaultPrevented || (form.method || '').toLowerCase() !== 'post' || form.target === '_blank') {
            return;
        }
        var button = event.submitter || form.querySelector('button[type="submit"], button:not([type])');
        if (!button) {
            return;
        }
        button.classList.add('is-busy');
        button.setAttribute('aria-busy', 'true');
        setTimeout(function () {
            button.disabled = true;
        }, 0);
    });

    // Coming back with the browser's Back button: wake the buttons up again
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            document.querySelectorAll('.is-busy').forEach(function (button) {
                button.classList.remove('is-busy');
                button.removeAttribute('aria-busy');
                button.disabled = false;
            });
            document.querySelectorAll('form[data-confirmed]').forEach(function (form) {
                delete form.dataset.confirmed;
            });
        }
    });

    // =================================================================
    // 3. First error
    // =================================================================
    // field_error() in core.php prints <p class="field-error" id="NAME-error">.
    // Link each message to its field (so screen readers read it out), mark
    // the field as invalid, and put the cursor in the first one.
    var firstField = null;

    document.querySelectorAll('.field-error[id$="-error"]').forEach(function (message) {
        var group = message.closest('.form-group, .settings-field, td, fieldset') || message.parentElement;
        var field = group ? group.querySelector('input:not([type="hidden"]), select, textarea') : null;
        if (!field) {
            return;
        }
        field.setAttribute('aria-invalid', 'true');
        field.classList.add('is-invalid');
        var describedBy = field.getAttribute('aria-describedby');
        field.setAttribute('aria-describedby', (describedBy ? describedBy + ' ' : '') + message.id);
        if (!firstField) {
            firstField = field;
        }
    });

    if (firstField) {
        firstField.focus({ preventScroll: true });
        firstField.scrollIntoView({ block: 'center' });
    }

    // =================================================================
    // 4. Display options (text size, high contrast, easier reading)
    // =================================================================
    var displayToggle = document.querySelector('.display-toggle');
    var displayPanel  = document.getElementById('display-panel');
    var root          = document.documentElement;

    function readDisplay() {
        try {
            return JSON.parse(localStorage.getItem('co_display') || '{}');
        } catch (e) {
            return {};
        }
    }

    function applyDisplay(d) {
        root.classList.toggle('text-lg', d.size === 1);
        root.classList.toggle('text-xl', d.size === 2);
        root.classList.toggle('high-contrast', !!d.contrast);
        root.classList.toggle('easy-read', !!d.reading);
        try {
            localStorage.setItem('co_display', JSON.stringify(d));
        } catch (e) { /* storage blocked: still works for this page */ }
    }

    function fillPanel(d) {
        displayPanel.querySelectorAll('input[name="display_size"]').forEach(function (radio) {
            radio.checked = Number(radio.value) === (d.size || 0);
        });
        displayPanel.querySelector('input[name="display_contrast"]').checked = !!d.contrast;
        displayPanel.querySelector('input[name="display_reading"]').checked = !!d.reading;
    }

    function setPanelOpen(open) {
        displayPanel.hidden = !open;
        displayToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            fillPanel(readDisplay());
            displayPanel.querySelector('input').focus();
        }
    }

    if (displayToggle && displayPanel) {
        displayToggle.addEventListener('click', function () {
            setPanelOpen(displayPanel.hidden);
        });

        displayPanel.addEventListener('change', function () {
            var checked = displayPanel.querySelector('input[name="display_size"]:checked');
            applyDisplay({
                size: checked ? Number(checked.value) : 0,
                contrast: displayPanel.querySelector('input[name="display_contrast"]').checked,
                reading: displayPanel.querySelector('input[name="display_reading"]').checked
            });
        });

        displayPanel.querySelector('.js-display-reset').addEventListener('click', function () {
            applyDisplay({});
            fillPanel({});
        });

        displayPanel.querySelector('.js-display-close').addEventListener('click', function () {
            setPanelOpen(false);
            displayToggle.focus();
        });

        // Escape closes the panel and puts the keyboard back on its button
        displayPanel.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setPanelOpen(false);
                displayToggle.focus();
            }
        });

        // "Open Display Options" buttons elsewhere (the Accessibility page)
        document.querySelectorAll('.js-open-display').forEach(function (button) {
            button.addEventListener('click', function () {
                setPanelOpen(true);
            });
        });
    }

    // =================================================================
    // 5. Listen: read text aloud
    // =================================================================
    var canSpeak = 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window;

    document.querySelectorAll('.js-listen').forEach(function (button) {
        if (!canSpeak) {
            return; // stays hidden
        }
        button.hidden = false;
        var label = button.querySelector('.listen-label');

        function stopped() {
            label.textContent = 'Listen';
            button.setAttribute('aria-pressed', 'false');
        }

        button.addEventListener('click', function () {
            if (window.speechSynthesis.speaking) {
                window.speechSynthesis.cancel();
                stopped();
                return;
            }
            var target = document.querySelector(button.dataset.listen);
            if (!target) {
                return;
            }
            // Read the text only, not the words on the Listen button itself
            var copy = target.cloneNode(true);
            copy.querySelectorAll('.js-listen').forEach(function (b) { b.remove(); });
            var speech = new SpeechSynthesisUtterance(copy.textContent.replace(/\s+/g, ' ').trim());
            speech.lang = 'en-GB';
            speech.rate = 0.95;
            speech.onend = stopped;
            speech.onerror = stopped;
            window.speechSynthesis.speak(speech);
            label.textContent = 'Stop';
            button.setAttribute('aria-pressed', 'true');
        });
    });

    if (canSpeak) {
        // Never keep talking after leaving the page
        window.addEventListener('pagehide', function () {
            window.speechSynthesis.cancel();
        });
    }

    // =================================================================
    // 6. Staff timeout warning
    // =================================================================
    // Staff are logged out after a set time with no activity (core.php).
    // Two minutes before that, a dialog offers to stay logged in, so a
    // half-filled form (like an eye exam) is not lost.
    var body = document.body;
    var sessionSeconds = Number(body.dataset.sessionSeconds || 0);

    if (sessionSeconds > 0 && typeof HTMLDialogElement !== 'undefined') {
        var warnBefore = 120;
        var warnTimer, endTimer, countdown;
        var warning = document.createElement('dialog');
        warning.className = 'confirm-dialog';
        warning.setAttribute('aria-labelledby', 'timeout-title');
        warning.setAttribute('aria-describedby', 'timeout-text');
        warning.innerHTML =
            '<h2 id="timeout-title" class="confirm-title">Are you still there?</h2>' +
            '<p id="timeout-text" class="confirm-message">For safety you will be logged out in <strong class="js-countdown">2:00</strong>. ' +
            'Anything you have not saved will be lost.</p>' +
            '<div class="confirm-buttons">' +
            '  <button type="button" class="btn btn-primary js-stay">Stay logged in</button>' +
            '</div>';
        body.appendChild(warning);

        var startTimers = function () {
            clearTimeout(warnTimer);
            clearTimeout(endTimer);
            clearInterval(countdown);
            warnTimer = setTimeout(showWarning, (sessionSeconds - warnBefore) * 1000);
            endTimer  = setTimeout(function () {
                window.location.href = body.dataset.loginUrl;
            }, sessionSeconds * 1000);
        };

        var showWarning = function () {
            var left = warnBefore;
            var counter = warning.querySelector('.js-countdown');
            counter.textContent = '2:00';
            countdown = setInterval(function () {
                left -= 1;
                counter.textContent = Math.floor(left / 60) + ':' + String(Math.max(left, 0) % 60).padStart(2, '0');
            }, 1000);
            warning.showModal();
            warning.querySelector('.js-stay').focus();
        };

        warning.querySelector('.js-stay').addEventListener('click', function () {
            var data = new FormData();
            data.append('csrf_token', body.dataset.csrf);
            fetch(body.dataset.keepaliveUrl, { method: 'POST', body: data, credentials: 'same-origin', redirect: 'manual' })
                .then(function (response) {
                    warning.close();
                    if (response.status === 204) {
                        startTimers();
                    } else {
                        window.location.href = body.dataset.loginUrl; // already logged out
                    }
                })
                .catch(function () {
                    warning.close();
                });
        });

        startTimers();
    }

    // =================================================================
    // 7. Message notices (views/layout/flash_toast.php)
    // =================================================================
    document.querySelectorAll('.toast[data-autohide]').forEach(function (toast) {
        var timeLeft = Number(toast.dataset.autohide);
        var started  = Date.now();
        var timer    = null;
        var bar      = toast.querySelector('.toast-timer');

        function close() {
            clearTimeout(timer);
            toast.classList.add('is-leaving');
            // Remove it after the slide-out animation (or at once if motion is reduced)
            setTimeout(function () {
                var region = toast.parentElement;
                toast.remove();
                if (region && !region.children.length) {
                    region.remove();
                }
            }, 180);   // the length of the slide-out animation
        }

        function run() {
            started = Date.now();
            timer = setTimeout(close, timeLeft);
            bar.style.animationDuration = Number(toast.dataset.autohide) + 'ms';
            bar.style.animationPlayState = 'running';
        }

        function pause() {
            clearTimeout(timer);
            timeLeft -= Date.now() - started;
            bar.style.animationPlayState = 'paused';
        }

        // Pointing at it, or tabbing to its X, gives more time to read it
        toast.addEventListener('mouseenter', pause);
        toast.addEventListener('mouseleave', run);
        toast.addEventListener('focusin', pause);
        toast.addEventListener('focusout', run);
        toast.querySelector('.toast-close').addEventListener('click', close);

        run();
    });

    // =================================================================
    // 8. "Copy link" on the share buttons (views/layout/share_buttons.php)
    // =================================================================
    document.querySelectorAll('.js-copy-link').forEach(function (button) {
        button.addEventListener('click', function () {
            var label = button.querySelector('.js-copy-label');
            var done = function () {
                label.textContent = 'Link copied';
                setTimeout(function () { label.textContent = 'Copy link'; }, 2500);
            };
            if (navigator.clipboard) {
                navigator.clipboard.writeText(button.dataset.url).then(done, function () { window.prompt('Copy this link:', button.dataset.url); });
            } else {
                window.prompt('Copy this link:', button.dataset.url);
            }
        });
    });

    // =================================================================
    // 9. Product photo gallery: a thumbnail shows its photo in the big frame
    // =================================================================
    document.querySelectorAll('.js-gallery').forEach(function (gallery) {
        var main = gallery.querySelector('.js-gallery-main');
        gallery.querySelectorAll('.gallery-thumb').forEach(function (thumb) {
            thumb.addEventListener('click', function (event) {
                event.preventDefault(); // without JavaScript the link simply opens the photo
                main.src = thumb.getAttribute('href');
                main.alt = thumb.dataset.alt;
                gallery.querySelectorAll('.gallery-thumb').forEach(function (t) {
                    t.classList.toggle('is-active', t === thumb);
                    t.toggleAttribute('aria-current', t === thumb);
                });
            });
        });
    });

    // =================================================================
    // 10. Colour picker (views/layout/colour_picker.php): picking a colour
    //     shows its name, its photo (or the main photo if it has none),
    //     and adds it to the "Add Prescription Lenses" link.
    //     Without JavaScript the colour is still sent with the form.
    // =================================================================
    document.querySelectorAll('.js-colour-picker').forEach(function (picker) {
        var nameText = picker.querySelector('.js-colour-name');
        var photo    = picker.dataset.imageTarget ? document.querySelector(picker.dataset.imageTarget) : null;

        picker.querySelectorAll('.colour-radio').forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (!radio.checked) {
                    return;
                }
                nameText.textContent = radio.dataset.name;

                if (photo) {
                    var src = radio.dataset.image || photo.dataset.defaultSrc;
                    if (src) {
                        photo.src = src;
                    }
                    if (picker.dataset.title) {
                        photo.alt = picker.dataset.title + ' in ' + radio.dataset.name;
                    }
                }

                document.querySelectorAll('.js-colour-link').forEach(function (link) {
                    link.href = link.dataset.baseHref + '&colour=' + encodeURIComponent(radio.value);
                });
            });
        });
    });

    // =================================================================
    // 11. Tabs (product page). Without JavaScript the panels are simply
    //     shown one after another. A link to a panel (#reviews, or a
    //     review form sending you back to #reviews) opens that tab.
    // =================================================================
    document.querySelectorAll('.js-tabs').forEach(function (box) {
        var list   = box.querySelector('[role="tablist"]');
        var tabs   = Array.prototype.slice.call(list.querySelectorAll('[role="tab"]'));
        var panels = tabs.map(function (tab) { return document.getElementById(tab.getAttribute('aria-controls')); });

        function show(index, moveFocus) {
            tabs.forEach(function (tab, i) {
                var on = i === index;
                tab.setAttribute('aria-selected', on ? 'true' : 'false');
                tab.tabIndex = on ? 0 : -1;
                tab.classList.toggle('is-active', on);
                panels[i].hidden = !on;
            });
            if (moveFocus) {
                tabs[index].focus();
            }
        }

        // Which panel holds this #link (the panel itself or something inside it)
        function panelFor(hash) {
            if (!hash || hash.length < 2) {
                return -1;
            }
            for (var i = 0; i < panels.length; i++) {
                try {
                    if ('#' + panels[i].id === hash || panels[i].querySelector(hash)) {
                        return i;
                    }
                } catch (error) {
                    return -1;  // not a usable selector
                }
            }
            return -1;
        }

        list.hidden = false;
        box.classList.add('is-tabbed');

        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () { show(index, false); });
            tab.addEventListener('keydown', function (event) {
                var next = null;
                if (event.key === 'ArrowRight') { next = (index + 1) % tabs.length; }
                if (event.key === 'ArrowLeft')  { next = (index - 1 + tabs.length) % tabs.length; }
                if (event.key === 'Home')       { next = 0; }
                if (event.key === 'End')        { next = tabs.length - 1; }
                if (next !== null) {
                    event.preventDefault();
                    show(next, true);
                }
            });
        });

        var start = panelFor(window.location.hash);
        show(start >= 0 ? start : 0, false);
        if (start >= 0) {
            box.scrollIntoView();
        }

        // Links on the page to a panel, e.g. the star rating to #reviews.
        // The tab opens first, then the browser scrolls to it as usual.
        document.querySelectorAll('a[href^="#"]').forEach(function (link) {
            var index = panelFor(link.getAttribute('href'));
            if (index >= 0) {
                link.addEventListener('click', function () { show(index, false); });
            }
        });
    });
});
