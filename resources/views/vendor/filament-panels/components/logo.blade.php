@if (filled($brand = filament()->getBrandName()))
    <div class="flex items-center gap-2">
        <img src="{{ asset('images/logo.png') }}" alt="{{ $brand }}" class="w-auto object-contain" style="height: 90px;">
        @if ($brand !== 'Laravel')
            <span class="text-xl font-bold leading-5 tracking-tight text-gray-950 dark:text-white">{{ $brand }}</span>
        @endif
    </div>
@else
    <img src="{{ asset('images/logo.png') }}" alt="Club Velocce" class="w-auto object-contain" style="height: 90px;">
@endif
