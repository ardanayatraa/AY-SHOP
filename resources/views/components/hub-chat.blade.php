{{-- MCP Hub embedded chat, only for signed-in users. The server hands the widget a short-lived,
     read-only API token for the current user, so the chat opens already signed in. --}}
@auth
    @php
        $hubChat = config('mcp-hub.embed');
        $hubToken = null;
        $storeChatToken = null;
        if (! empty($hubChat['script']) && ! empty($hubChat['widget'])) {
            $user = auth()->user();
            $cached = session('hub_chat');
            // One token per session, renewed in the last hour of its life; never shared between users.
            if (! is_array($cached) || ($cached['user'] ?? null) !== $user->id
                || ($cached['exp'] ?? 0) < now()->addHour()->timestamp) {
                $cached = [
                    'user' => $user->id,
                    'token' => $user->createToken('mcp-hub-chat', ['read'], now()->addHours(12))->plainTextToken,
                    'exp' => now()->addHours(12)->timestamp,
                ];
                session(['hub_chat' => $cached]);
            }
            $hubToken = $cached['token'];
        }
        if (! empty($hubChat['script']) && ! empty($hubChat['additional_widget'])) {
            $user = auth()->user();
            $cached = session('hub_store_chat');
            $abilities = $user->seller ? ['read', 'store:read'] : ['read'];
            if (! is_array($cached) || ($cached['user'] ?? null) !== $user->id
                || ($cached['abilities'] ?? null) !== $abilities
                || ($cached['exp'] ?? 0) < now()->addHour()->timestamp) {
                $cached = [
                    'user' => $user->id,
                    'abilities' => $abilities,
                    'token' => $user->createToken('mcp-hub-store-chat', $abilities, now()->addHours(12))->plainTextToken,
                    'exp' => now()->addHours(12)->timestamp,
                ];
                session(['hub_store_chat' => $cached]);
            }
            $storeChatToken = $cached['token'];
        }
        $adminChatToken = null;
        if (! empty($hubChat['script']) && ! empty($hubChat['admin_widget']) && auth()->user()->seller) {
            $user = auth()->user();
            $cached = session('hub_admin_chat');
            if (! is_array($cached) || ($cached['user'] ?? null) !== $user->id
                || ($cached['exp'] ?? 0) < now()->addHour()->timestamp) {
                $cached = [
                    'user' => $user->id,
                    'token' => $user->createToken('mcp-hub-admin-chat', ['read', 'store:read', 'store:write'], now()->addHours(12))->plainTextToken,
                    'exp' => now()->addHours(12)->timestamp,
                ];
                session(['hub_admin_chat' => $cached]);
            }
            $adminChatToken = $cached['token'];
        }
        $hubLang = in_array($hubChat['lang'] ?? null, ['id', 'en'], true) ? $hubChat['lang'] : null;
    @endphp
    @if ($hubToken)
        <script src="{{ $hubChat['script'] }}" data-widget="{{ $hubChat['widget'] }}" data-token="{{ $hubToken }}" @if ($hubLang) data-lang="{{ $hubLang }}" @endif async></script>
    @endif
    @if ($adminChatToken)
        {{-- Sellers only: the store admin assistant. It sits on the left (set in the Hub) and asks before any change. --}}
        <script src="{{ $hubChat['script'] }}" data-widget="{{ $hubChat['admin_widget'] }}" data-token="{{ $adminChatToken }}" @if ($hubLang) data-lang="{{ $hubLang }}" @endif async></script>
    @endif
    @if (! empty($hubChat['script']) && ! empty($hubChat['additional_widget']) && $hubChat['additional_widget'] !== ($hubChat['widget'] ?? null))
        {{-- The upstream loader uses a closed shadow root and fixed launcher coordinates.
             Use its iframe endpoint with a separate launcher to keep both buttons accessible. --}}
        <div id="additional-hub-chat">
            <style>
                #additional-hub-chat .chat-launcher { position:fixed;bottom:20px;right:88px;width:56px;height:56px;border-radius:50%;border:0;background:#18181b;color:#fff;cursor:pointer;box-shadow:0 6px 20px #0004;z-index:2147483646;display:flex;align-items:center;justify-content:center; }
                #additional-hub-chat .chat-launcher:focus-visible { outline:3px solid #d97706;outline-offset:3px; }
                #additional-hub-chat .chat-panel { position:fixed;bottom:88px;right:88px;width:380px;max-width:calc(100vw - 32px);height:600px;max-height:calc(100dvh - 110px);border-radius:16px;background:#fff;box-shadow:0 12px 40px #0004;z-index:2147483647;overflow:hidden; }
                #additional-hub-chat .chat-panel iframe { width:100%;height:calc(100% - 40px);border:0;display:block; }
                #additional-hub-chat .chat-close { height:40px;width:100%;border:0;background:#18181b;color:#fff;text-align:right;padding:0 16px;cursor:pointer; }
                @media(max-width:480px) { #additional-hub-chat .chat-panel { right:16px;bottom:88px; } }
            </style>
            <div id="additional-hub-chat-panel" class="chat-panel" role="dialog" aria-label="Chat toko" hidden>
                <button type="button" class="chat-close" aria-label="Tutup chat toko">Tutup &times;</button>
                <iframe title="Chat toko" data-src="{{ \Illuminate\Support\Str::beforeLast($hubChat['script'], '/embed.js') }}/w/{{ rawurlencode($hubChat['additional_widget']) }}#host={{ rawurlencode($storeChatToken) }}@if ($hubLang)&lang={{ $hubLang }}@endif" allow="clipboard-write"></iframe>
            </div>
            <button type="button" class="chat-launcher" aria-label="Buka chat toko" title="Chat toko" aria-controls="additional-hub-chat-panel" aria-expanded="false">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </button>
        </div>
        <script>
            (() => {
                const root = document.getElementById('additional-hub-chat');
                const panel = root.querySelector('.chat-panel');
                const launcher = root.querySelector('.chat-launcher');
                const close = root.querySelector('.chat-close');
                const frame = root.querySelector('iframe');
                function toggle(open) {
                    if (open && !frame.hasAttribute('src')) frame.src = frame.dataset.src;
                    panel.hidden = !open;
                    launcher.setAttribute('aria-expanded', String(open));
                    launcher.setAttribute('aria-label', open ? 'Tutup chat toko' : 'Buka chat toko');
                    if (open) close.focus();
                    else launcher.focus();
                }
                launcher.addEventListener('click', () => toggle(panel.hidden));
                close.addEventListener('click', () => toggle(false));
                document.addEventListener('keydown', event => {
                    if (event.key === 'Escape' && !panel.hidden) toggle(false);
                });
                window.addEventListener('message', event => {
                    if (event.source === frame.contentWindow && event.origin === new URL(frame.dataset.src).origin
                        && event.data?.hubEmbed === @json($hubChat['additional_widget']) && event.data.action === 'close') toggle(false);
                });
            })();
        </script>
    @endif
@endauth
