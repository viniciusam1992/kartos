@props([
    'label' => null,
    'placeholder' => null,
    'none' => false,
    'noneLabel' => null,
    'required' => false,
    'disabled' => false,
    'options' => [],
    'iconOnly' => false,
    'live' => true,
])

@php
    $wireModel = $attributes->wire('model')?->value();
    $placeholder = $placeholder ?? $noneLabel ?? $label ?? '';
    $noneLabel = $noneLabel ?? $placeholder;
    $hasError = $wireModel !== null && $errors->has($wireModel);

    $normalized = collect($options ?? [])->map(function ($item, $key) {
        if (is_object($item)) {
            return [
                'value' => (string) ($item->id ?? $item->value ?? ''),
                'label' => (string) ($item->name ?? $item->label ?? ''),
                'emoji' => isset($item->emoji) ? (string) $item->emoji : null,
                'swatch' => isset($item->color) ? (string) $item->color : null,
                'icon' => isset($item->icon) ? (string) $item->icon : null,
                'iconColor' => isset($item->iconColor) ? (string) $item->iconColor : null,
            ];
        }

        if (is_array($item)) {
            if (array_key_exists('value', $item)) {
                return [
                    'value' => (string) ($item['value'] ?? ''),
                    'label' => (string) ($item['label'] ?? $item['value'] ?? ''),
                    'emoji' => $item['emoji'] ?? null,
                    'swatch' => $item['swatch'] ?? null,
                    'icon' => $item['icon'] ?? null,
                    'iconColor' => $item['iconColor'] ?? null,
                ];
            }

            $innerKey = (string) array_key_first($item);
            $innerLabel = (string) reset($item);

            return preg_match('/^#[0-9a-f]{3,8}$/i', $innerKey)
                ? ['value' => $innerKey, 'label' => $innerLabel, 'emoji' => null, 'swatch' => $innerKey]
                : ['value' => $innerKey, 'label' => $innerLabel, 'emoji' => $innerKey, 'swatch' => null];
        }

        if (! is_numeric($key)) {
            return preg_match('/^#[0-9a-f]{3,8}$/i', $key)
                ? ['value' => (string) $key, 'label' => (string) $item, 'emoji' => null, 'swatch' => (string) $key]
                : ['value' => (string) $key, 'label' => (string) $item, 'emoji' => (string) $key, 'swatch' => null];
        }

        return [
            'value' => (string) $item,
            'label' => (string) $item,
            'emoji' => null,
            'swatch' => null,
        ];
    })->values();

    if ($none) {
        $normalized = collect([['value' => '', 'label' => $noneLabel, 'emoji' => null, 'swatch' => null]])
            ->concat($normalized)
            ->values();
    }
@endphp

<div x-data="customSelect({
         placeholder: @js($placeholder),
         options: @js($normalized),
         value: @entangle($wireModel){{ $live ? '.live' : '' }},
         disabled: @json($disabled),
         iconOnly: @json($iconOnly),
     })"
     @click.outside="close(false)"
     @keydown.escape.window="close()"
     class="relative w-full {{ $attributes->get('class') }}">

    @if ($label)
        <label for="{{ $id = $attributes->get('id') }}" class="label">
            {{ $label }}@if ($required) <span class="text-red-500">*</span>@endif
        </label>
    @endif

    <button type="button"
            x-ref="button"
            @pointerdown="toggle()"
            @click="$event.detail === 0 && toggle()"
            @keydown="onKeydown($event)"
            role="combobox"
            aria-haspopup="listbox"
            :aria-expanded="open.toString()"
            {{ $disabled ? 'disabled' : '' }}
            class="input flex items-center justify-between gap-2 !text-left {{ $hasError ? 'input-error' : '' }} {{ $disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer' }}">

        <span class="flex min-w-0 items-center gap-2">
            @foreach ($normalized as $option)
                @if (! empty($option['icon'] ?? null))
                    <span class="shrink-0" x-show="String(value) === {{ json_encode($option['value']) }}">
                        <i data-lucide="{{ $option['icon'] }}" class="size-3.5 {{ $option['iconColor'] ?? '' }}"></i>
                    </span>
                @endif
            @endforeach
            <template x-if="selected().emoji">
                <span class="shrink-0 text-sm leading-none" x-text="selected().emoji"></span>
            </template>
            <template x-if="selected().swatch">
                <span class="shrink-0 rounded-full transition-all duration-100"
                      :class="iconOnly ? 'size-4 ring-2 ring-slate-100' : 'size-2.5'"
                      :style="{ backgroundColor: selected().swatch }"></span>
            </template>
            <span class="truncate"
                  :class="{ '!text-slate-400': !String(value) }"
                  x-show="!iconOnly || !selected().emoji"
                  x-text="selected().label"></span>
        </span>

        <i data-lucide="chevron-down"
           class="size-4 shrink-0 text-slate-400 transition-transform duration-200"
           :class="{ 'rotate-180': open }"></i>
    </button>

    <div x-show="open"
         x-cloak
         x-ref="panel"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 translate-y-1 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
         class="select-menu {{ $iconOnly ? 'select-menu-grid' : '' }}"
         role="listbox">

        @forelse ($normalized as $option)
            <button type="button"
                    role="option"
                    data-value="{{ $option['value'] }}"
                    data-label="{{ $option['label'] }}"
                    data-emoji="{{ $option['emoji'] ?? '' }}"
                    data-swatch="{{ $option['swatch'] ?? '' }}"
                    :data-active="highlight === {{ $loop->index }}"
                    :data-selected="String(value) === {{ json_encode($option['value']) }}"
                    @mouseenter="highlight = {{ $loop->index }}"
                    @keydown="onOptionKeydown($event, {{ $loop->index }})"
                    @click="selectValue({{ json_encode($option['value']) }})"
                    @if ($iconOnly) title="{{ $option['label'] }}" aria-label="{{ $option['label'] }}" @endif
                    class="select-option {{ $iconOnly ? 'select-option-icon' : '' }}">
                @if (! empty($option['icon'] ?? null))
                    <i data-lucide="{{ $option['icon'] }}" class="size-4 shrink-0 {{ $option['iconColor'] ?? '' }}"></i>
                @endif
                @if ($option['emoji'])
                    <span class="shrink-0 text-base leading-none">{{ $option['emoji'] }}</span>
                @endif
                @if ($option['swatch'])
                    <span class="size-4 shrink-0 rounded-full" style="background: {{ $option['swatch'] }};"></span>
                @endif
                @unless ($iconOnly)
                    <span class="truncate">{{ $option['label'] }}</span>
                    <i data-lucide="check" class="ml-auto size-4 shrink-0 transition-opacity duration-150"
                       x-show="String(value) === {{ json_encode($option['value']) }}"></i>
                @endunless
            </button>
        @empty
            <p class="select-empty">{{ __('app.common.no_options') }}</p>
        @endforelse
    </div>

    @if ($wireModel !== null && $errors->has($wireModel))
        <p class="mt-1 text-xs font-medium text-red-500">{{ $errors->first($wireModel) }}</p>
    @endif
</div>