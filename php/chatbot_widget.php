<!-- RAKTA AI Chatbot Widget -->
<div id="rakta-chat-bubble" onclick="toggleChat()" title="Ask RAKTA AI">
    <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" class="chat-bubble-svg">
        <!-- Chat bubble -->
        <path d="M4 6C4 4.9 4.9 4 6 4H26C27.1 4 28 4.9 28 6V20C28 21.1 27.1 22 26 22H18L13 28V22H6C4.9 22 4 21.1 4 20V6Z" fill="white" fill-opacity="0.95"/>
        <!-- Sparkle / AI star -->
        <path d="M16 9 L16.7 12.3 L20 13 L16.7 13.7 L16 17 L15.3 13.7 L12 13 L15.3 12.3 Z" fill="#B91C1C"/>
        <circle cx="21" cy="9" r="1" fill="#B91C1C" opacity="0.6"/>
        <circle cx="11" cy="17" r="0.8" fill="#B91C1C" opacity="0.5"/>
    </svg>
</div>

<div id="rakta-chat-window">
    <div id="chat-header">
        <div class="chat-header-info">
            <div class="chat-avatar">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" width="18" height="18">
                    <path d="M12 2C9.5 2 7.5 4.5 7.5 7.5C7.5 9 8 10.3 8.8 11.2L12 21L15.2 11.2C16 10.3 16.5 9 16.5 7.5C16.5 4.5 14.5 2 12 2Z" fill="currentColor"/>
                </svg>
            </div>
            <div>
                <div class="chat-title">RAKTA Assistant</div>
                <div class="chat-subtitle">Ask me anything about blood donation</div>
            </div>
        </div>
        <button onclick="toggleChat()" class="chat-close-btn" aria-label="Close chat">✕</button>
    </div>

    <div id="chat-messages">
        <div class="chat-message ai-message">
            <div class="message-bubble">
                Hi! I'm the RAKTA AI Assistant. 🩸 I can search our <strong>live donor database</strong>, show open blood requests, check eligibility, and answer any blood donation question.<br><br>Try asking: <em>"Find O+ donors"</em>, <em>"Show urgent requests"</em>, or <em>"Who can donate B- blood?"</em>
            </div>
            <div class="message-time">RAKTA AI</div>
        </div>
    </div>

    <div id="chat-input-area">
        <div class="chat-quick-actions">
            <button onclick="sendQuick('Find eligible O+ donors')">🔍 O+ Donors</button>
            <button onclick="sendQuick('Show all urgent blood requests')">🚨 Urgent</button>
            <button onclick="sendQuick('Give me platform statistics')">📊 Stats</button>
            <button onclick="sendQuick('Am I eligible to donate blood?')">✅ Eligibility</button>
        </div>
        <div class="chat-input-row">
            <input type="text" id="chat-input" placeholder="Ask about blood donation…" onkeydown="handleKey(event)" maxlength="500" autocomplete="off" />
            <button id="chat-send-btn" onclick="sendMessage()">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" width="18" height="18">
                    <path d="M22 2L11 13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M22 2L15 22L11 13L2 9L22 2Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </div>
    </div>
</div>

