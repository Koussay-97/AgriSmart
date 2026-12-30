/**
 * frontoffice/js/chatbot.js
 * Logique du chatbot agricole AgriSmart (CSP-compatible, avec en-tête CSRF).
 */
(function () {
    const form = document.getElementById('chat-form');
    if (!form) return;

    const REPLY_URL  = form.dataset.replyUrl;
    const RESET_URL  = form.dataset.resetUrl;
    const CSRF_TOKEN = form.dataset.csrfToken || '';

    const box      = document.getElementById('chatbox');
    const input    = document.getElementById('chat-input');
    const btnSend  = document.getElementById('btn-send');
    const btnReset = document.getElementById('btn-reset');

    function scrollBottom() { box.scrollTop = box.scrollHeight; }

    function escapeHtml(str) {
        return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function addBubble(html, role) {
        const div = document.createElement('div');
        div.className = 'msg-bubble ' + (role === 'user' ? 'msg-user' : 'msg-bot');
        if (role === 'user') {
            div.textContent = html;
        } else {
            div.innerHTML = html;
        }
        box.appendChild(div);
        scrollBottom();
        return div;
    }

    function sendMessage(text) {
        text = text.trim();
        if (!text) return;

        input.value = '';
        btnSend.disabled = true;
        addBubble(text, 'user');

        const typing = document.createElement('div');
        typing.className = 'msg-typing';
        typing.textContent = 'AgriSmart réfléchit…';
        box.appendChild(typing);
        scrollBottom();

        fetch(REPLY_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': CSRF_TOKEN
            },
            body: JSON.stringify({ message: text, csrf_token: CSRF_TOKEN })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (typing.parentNode) box.removeChild(typing);
            addBubble(data.reply || 'Désolé, une erreur est survenue.', 'bot');
        })
        .catch(function () {
            if (typing.parentNode) box.removeChild(typing);
            addBubble('Impossible de joindre l\'assistant.', 'bot');
        })
        .finally(function () {
            btnSend.disabled = false;
            input.focus();
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        sendMessage(input.value);
    });

    if (btnSend) {
        btnSend.addEventListener('click', function () {
            sendMessage(input.value);
        });
    }

    document.querySelectorAll('.suggest').forEach(function (btn) {
        btn.addEventListener('click', function () {
            sendMessage(this.dataset.msg || '');
        });
    });

    if (btnReset) {
        btnReset.addEventListener('click', function () {
            fetch(RESET_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': CSRF_TOKEN
                },
                body: JSON.stringify({ csrf_token: CSRF_TOKEN })
            }).then(function () {
                box.innerHTML = '<div class="msg-bubble msg-bot">Conversation réinitialisée. Comment puis-je vous aider ?</div>';
            });
        });
    }

    scrollBottom();
})();
