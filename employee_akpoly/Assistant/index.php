<?php
require_once __DIR__ . '/../inc/security.php';
if (ems_role() === null) {
    header('Location: ../Account/Login.php');
    exit;
}
require_once __DIR__ . '/../inc/topbar.php';

$emsCurrentRole = ems_role();
$emsActivePage = 'assistant';
$emsDisplayName = $emsCurrentRole === 'admin' ? ($admin_fullname ?: $username) : ($fullname ?: 'Employee');
$appBase = ems_base_url();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f7fb">
  <meta name="ems-csrf-token" content="<?= ems_e(ems_csrf_token()) ?>">
  <title>EMS AI Assistant · Employee Management System</title>
  <link rel="icon" href="../image/logo.png">
  <link rel="stylesheet" href="../css/modern-ems.css">
</head>
<body class="ems-app">
  <?php require __DIR__ . '/../inc/app-sidebar.php'; ?>
  <main class="ems-main">
    <header class="ems-app-top"><span class="ems-breadcrumb">Workspace&nbsp; / &nbsp;<strong>AI Assistant</strong></span><div class="ems-top-actions"><a class="ems-top-pill" href="<?= ems_e($appBase . ($emsCurrentRole === 'admin' ? 'Admin/index.php' : 'Employee/index.php')) ?>">← Back to overview</a></div></header>
    <div class="ems-app-content">
      <div class="ems-welcome-row"><div><h1>Ask the EMS assistant</h1><p>Get a quick guide to common EMS tasks and the right page to use.</p></div><span class="ems-date-label">AI assistant</span></div>
      <div class="ems-chat-layout">
        <section class="ems-chat-card" aria-label="EMS assistant chat">
          <div class="ems-chat-head"><span class="ems-ai-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v3m0 12v3M3 12h3m12 0h3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1m0-12.8-2.1 2.1m-8.6 8.6-2.1 2.1M12 8l1.1 2.9L16 12l-2.9 1.1L12 16l-1.1-2.9L8 12l2.9-1.1L12 8z"/></svg></span><span><strong>EMS People Assistant</strong><small><?= $emsCurrentRole === 'admin' ? 'Administrator guide' : 'Employee guide' ?></small></span><i class="ems-online-dot" aria-label="Assistant ready"></i></div>
          <div class="ems-messages" id="messages" aria-live="polite">
            <div class="ems-message">Hi, <?= ems_e($emsDisplayName) ?>. I can help you find a page, explain how an EMS workflow works or draft a routine HR message. What would you like to do?
              <span class="ems-message-time">EMS Assistant</span>
            </div>
          </div>
          <div class="ems-chat-composer">
            <form class="ems-chat-form" id="chat-form">
              <textarea id="message-input" rows="1" maxlength="2000" placeholder="Ask about an EMS task…" aria-label="Message the EMS assistant"></textarea>
              <button type="submit" id="send-button" aria-label="Send message"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4 20-7zM22 2 11 13"/></svg></button>
            </form>
            <label class="ems-consent"><input type="checkbox" id="send-consent"><span>I approve sending this message and the recent chat context to OpenAI for a reply. I have not included personal, payroll or confidential HR information.</span></label>
            <p class="ems-chat-disclaimer">Consent is required for each message. The assistant cannot see EMS records or make HR decisions. Replies may be inaccurate; confirm policy and employment decisions with HR. The API key stays on the server, and EMS does not store the conversation.</p>
            <div id="chat-error" class="ems-alert" role="alert" hidden></div>
          </div>
        </section>

        <aside class="ems-chat-aside">
          <section class="ems-panel"><div class="ems-panel-head"><h2>Try asking</h2></div><div class="ems-panel-body">
            <button class="ems-prompt-chip" type="button" data-prompt="How do I apply for leave in EMS?">How do I apply for leave?</button>
            <button class="ems-prompt-chip" type="button" data-prompt="Where can I review my leave history?">Where is my leave history?</button>
            <button class="ems-prompt-chip" type="button" data-prompt="Help me draft a polite leave request message. Use generic placeholders only.">Draft a leave request message</button>
            <?php if ($emsCurrentRole === 'admin'): ?><button class="ems-prompt-chip" type="button" data-prompt="Where can I review pending leave requests?">Where are pending leave requests?</button><?php endif; ?>
          </div></section>
          <div class="ems-chat-note"><strong>Keep your information private</strong>Chat content and recent context are sent to OpenAI only after you check the consent box for that message. The assistant does not read your employee profile, payroll or leave records.</div>
          <section class="ems-panel"><div class="ems-panel-head"><h2>Portal links</h2></div><div class="ems-panel-body"><div class="ems-quick-grid">
            <?php if ($emsCurrentRole === 'admin'): ?>
              <a class="ems-quick-link" href="../Admin/leave_record.php"><span>↗</span><span><strong>Leave management</strong><small>Review and process requests</small></span></a>
              <a class="ems-quick-link" href="../Admin/user-record.php"><span>↗</span><span><strong>Admin accounts</strong><small>Review system access</small></span></a>
            <?php else: ?>
              <a class="ems-quick-link" href="../Employee/apply_leave.php"><span>↗</span><span><strong>Apply for leave</strong><small>Start a request</small></span></a>
              <a class="ems-quick-link" href="../Employee/leave_history.php"><span>↗</span><span><strong>Leave history</strong><small>See your past requests</small></span></a>
            <?php endif; ?>
          </div></div></section>
        </aside>
      </div>
    </div>
  </main>
  <script>
    (() => {
      const form = document.getElementById('chat-form');
      const input = document.getElementById('message-input');
      const messagesEl = document.getElementById('messages');
      const sendButton = document.getElementById('send-button');
      const consent = document.getElementById('send-consent');
      const errorEl = document.getElementById('chat-error');
      const history = [];
      let consentedDraft = null;
      const csrf = document.querySelector('meta[name="ems-csrf-token"]').content;
      const apiUrl = <?= json_encode($appBase . 'Assistant/api.php', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

      const addMessage = (role, text, action = null) => {
        const message = document.createElement('div');
        message.className = `ems-message${role === 'user' ? ' ems-message-user' : ''}`;
        message.append(document.createTextNode(text));
        if (action && action.href && action.label) {
          const link = document.createElement('a');
          link.className = 'ems-button';
          link.href = action.href;
          link.textContent = action.label;
          link.style.cssText = 'display:flex;width:max-content;min-height:33px;margin-top:11px;padding:0 11px;font-size:9px';
          message.append(document.createElement('br'), link);
        }
        const time = document.createElement('span');
        time.className = 'ems-message-time';
        time.textContent = role === 'user' ? 'You · now' : 'EMS Assistant · now';
        message.append(time);
        messagesEl.append(message);
        messagesEl.scrollTop = messagesEl.scrollHeight;
      };

      const submitMessage = async (message) => {
        const text = message.trim();
        if (!text || sendButton.disabled) return;
        if (!consent.checked || consentedDraft !== text) {
          errorEl.textContent = 'Review your message, then check the consent box to approve sending this message and recent context to OpenAI.';
          errorEl.hidden = false;
          return;
        }
        errorEl.hidden = true;
        input.value = '';
        addMessage('user', text);
        history.push({ role: 'user', content: text });
        sendButton.disabled = true;
        input.disabled = true;
        consent.disabled = true;
        const consentForRequest = consent.checked;
        consent.checked = false;
        consentedDraft = null;
        const pending = document.createElement('div');
        pending.className = 'ems-message';
        pending.textContent = 'Thinking…';
        messagesEl.append(pending);
        messagesEl.scrollTop = messagesEl.scrollHeight;
        try {
          const response = await fetch(apiUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
            body: JSON.stringify({ messages: history.slice(-8), consent: consentForRequest })
          });
          const result = await response.json();
          if (!response.ok) throw new Error(result.error || 'The assistant could not reply right now.');
          pending.remove();
          const answer = result.answer || 'I could not form an answer. Please try again.';
          history.push({ role: 'assistant', content: answer });
          addMessage('assistant', answer, result.action || null);
        } catch (error) {
          pending.remove();
          errorEl.textContent = error.message || 'The assistant could not reply right now.';
          errorEl.hidden = false;
        } finally {
          sendButton.disabled = false;
          input.disabled = false;
          consent.disabled = false;
          input.focus();
        }
      };

      form.addEventListener('submit', (event) => {
        event.preventDefault();
        submitMessage(input.value);
      });
      input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
          event.preventDefault();
          form.requestSubmit();
        }
      });
      input.addEventListener('input', () => {
        if (consent.checked && input.value.trim() !== consentedDraft) {
          consent.checked = false;
          consentedDraft = null;
        }
      });
      consent.addEventListener('change', () => {
        consentedDraft = consent.checked ? input.value.trim() : null;
      });
      document.querySelectorAll('[data-prompt]').forEach((button) => {
        button.addEventListener('click', () => {
          input.value = button.dataset.prompt || '';
          consent.checked = false;
          consentedDraft = null;
          input.focus();
        });
      });
    })();
  </script>
</body>
</html>
