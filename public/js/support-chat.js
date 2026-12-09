(() => {
    const pollInterval = 4000;
    const statusLabels = { waiting: 'Waiting for support', active: 'Active', closed: 'Closed' };
    const sentAtFormat = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' });
    const relativeFormat = new Intl.RelativeTimeFormat(undefined, { numeric: 'always' });
    const relativeUnits = [['year', 365 * 86400], ['month', 30 * 86400], ['day', 86400], ['hour', 3600], ['minute', 60]];

    function timeAgo(sentAt, now) {
        const seconds = (now - sentAt) / 1000;
        const unit = relativeUnits.find(([, length]) => seconds >= length);
        return unit ? relativeFormat.format(-Math.floor(seconds / unit[1]), unit[0]) : 'Just now';
    }

    async function request(url, payload, token) {
        const options = { headers: { Accept: 'application/json' }, cache: 'no-store' };
        if (payload !== undefined) {
            options.method = 'POST';
            options.headers['Content-Type'] = 'application/json';
            options.headers['X-CSRF-TOKEN'] = token;
            options.body = JSON.stringify(payload);
        }
        const response = await fetch(url, options);
        if (!response.ok) {
            const data = await response.json().catch(() => ({}));
            const message = response.status === 419 ? 'Refresh this page to reconnect to chat.' : data.message;
            throw new Error(message || 'Chat could not connect. Please try again.');
        }
        return response.json();
    }

    function chatPanel(root, sender, receiveSound) {
        const find = (selector) => root.querySelector(selector);
        const error = find('[data-error]');
        const messages = find('[data-messages]');
        const status = find('[data-status]');
        const closedNote = find('[data-closed-note]');
        const reply = find('[data-reply]');
        const start = find('[data-start]');
        const conversation = find('[data-conversation]');
        const newChat = find('[data-new-chat]');
        const placeholder = find('[data-placeholder]');
        const visitor = find('[data-visitor]');
        const url = root.dataset.url;
        const relativeTimes = new Map();
        let chat = null;
        let cursor = 0;
        let busy = false;
        let reading = false;
        let version = 0;
        let startingNew = false;

        function showError(message = '') {
            error.textContent = message;
            error.hidden = !message;
        }

        function render(data) {
            const changedChat = chat?.id !== data.chat?.id;
            if (sender === 'visitor' && !changedChat && chat?.status === 'waiting' && data.chat?.status === 'active') {
                receiveSound('message');
            }
            if (changedChat) {
                messages.replaceChildren();
                relativeTimes.clear();
                cursor = 0;
                reply.reset();
            }
            chat = data.chat;
            if (sender === 'visitor') {
                sessionStorage.setItem('support-chat-in-progress', String(Boolean(chat && chat.status !== 'closed')));
            }
            conversation.hidden = !chat;
            if (start) start.hidden = Boolean(chat);
            if (placeholder) placeholder.hidden = Boolean(chat);
            if (!chat) return;

            const label = statusLabels[chat.status];
            if (status.textContent !== label) status.textContent = label;
            status.dataset.state = chat.status;
            if (visitor) visitor.textContent = chat.visitor_name;
            const closed = chat.status === 'closed';
            reply.hidden = closed;
            closedNote.hidden = !closed;
            if (newChat) newChat.hidden = !closed;

            const nearBottom = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 72;
            for (const message of data.messages) {
                if (message.id <= cursor) continue;
                if (!changedChat && message.sender !== sender) receiveSound('message');
                const item = document.createElement('li');
                item.className = 'support-chat-message';
                item.dataset.own = String(message.sender === sender);
                const author = document.createElement('strong');
                author.textContent = message.sender === sender ? 'You'
                    : message.sender === 'agent' ? 'Our Care Support' : chat.visitor_name;
                const text = document.createElement('p');
                text.textContent = message.body;
                const sentAt = new Date(message.created_at);
                const timestamp = document.createElement('time');
                const absolute = document.createElement('span');
                const relative = document.createElement('span');
                timestamp.dateTime = sentAt.toISOString();
                absolute.textContent = sentAtFormat.format(sentAt);
                relative.textContent = timeAgo(sentAt, Date.now());
                timestamp.append(absolute, relative);
                relativeTimes.set(relative, sentAt);
                item.append(author, text, timestamp);
                messages.append(item);
                cursor = message.id;
            }
            if (changedChat || nearBottom) messages.scrollTop = messages.scrollHeight;
        }

        async function refresh() {
            if (busy || reading || startingNew || (sender === 'agent' && !chat)) return;
            const path = sender === 'agent' ? url + '/' + chat.id : url;
            const params = new URLSearchParams({ after: cursor });
            if (chat) params.set('chat', chat.id);
            const currentVersion = version;
            reading = true;
            try {
                const data = await request(path + '?' + params);
                if (currentVersion === version) render(data);
            } catch (failure) {
                if (currentVersion === version && conversation.hidden && (!start || start.hidden)) {
                    showError(failure.message);
                }
            } finally {
                reading = false;
            }
        }

        async function perform(button, path, payload, onSuccess, readOnly = false) {
            if (busy) return;
            busy = true;
            version++;
            button.disabled = true;
            showError();
            try {
                const data = readOnly ? await request(path) : await request(path, payload, root.dataset.token);
                render(data);
                onSuccess?.();
            } catch (failure) {
                showError(failure.message);
            } finally {
                button.disabled = false;
                busy = false;
            }
        }

        if (start) {
            start.addEventListener('submit', (event) => {
                event.preventDefault();
                perform(event.submitter, url, Object.fromEntries(new FormData(start)), () => {
                    startingNew = false;
                    start.reset();
                });
            });
            newChat.addEventListener('click', () => {
                startingNew = true;
                version++;
                showError();
                render({ chat: null });
                start.elements.name.focus();
            });
        }

        reply.addEventListener('submit', (event) => {
            event.preventDefault();
            const input = reply.elements.message;
            const message = input.value;
            if (chat) perform(event.submitter, url + '/' + chat.id + '/messages?after=' + cursor, { message }, () => {
                if (input.value === message) reply.reset();
                if (!reply.hidden) input.focus();
            });
        });
        find('[data-end-chat]').addEventListener('click', (event) => {
            if (chat) perform(event.currentTarget, url + '/' + chat.id + '/close?after=' + cursor, {});
        });

        setInterval(() => {
            const now = Date.now();
            for (const [element, sentAt] of relativeTimes) {
                const label = timeAgo(sentAt, now);
                if (element.textContent !== label) element.textContent = label;
            }
        }, 30000);

        return { refresh, perform, isOpen: () => Boolean(chat && chat.status !== 'closed') };
    }

    const widget = document.querySelector('[data-support-widget]');
    const receiveSound = chatSound(document.querySelector('[data-ring-toggle]'), Boolean(widget));
    if (widget) {
        const chat = chatPanel(widget, 'visitor', receiveSound);
        const panel = widget.querySelector('[aria-label="Chat Support"]');
        const launcher = widget.querySelector('[data-launch]');
        const minimize = widget.querySelector('[data-minimize]');
        function toggle(open) {
            panel.hidden = !open;
            launcher.setAttribute('aria-expanded', String(open));
            if (open) {
                minimize.focus();
                chat.refresh();
            } else {
                launcher.focus();
            }
        }
        launcher.addEventListener('click', () => toggle(panel.hidden));
        minimize.addEventListener('click', () => toggle(false));
        panel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') toggle(false);
        });
        if (sessionStorage.getItem('support-chat-in-progress') === 'true') chat.refresh();
        setInterval(() => { if (!panel.hidden || chat.isOpen()) chat.refresh(); }, pollInterval);
    }

    const inbox = document.querySelector('[data-support-inbox]');
    if (inbox) {
        const chat = chatPanel(inbox, 'agent', receiveSound);
        const list = inbox.querySelector('[data-list]');
        const previous = inbox.querySelector('[data-previous]');
        const next = inbox.querySelector('[data-next]');
        const filters = inbox.querySelectorAll('[data-filter]');
        const url = inbox.dataset.url;
        const listErrors = inbox.querySelector('[data-list-error]');
        let status = 'waiting';
        let page = 1;
        let shown = '';
        let listRequest = 0;

        async function refreshList() {
            const currentRequest = ++listRequest;
            try {
                const data = await request(url + '?' + new URLSearchParams({ status, page }));
                if (currentRequest !== listRequest) return;
                if (data.chats.length === 0 && page > 1) {
                    page--;
                    return refreshList();
                }
                listErrors.hidden = true;
                previous.hidden = page === 1;
                next.hidden = !data.has_more;
                const snapshot = JSON.stringify([status, page, data]);
                if (snapshot === shown) return;
                shown = snapshot;
                list.replaceChildren();
                if (data.chats.length === 0) {
                    const empty = document.createElement('li');
                    empty.className = 'support-chat-empty';
                    empty.textContent = { waiting: 'No chats waiting.', active: 'No active chats assigned to you.', closed: 'No closed chats.' }[status];
                    list.append(empty);
                }
                for (const item of data.chats) {
                    const row = document.createElement('li');
                    const details = document.createElement('div');
                    const name = document.createElement('strong');
                    name.textContent = item.visitor_name;
                    const date = document.createElement('time');
                    date.dateTime = item.closed_at || item.created_at;
                    date.textContent = new Date(date.dateTime).toLocaleString();
                    details.append(name, date);
                    const button = document.createElement('button');
                    const waiting = status === 'waiting';
                    button.type = 'button';
                    button.textContent = waiting ? 'Claim' : 'Open';
                    button.setAttribute('aria-label', button.textContent + ' chat with ' + item.visitor_name);
                    button.addEventListener('click', () => {
                        const path = url + '/' + item.id + (waiting ? '/claim' : '');
                        chat.perform(button, path, {}, refreshList, !waiting);
                    });
                    row.append(details, button);
                    list.append(row);
                }
            } catch (failure) {
                if (currentRequest === listRequest) {
                    listErrors.textContent = failure.message;
                    listErrors.hidden = false;
                }
            }
        }

        filters.forEach((button) => button.addEventListener('click', () => {
            status = button.dataset.filter;
            page = 1;
            filters.forEach((filter) => filter.setAttribute('aria-pressed', String(filter === button)));
            list.replaceChildren();
            shown = '';
            previous.hidden = next.hidden = true;
            refreshList();
        }));
        previous.addEventListener('click', () => { page--; refreshList(); });
        next.addEventListener('click', () => { page++; refreshList(); });
        refreshList();
        setInterval(() => { refreshList(); chat.refresh(); }, pollInterval);
    }

    function chatSound(toggle, useRingtoneForMessages) {
        let audio;
        let nextToneAt = 0;
        let pendingInquiry = false;
        let pendingMessages = 0;
        let muted = sessionStorage.getItem('support-chat-muted') === 'true';

        function play(kind) {
            if (muted || audio?.state !== 'running') return;
            const start = Math.max(audio.currentTime, nextToneAt);
            const pauses = kind === 'inquiry' || useRingtoneForMessages ? [0, 0.38] : [0];
            nextToneAt = start + pauses.at(-1) + 0.32;
            for (const pause of pauses) {
                for (const [offset, frequency] of [[0, 660], [0.13, 880]]) {
                    const time = start + pause + offset;
                    const tone = audio.createOscillator();
                    const volume = audio.createGain();
                    tone.frequency.value = frequency;
                    volume.gain.setValueAtTime(0, time);
                    volume.gain.linearRampToValueAtTime(0.13, time + 0.015);
                    volume.gain.exponentialRampToValueAtTime(0.001, time + 0.14);
                    tone.connect(volume).connect(audio.destination);
                    tone.start(time);
                    tone.stop(time + 0.15);
                }
            }
        }

        function updateToggle() {
            if (!toggle) return;
            const enabled = !muted && audio?.state === 'running';
            const label = enabled ? 'Mute chat sounds' : 'Enable chat sounds';
            toggle.setAttribute('aria-label', label);
            toggle.title = label;
            toggle.querySelector('[data-sound-on]').toggleAttribute('hidden', !enabled);
            toggle.querySelector('[data-sound-off]').toggleAttribute('hidden', enabled);
        }

        // Browsers require a user gesture before an audio context can run.
        async function unlock() {
            if (muted) return;
            try {
                audio ??= new AudioContext();
                if (audio.state !== 'running') await audio.resume();
                updateToggle();
                if (pendingInquiry && audio.state === 'running') {
                    pendingInquiry = false;
                    play('inquiry');
                }
                if (audio.state === 'running') {
                    for (let i = 0; i < pendingMessages; i++) play('message');
                    pendingMessages = 0;
                }
            } catch {
                updateToggle();
            }
        }

        if (typeof AudioContext === 'function') {
            if (toggle) {
                toggle.hidden = false;
                toggle.addEventListener('click', () => {
                    muted = !muted && audio?.state === 'running';
                    sessionStorage.setItem('support-chat-muted', String(muted));
                    updateToggle();
                    if (!muted) unlock();
                });
            }
            document.addEventListener('click', (event) => {
                if (!toggle?.contains(event.target)) unlock();
            });
        }

        return (kind) => {
            if (kind === 'clear') {
                pendingInquiry = false;
            } else if (audio?.state === 'running') {
                play(kind);
            } else if (!muted) {
                if (kind === 'inquiry') pendingInquiry = true;
                if (kind === 'message') pendingMessages++;
            }
        };
    }

    const notification = document.querySelector('[data-support-notification]');
    if (notification) {
        const notice = notification.querySelector('[data-notice]');
        const noticeText = notification.querySelector('[data-notice-text]');
        let latest = 0;
        let lastRung = Number(sessionStorage.getItem('support-chat-last-rung')) || 0;
        let checking = false;
        notification.querySelector('[data-dismiss]').addEventListener('click', () => { notice.hidden = true; });

        async function checkQueue() {
            if (checking) return;
            checking = true;
            try {
                const { count, latest_id: latestId } = await request(notification.dataset.url);
                document.querySelectorAll('[data-support-count]').forEach((badge) => {
                    badge.hidden = count === 0;
                    badge.textContent = count;
                });
                if (latestId > latest) {
                    latest = latestId;
                    notice.hidden = false;
                }
                if (latestId > lastRung) {
                    lastRung = latestId;
                    sessionStorage.setItem('support-chat-last-rung', String(lastRung));
                    receiveSound('inquiry');
                }
                if (count === 0) {
                    notice.hidden = true;
                    receiveSound('clear');
                }
                if (!notice.hidden) {
                    const label = count === 1 ? '1 new chat inquiry' : count + ' chat inquiries waiting';
                    if (noticeText.textContent !== label) noticeText.textContent = label;
                }
            } catch {
                // Keep the last known queue display and retry on the next poll.
            } finally {
                checking = false;
            }
        }

        checkQueue();
        setInterval(checkQueue, pollInterval);
    }
})();
