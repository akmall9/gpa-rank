{{--
    Pemakaian:
        <x-alert />
        <x-alert type="warning" message="KHS kurang jelas." />
--}}
@props([
    'type' => null,
    'message' => null,
])

@php
    $resolvedType = $type;
    $resolvedMessage = $message;

    if (! $resolvedMessage) {
        if (session('success')) {
            $resolvedType = 'success';
            $resolvedMessage = session('success');
        } elseif (session('error')) {
            $resolvedType = 'error';
            $resolvedMessage = session('error');
        } elseif (session('warning')) {
            $resolvedType = 'warning';
            $resolvedMessage = session('warning');
        } elseif (session('status') && ! in_array(session('status'), ['profile-updated', 'password-updated', 'verification-link-sent'], true)) {
            $resolvedType = 'success';
            $resolvedMessage = session('status');
        }
    }

    $styles = match ($resolvedType) {
        'error' => 'border-rose-500/35 bg-rose-500/10 text-rose-200',
        'warning' => 'border-amber-400/35 bg-amber-400/10 text-amber-200',
        default => 'border-[#9EFF4D]/35 bg-[#9EFF4D]/10 text-[#D9FF9E]',
    };
@endphp

@if ($resolvedMessage)
    <div
        x-data="{ open: true }"
        x-show="open"
        x-transition
        {{ $attributes->merge(['class' => "flex items-center justify-between gap-4 rounded-2xl border px-4 py-3 text-sm font-medium {$styles}"]) }}
        role="alert"
    >
        <span>{{ $resolvedMessage }}</span>
        <button type="button" @click="open = false" class="rounded-lg p-1 text-current/70 transition hover:bg-white/10 hover:text-current" aria-label="Tutup pesan">
            ✕
        </button>
    </div>
@endif
