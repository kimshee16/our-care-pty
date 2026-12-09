<p class="support-chat-status" data-status role="status"></p>
<ol class="support-chat-messages" data-messages role="log" aria-label="Chat messages" aria-relevant="additions"></ol>
<p class="support-chat-closed-note" data-closed-note hidden>{{ $closedMessage }}</p>
<form data-reply hidden>
    <label>Message <textarea name="message" required maxlength="2000" rows="2"></textarea></label>
    <div class="support-chat-actions">
        <button class="support-chat-primary" type="submit">Send</button>
        <button type="button" data-end-chat>End chat</button>
    </div>
</form>
