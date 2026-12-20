<svg class="contact-icon contact-icon--{{ $icon }}" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
    @switch($icon)
        @case('instagram')
            <rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.4" cy="6.7" r="1" fill="currentColor" stroke="none"/>
            @break
        @case('whatsapp')
            <path d="M21 11.7a9 9 0 0 1-13.4 7.9L3 21l1.4-4.5A9 9 0 1 1 21 11.7Z"/>
            <path fill="currentColor" stroke="none" d="M9.1 7.1c.2 0 .4.1.5.4l.9 2c.1.3 0 .5-.2.7l-.6.7c.7 1.5 1.8 2.5 3.4 3.1l.7-.9c.2-.2.4-.2.7-.1l2 .9c.3.1.4.3.3.6-.1 1.1-.8 1.8-2 1.9-1.6.2-4.1-1.1-5.7-2.9-1.6-1.8-2.2-3.4-2-4.5.2-1.1 1-2 2-1.9Z"/>
            @break
        @case('location')
            <path d="M19 10c0 5-7 11-7 11s-7-6-7-11a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.5"/>
            @break
        @case('email')
            <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>
            @break
        @case('website')
            <circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/>
            @break
    @endswitch
</svg>