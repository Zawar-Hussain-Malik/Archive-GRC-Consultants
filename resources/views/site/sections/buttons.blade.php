@if (!empty($buttons))
    <div class="button-row">
        @foreach ($buttons as $button)
            <a class="button button--{{ $button['variant'] ?? 'primary' }}" href="{{ $button['href'] ?? '#' }}">
                {{ $button['label'] ?? 'Learn more' }}
            </a>
        @endforeach
    </div>
@endif
