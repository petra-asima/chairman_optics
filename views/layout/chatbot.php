<?php
// The "Ask us" assistant: a round button in the corner that opens a chat
// window, laid out like a standard website chat.
// js/chatbot.js sends each question to actions/chatbot_action.php and shows
// the answer. Without JavaScript the button stays hidden (the Contact page
// and FAQ answer the same questions).
?>
<div class="chatbot"
     data-url="<?= url('actions/chatbot_action.php') ?>"
     data-csrf="<?= e(csrf_token()) ?>"
     data-avatar="<?= url('images/favicon.png') ?>"
     hidden>

    <!-- Short "Need help?" note beside the button, shown once per visit -->
    <div class="chatbot-teaser" hidden>
        <button type="button" class="chatbot-teaser-open">
            <strong>Hi there! Need help?</strong>
            Ask about eye exams, glasses, prices or your order.
        </button>
        <button type="button" class="chatbot-teaser-close" aria-label="Hide this message">
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
    </div>

    <section class="chatbot-panel" id="chatbot-panel" role="dialog" aria-labelledby="chatbot-title" hidden>
        <header class="chatbot-head">
            <span class="chatbot-avatar-wrap">
                <img src="<?= url('images/favicon.png') ?>" alt="" class="chatbot-avatar">
            </span>
            <div class="chatbot-title">
                <h2 id="chatbot-title"><?= e(SITE_NAME) ?> Assistant</h2>
                <p>Online &middot; Replies instantly</p>
            </div>
            <button type="button" class="chatbot-head-btn chatbot-restart" aria-label="Start a new conversation" title="Start again">
                <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
            </button>
            <button type="button" class="chatbot-head-btn chatbot-close" aria-label="Close the chat" title="Close">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </header>

        <!-- New messages are read out by screen readers as they arrive -->
        <ol class="chatbot-log" aria-live="polite" aria-label="Conversation"></ol>
        <div class="chatbot-options" aria-label="Suggested questions"></div>

        <form class="chatbot-form">
            <label for="chatbot-input" class="visually-hidden">Your question</label>
            <input type="text" id="chatbot-input" maxlength="300" autocomplete="off" placeholder="Type your question...">
            <button type="submit" class="chatbot-send" aria-label="Send" disabled>
                <span class="material-symbols-outlined" aria-hidden="true">send</span>
            </button>
        </form>
        <p class="chatbot-note">Automatic assistant &middot; Not medical advice</p>
    </section>

    <button type="button" class="chatbot-launcher" aria-expanded="false" aria-controls="chatbot-panel">
        <span class="material-symbols-outlined chatbot-icon-chat" aria-hidden="true">chat</span>
        <span class="material-symbols-outlined chatbot-icon-close" aria-hidden="true">close</span>
        <span class="visually-hidden">Chat with us</span>
    </button>
</div>
