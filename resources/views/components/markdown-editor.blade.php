@props([
    'name',
    'id' => null,
    'value' => '',
    'placeholder' => '',
    'live' => false,
    'debounce' => 700,
    'minHeight' => '240px',
    'maxHeight' => '520px',
])

@php
    $id = $id ?: $name;
    $model = $live ? "wire:model.live.debounce.{$debounce}ms" : 'wire:model';
@endphp

<div wire:ignore {{ $attributes->merge(['class' => 'markdown-editor']) }}>
    <textarea
        id="{{ $id }}"
        {{ $model }}="{{ $name }}"
        rows="8"
        placeholder="{{ $placeholder }}"
        data-markdown-editor-input
        data-markdown-min-height="{{ $minHeight }}"
        data-markdown-max-height="{{ $maxHeight }}"
        class="w-full rounded-xl border border-stone-300 px-4 py-3 text-sm shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200"
    >{{ $value }}</textarea>
</div>
