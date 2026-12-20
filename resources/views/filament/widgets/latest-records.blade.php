<x-filament-widgets::widget class="fi-wi-table samudera-latest-records">
    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\Widgets\View\WidgetsRenderHook::TABLE_WIDGET_START, scopes: static::class) }}

    {{ $this->table }}

    @if ($allUrl)
        <div class="samudera-latest-records-actions">
            <x-filament::button tag="a" :href="$allUrl" outlined icon="heroicon-m-arrow-right" icon-position="after">
                {{ $allLabel }}
            </x-filament::button>
        </div>
    @endif

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\Widgets\View\WidgetsRenderHook::TABLE_WIDGET_END, scopes: static::class) }}
</x-filament-widgets::widget>