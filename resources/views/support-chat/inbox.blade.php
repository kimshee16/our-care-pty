@extends('layouts.dashboard')

@section('page-title', 'Chat Support')

@section('content')
    <div class="support-chat support-chat-inbox" data-support-inbox
        data-url="{{ route('admin.chat-support.conversations') }}" data-token="{{ csrf_token() }}">
        <header class="support-chat-inbox-header">
            <h1>Chat Support</h1>
            @include('support-chat.sound-toggle')
        </header>
        <p data-error role="alert" hidden></p>
        <div class="support-chat-columns">
            <section class="support-chat-card" aria-label="Conversations">
                <div class="support-chat-filters" aria-label="Filter conversations" role="group">
                    <button type="button" data-filter="waiting" aria-pressed="true">Waiting</button>
                    <button type="button" data-filter="active" aria-pressed="false">My chats</button>
                    <button type="button" data-filter="closed" aria-pressed="false">Archive</button>
                </div>
                <p data-list-error role="alert" hidden></p>
                <ul class="support-chat-list" data-list></ul>
                <div class="support-chat-actions">
                    <button type="button" data-previous hidden>Previous</button>
                    <button type="button" data-next hidden>Next</button>
                </div>
            </section>
            <section class="support-chat-card support-chat-thread" aria-label="Conversation">
                <p data-placeholder>Select a conversation or claim a waiting chat.</p>
                <div data-conversation hidden>
                    <h2 data-visitor></h2>
                    @include('support-chat.transcript', ['closedMessage' => 'This chat has ended. You can find the conversation in the Archive tab.'])
                </div>
            </section>
        </div>
    </div>
@endsection
