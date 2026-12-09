@once
    <link rel="stylesheet" href="{{ asset('css/support-chat.css') }}?v=4">
    <script src="{{ asset('js/support-chat.js') }}?v=5" defer></script>
@endonce
<div class="support-chat support-chat-widget" data-support-widget data-url="{{ route('support-chat.visitor') }}" data-token="{{ csrf_token() }}">
    <section class="support-chat-panel" id="support-chat-panel" aria-label="Chat Support" hidden>
        <header class="support-chat-header">
            <h2>Chat Support</h2>
            <div class="support-chat-actions">
                @include('support-chat.sound-toggle')
                <button type="button" data-minimize aria-label="Minimize chat">&times;</button>
            </div>
        </header>
        <p data-error role="alert" hidden></p>
        <form data-start hidden>
            <label>Your name <input name="name" required maxlength="100" value="{{ session('user.fullname') }}"></label>
            <label>How can we help? <textarea name="message" required maxlength="2000" rows="3"></textarea></label>
            <button class="support-chat-primary" type="submit">Start chat</button>
        </form>
        <div data-conversation hidden>
            @include('support-chat.transcript', ['closedMessage' => 'Thanks for chatting with Our Care. This chat has ended.'])
            <button type="button" class="support-chat-primary" data-new-chat hidden>Start a new chat</button>
        </div>
    </section>
    <button type="button" class="support-chat-launch" data-launch aria-label="Chat Support"
        aria-controls="support-chat-panel" aria-expanded="false">
        @include('support-chat.icon')
    </button>
</div>
