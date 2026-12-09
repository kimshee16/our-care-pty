@once
    <link rel="stylesheet" href="{{ asset('css/support-chat.css') }}?v=3">
    <script src="{{ asset('js/support-chat.js') }}?v=4" defer></script>
@endonce
<div class="support-chat support-chat-widget" data-support-notification data-url="{{ route('admin.chat-support.queue') }}">
    <div class="support-chat-notification" data-notice hidden>
        <span data-notice-text role="status"></span>
        <a href="{{ route('admin.chat-support.inbox') }}">Open Chat Support</a>
        <button type="button" data-dismiss aria-label="Dismiss notification">&times;</button>
    </div>
    <a class="support-chat-launch" href="{{ route('admin.chat-support.inbox') }}" aria-label="Chat Support">
        @include('support-chat.icon')
        <span class="support-chat-count" data-support-count hidden></span>
    </a>
</div>
