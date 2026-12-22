@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-xs font-bold uppercase tracking-wider text-zinc-300']) }}>
    {{ $value ?? $slot }}
</label>
