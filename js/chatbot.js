// The "Ask us" assistant (views/layout/chatbot.php).
// Sends each question to actions/chatbot_action.php and shows the answer
// as a chat: the assistant's messages on the left with its avatar, the
// visitor's on the right, each with the time it was sent.
// Safety: answers are added with textContent (never innerHTML), and links
// are only allowed to this site, https:// pages, tel: and mailto:.
// The conversation is kept in sessionStorage, so it stays while the visitor
// moves between pages, and is forgotten when the browser tab is closed.

document.addEventListener('DOMContentLoaded', function () {

    var bot = document.querySelector('.chatbot');
    if (!bot || !window.fetch) {
        return; // without these browser features the button stays hidden
    }
    bot.hidden = false;
    document.body.classList.add('has-chatbot');

    var launcher = bot.querySelector('.chatbot-launcher');
    var panel    = bot.querySelector('.chatbot-panel');
    var log      = bot.querySelector('.chatbot-log');
    var options  = bot.querySelector('.chatbot-options');
    var form     = bot.querySelector('.chatbot-form');
    var input    = bot.querySelector('#chatbot-input');
    var send     = bot.querySelector('.chatbot-send');
    var teaser   = bot.querySelector('.chatbot-teaser');
    var avatar   = bot.dataset.avatar;
    var STORE    = 'co_chat';
    var SEEN     = 'co_chat_teaser_seen';
    var MAIN     = ['Book an eye exam', 'Opening hours', 'Track my order', 'Lens prices', 'Where are you?', 'Talk to a person'];
    var WELCOME  = 'Hello! I can help with appointments, opening hours, prices, orders and directions.\nWhat would you like to know?';
    var busy     = false;

    var history = [];
    try {
        history = JSON.parse(sessionStorage.getItem(STORE) || '[]');
    } catch (e) {
        history = [];
    }

    // ---------- Small helpers ----------
    function safeUrl(url) {
        return /^(https:\/\/|tel:|mailto:|\/)/i.test(url) ? url : null;
    }

    // Time as the visitor's clock shows it, e.g. 10:42
    function timeNow() {
        return new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function save() {
        history = history.slice(-30); // keep the last 30 messages
        try { sessionStorage.setItem(STORE, JSON.stringify(history)); } catch (e) { /* storage blocked */ }
    }

    function scrollDown() {
        log.scrollTop = log.scrollHeight;
    }

    // An icon for a link, so the visitor can see what it will do
    function linkIcon(href) {
        if (/^tel:/i.test(href)) { return 'call'; }
        if (/^mailto:/i.test(href)) { return 'mail'; }
        if (/^https:\/\//i.test(href)) { return 'open_in_new'; }
        return 'arrow_forward';
    }

    // ---------- Showing messages ----------
    function addDayLabel() {
        var day = document.createElement('li');
        day.className = 'chatbot-day';
        day.textContent = 'Today';
        log.appendChild(day);
    }

    function addMessage(who, text, links, time, keep) {
        if (!log.children.length) {
            addDayLabel();
        }

        var row = document.createElement('li');
        row.className = 'chatbot-row chatbot-' + who;

        if (who === 'bot') {
            var img = document.createElement('img');
            img.src = avatar;
            img.alt = '';
            img.className = 'chatbot-row-avatar';
            row.appendChild(img);
        }

        var stack = document.createElement('div');
        stack.className = 'chatbot-stack';

        var label = document.createElement('span');
        label.className = 'visually-hidden';
        label.textContent = who === 'you' ? 'You said: ' : 'Assistant: ';
        stack.appendChild(label);

        var bubble = document.createElement('p');
        bubble.className = 'chatbot-bubble';
        bubble.textContent = text;
        stack.appendChild(bubble);

        // Links from the answer become buttons under the bubble
        var safeLinks = (links || []).filter(function (link) { return safeUrl(link.url); });
        if (safeLinks.length) {
            var actions = document.createElement('div');
            actions.className = 'chatbot-actions';
            safeLinks.forEach(function (link) {
                var href = safeUrl(link.url);
                var a = document.createElement('a');
                a.href = href;
                a.className = 'chatbot-link';

                var words = document.createElement('span');
                words.textContent = link.label;
                a.appendChild(words);

                var icon = document.createElement('span');
                icon.className = 'material-symbols-outlined';
                icon.setAttribute('aria-hidden', 'true');
                icon.textContent = linkIcon(href);
                a.appendChild(icon);

                if (/^https:\/\//i.test(href)) {
                    a.target = '_blank';
                    a.rel = 'noopener';
                }
                actions.appendChild(a);
            });
            stack.appendChild(actions);
        }

        var stamp = document.createElement('span');
        stamp.className = 'chatbot-time';
        stamp.textContent = time;
        stack.appendChild(stamp);

        row.appendChild(stack);
        log.appendChild(row);
        scrollDown();

        if (keep) {
            history.push({ who: who, text: text, links: links || [], time: time });
            save();
        }
    }

    // Three moving dots while the answer is on its way
    function showTyping() {
        var row = document.createElement('li');
        row.className = 'chatbot-row chatbot-bot chatbot-typing';

        var img = document.createElement('img');
        img.src = avatar;
        img.alt = '';
        img.className = 'chatbot-row-avatar';
        row.appendChild(img);

        var bubble = document.createElement('div');
        bubble.className = 'chatbot-bubble chatbot-dots';
        bubble.setAttribute('aria-label', 'The assistant is typing');
        for (var i = 0; i < 3; i++) {
            bubble.appendChild(document.createElement('span'));
        }
        row.appendChild(bubble);

        log.appendChild(row);
        scrollDown();
        return row;
    }

    function showOptions(list) {
        options.textContent = '';
        (list || []).forEach(function (question) {
            var chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'chatbot-chip';
            chip.textContent = question;
            chip.addEventListener('click', function () { ask(question); });
            options.appendChild(chip);
        });
        options.scrollLeft = 0;
    }

    function welcome() {
        addMessage('bot', WELCOME, [], timeNow(), true);
        showOptions(MAIN);
    }

    // ---------- Asking ----------
    function ask(question) {
        question = question.trim();
        if (!question || busy) {
            return;
        }
        busy = true;
        addMessage('you', question, [], timeNow(), true);
        showOptions([]);
        input.value = '';
        send.disabled = true;

        var typing = showTyping();

        var data = new FormData();
        data.append('csrf_token', bot.dataset.csrf);
        data.append('message', question);

        fetch(bot.dataset.url, { method: 'POST', body: data, credentials: 'same-origin' })
            .then(function (response) { return response.json(); })
            .then(function (answer) {
                // A short pause, so the answer does not appear instantly
                setTimeout(function () {
                    typing.remove();
                    (answer.replies || []).forEach(function (r) {
                        addMessage('bot', r.text, r.links, timeNow(), true);
                    });
                    showOptions(answer.options);
                    busy = false;
                }, 500);
            })
            .catch(function () {
                typing.remove();
                addMessage('bot', 'Sorry, something went wrong. Please try again, or use the Contact page.', [], timeNow(), false);
                showOptions(MAIN);
                busy = false;
            });
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        ask(input.value);
    });

    // The send button only works when there is something to send
    input.addEventListener('input', function () {
        send.disabled = input.value.trim() === '';
    });

    // ---------- Opening and closing ----------
    function hideTeaser() {
        teaser.hidden = true;
        try { sessionStorage.setItem(SEEN, '1'); } catch (e) { /* storage blocked */ }
    }

    function setOpen(open) {
        panel.hidden = !open;
        launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
        launcher.querySelector('.visually-hidden').textContent = open ? 'Close the chat' : 'Chat with us';
        bot.classList.toggle('is-open', open);
        if (open) {
            hideTeaser();
            if (!history.length) {
                welcome();
            }
            scrollDown();
            input.focus();
        }
    }

    launcher.addEventListener('click', function () { setOpen(panel.hidden); });

    bot.querySelector('.chatbot-close').addEventListener('click', function () {
        setOpen(false);
        launcher.focus();
    });

    panel.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setOpen(false);
            launcher.focus();
        }
    });

    // Start again: clears this visit's conversation
    bot.querySelector('.chatbot-restart').addEventListener('click', function () {
        history = [];
        save();
        log.textContent = '';
        welcome();
        input.focus();
    });

    teaser.querySelector('.chatbot-teaser-open').addEventListener('click', function () { setOpen(true); });
    teaser.querySelector('.chatbot-teaser-close').addEventListener('click', hideTeaser);

    // Show the "Need help?" note once per visit, a few seconds after the page opens
    var teaserSeen = false;
    try { teaserSeen = sessionStorage.getItem(SEEN) === '1'; } catch (e) { teaserSeen = true; }
    if (!teaserSeen && !history.length) {
        setTimeout(function () {
            if (panel.hidden) {
                teaser.hidden = false;
            }
        }, 4000);
    }

    // Show the earlier conversation from this visit
    history.forEach(function (m) { addMessage(m.who, m.text, m.links, m.time || '', false); });
    if (history.length) {
        showOptions(MAIN);
    }
});