<style>
#rakta-chat-bubble {
    position: fixed;
    bottom: 28px;
    right: 28px;
    width: 62px;
    height: 62px;
    background: var(--crimson, #B91C1C);
    border: 2px solid var(--ink, #1A1413);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 9999;
    box-shadow: 4px 4px 0 var(--ink, #1A1413);
    transition: transform 0.2s, box-shadow 0.2s;
}
#rakta-chat-bubble:hover {
    transform: translate(-2px, -2px);
    box-shadow: 6px 6px 0 var(--ink, #1A1413);
}
.chat-bubble-svg {
    width: 34px;
    height: 34px;
    display: block;
    filter: drop-shadow(0 1px 3px rgba(0,0,0,0.15));
}

#rakta-chat-window {
    position: fixed;
    bottom: 104px;
    right: 28px;
    width: 380px;
    max-height: 560px;
    background: var(--cream, #FAF7F2);
    border: 2px solid var(--ink, #1A1413);
    box-shadow: 6px 6px 0 var(--ink, #1A1413);
    display: none;
    flex-direction: column;
    z-index: 9998;
    font-family: 'Inter', sans-serif;
    overflow: hidden;
}
#rakta-chat-window.open {
    display: flex;
}

#chat-header {
    background: var(--ink, #1A1413);
    color: var(--cream, #FAF7F2);
    padding: 14px 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 2px solid var(--ink, #1A1413);
    flex-shrink: 0;
}
.chat-header-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.chat-avatar {
    width: 36px;
    height: 36px;
    background: var(--crimson, #B91C1C);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    flex-shrink: 0;
}
.chat-title {
    font-family: 'Fraunces', serif;
    font-weight: 700;
    font-size: 15px;
    letter-spacing: -0.01em;
}
.chat-subtitle {
    font-size: 11px;
    opacity: 0.6;
    font-family: 'JetBrains Mono', monospace;
    letter-spacing: 0.03em;
    margin-top: 1px;
}
.chat-close-btn {
    background: none;
    border: none;
    color: var(--cream, #FAF7F2);
    cursor: pointer;
    font-size: 16px;
    padding: 4px 8px;
    opacity: 0.7;
    transition: opacity 0.2s;
    line-height: 1;
}
.chat-close-btn:hover { opacity: 1; }

#chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-height: 200px;
    max-height: 340px;
    scroll-behavior: smooth;
}
#chat-messages::-webkit-scrollbar { width: 4px; }
#chat-messages::-webkit-scrollbar-track { background: transparent; }
#chat-messages::-webkit-scrollbar-thumb { background: rgba(26,20,19,0.2); border-radius: 2px; }

.chat-message {
    display: flex;
    flex-direction: column;
    gap: 4px;
    max-width: 85%;
}
.chat-message.user-message {
    align-self: flex-end;
    align-items: flex-end;
}
.chat-message.ai-message {
    align-self: flex-start;
    align-items: flex-start;
}

.message-bubble {
    padding: 10px 14px;
    font-size: 13.5px;
    line-height: 1.5;
    border: 1.5px solid var(--ink, #1A1413);
}
.user-message .message-bubble {
    background: var(--crimson, #B91C1C);
    color: #fff;
    border-color: var(--crimson, #B91C1C);
    border-radius: 12px 12px 2px 12px;
}
.ai-message .message-bubble {
    background: #fff;
    color: var(--ink, #1A1413);
    border-radius: 12px 12px 12px 2px;
}

.message-time {
    font-family: 'JetBrains Mono', monospace;
    font-size: 10px;
    opacity: 0.45;
    letter-spacing: 0.05em;
}
.db-badge {
    display: inline-block;
    background: #16a34a;
    color: #fff;
    font-size: 9px;
    font-family: 'JetBrains Mono', monospace;
    padding: 1px 5px;
    border-radius: 4px;
    opacity: 1;
    letter-spacing: 0.04em;
    vertical-align: middle;
}
.web-badge {
    display: inline-block;
    background: #2563eb;
    color: #fff;
    font-size: 9px;
    font-family: 'JetBrains Mono', monospace;
    padding: 1px 5px;
    border-radius: 4px;
    opacity: 1;
    letter-spacing: 0.04em;
    vertical-align: middle;
}

.chat-typing {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 10px 14px;
    background: #fff;
    border: 1.5px solid var(--ink, #1A1413);
    border-radius: 12px 12px 12px 2px;
}
.chat-typing span {
    width: 7px;
    height: 7px;
    background: var(--crimson, #B91C1C);
    border-radius: 50%;
    animation: typingBounce 1.2s infinite;
    opacity: 0.5;
}
.chat-typing span:nth-child(2) { animation-delay: 0.2s; }
.chat-typing span:nth-child(3) { animation-delay: 0.4s; }
@keyframes typingBounce {
    0%, 60%, 100% { transform: translateY(0); opacity: 0.5; }
    30% { transform: translateY(-5px); opacity: 1; }
}

#chat-input-area {
    border-top: 2px solid var(--ink, #1A1413);
    background: var(--cream-warm, #F5EFE6);
    flex-shrink: 0;
}

.chat-quick-actions {
    display: flex;
    gap: 6px;
    padding: 10px 14px 0;
    flex-wrap: wrap;
}
.chat-quick-actions button {
    background: transparent;
    border: 1.5px solid rgba(26,20,19,0.3);
    color: var(--ink, #1A1413);
    font-family: 'Inter', sans-serif;
    font-size: 11px;
    padding: 4px 10px;
    cursor: pointer;
    border-radius: 20px;
    transition: all 0.15s;
    white-space: nowrap;
}
.chat-quick-actions button:hover {
    background: var(--crimson, #B91C1C);
    color: #fff;
    border-color: var(--crimson, #B91C1C);
}

.chat-input-row {
    display: flex;
    gap: 0;
    padding: 10px 14px 14px;
    align-items: center;
}
#chat-input {
    flex: 1;
    border: 1.5px solid var(--ink, #1A1413);
    border-right: none;
    background: #fff;
    color: var(--ink, #1A1413);
    font-family: 'Inter', sans-serif;
    font-size: 13.5px;
    padding: 10px 14px;
    outline: none;
    transition: border-color 0.2s;
}
#chat-input::placeholder { color: rgba(26,20,19,0.35); }
#chat-input:focus { border-color: var(--crimson, #B91C1C); }
#chat-send-btn {
    background: var(--crimson, #B91C1C);
    border: 1.5px solid var(--ink, #1A1413);
    color: #fff;
    cursor: pointer;
    width: 44px;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.15s;
    flex-shrink: 0;
}
#chat-send-btn:hover { background: var(--crimson-deep, #7F1D1D); }
#chat-send-btn:disabled { opacity: 0.5; cursor: not-allowed; }

@media (max-width: 440px) {
    #rakta-chat-window {
        right: 12px;
        width: calc(100vw - 24px);
        bottom: 94px;
    }
    #rakta-chat-bubble {
        right: 16px;
        bottom: 20px;
        width: 56px;
        height: 56px;
    }
}
</style>

<script>
function toggleChat() {
    const win = document.getElementById('rakta-chat-window');
    win.classList.toggle('open');
    if (win.classList.contains('open')) {
        document.getElementById('chat-input').focus();
        scrollToBottom();
    }
}

function handleKey(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
}

function sendQuick(text) {
    document.getElementById('chat-input').value = text;
    sendMessage();
}

function scrollToBottom() {
    const msgs = document.getElementById('chat-messages');
    msgs.scrollTop = msgs.scrollHeight;
}

function formatTime() {
    return new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
}

function appendMessage(role, text, hasDbData = false, hasWeb = false) {
    const msgs = document.getElementById('chat-messages');
    const div = document.createElement('div');
    div.className = 'chat-message ' + (role === 'user' ? 'user-message' : 'ai-message');

    const bubble = document.createElement('div');
    bubble.className = 'message-bubble';
    // Render basic markdown: **bold**, line breaks, <br>
    bubble.innerHTML = text
        .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/\*(.*?)\*/g, '<em>$1</em>')
        .replace(/\n/g, '<br>');

    const time = document.createElement('div');
    time.className = 'message-time';
    let timeLabel = role === 'user' ? 'You · ' + formatTime() : 'RAKTA AI · ' + formatTime();
    if (hasDbData && role === 'ai') {
        timeLabel += ' · <span class="db-badge">🗄️ Live DB</span>';
    }
    if (hasWeb && role === 'ai') {
        timeLabel += ' · <span class="web-badge">🌐 Web</span>';
    }
    time.innerHTML = timeLabel;

    div.appendChild(bubble);
    div.appendChild(time);
    msgs.appendChild(div);
    scrollToBottom();
}

function showTyping() {
    const msgs = document.getElementById('chat-messages');
    const div = document.createElement('div');
    div.className = 'chat-message ai-message';
    div.id = 'chat-typing-indicator';

    const typing = document.createElement('div');
    typing.className = 'chat-typing';
    typing.innerHTML = '<span></span><span></span><span></span>';
    div.appendChild(typing);
    msgs.appendChild(div);
    scrollToBottom();
}

function removeTyping() {
    const t = document.getElementById('chat-typing-indicator');
    if (t) t.remove();
}

// Conversation history for multi-turn context
let chatHistory = [];

async function sendMessage() {
    const input = document.getElementById('chat-input');
    const btn = document.getElementById('chat-send-btn');
    const message = input.value.trim();
    if (!message) return;

    input.value = '';
    input.disabled = true;
    btn.disabled = true;

    appendMessage('user', message);
    showTyping();

    // Add user turn to history
    chatHistory.push({ role: 'user', content: message });
    // Keep last 10 turns to avoid huge payloads
    if (chatHistory.length > 10) chatHistory = chatHistory.slice(-10);

    try {
        const res = await fetch('php/chatbot_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message, history: chatHistory })
        });
        const data = await res.json();
        removeTyping();
        if (data.reply) {
            appendMessage('ai', data.reply, data.has_db_data, data.has_web);
            chatHistory.push({ role: 'assistant', content: data.reply });
        } else {
            appendMessage('ai', 'Sorry, I encountered an error: ' + (data.error || 'Unknown error. Please try again.'));
        }
    } catch (err) {
        removeTyping();
        appendMessage('ai', 'Connection error. Please check your internet and try again.');
    }

    input.disabled = false;
    btn.disabled = false;
    input.focus();
}
</script>
