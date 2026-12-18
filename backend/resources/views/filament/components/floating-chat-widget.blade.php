@if(auth()->check() && auth()->user()->can('view_admin_chat'))
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/admin-pages/index.jsx'])

    @php
        $widgetProps = [
            'csrfToken' => csrf_token(),
            'initialUnreadCount' => \App\Filament\Pages\AdminChatPage::unreadCountForUser(auth()->user()),
            'fullPageUrl' => '/admin/chat',
            'endpoints' => [
                'unreadCount' => '/admin/chat-api/unread-count',
                'bootstrap' => '/admin/chat-api/bootstrap',
                'messagesBase' => '/admin/chat-api/rooms',
                'startDm' => '/admin/chat-api/dm',
                'createChannel' => '/admin/chat-api/channels',
            ],
        ];
    @endphp

    <script id="admin-chat-widget-props" type="application/json">
        @json($widgetProps)
    </script>

    <div id="admin-chat-widget-root" wire:ignore></div>
@endif
