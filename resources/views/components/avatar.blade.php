@props([
    'user' => null,
    'name' => null,
    'src' => null,
    'size' => 'h-8 w-8',
    'textSize' => 'text-[0.6rem]',
    'variant' => 'gray',
    'class' => '',
    'title' => null,
    'style' => null,
])

@php
    $displayName = $name ?? ($user?->name ?? '?');
    $url = $src ?: ($user && method_exists($user, 'hasAvatar') && $user->hasAvatar()
        ? $user->avatarUrl()
        : null);
    $fallback = App\Support\Avatar::initials($displayName);

    $variantClass = match ($variant) {
        'dark' => 'avatar-dark',
        'kanban' => 'avatar-kanban',
        default => 'avatar-gray',
    };
    $classes = 'avatar-circle ' . $variantClass . ' ' . $size . ' ' . $textSize . ' ' . $class;
    $attrs = $title ? ' title="' . e($title) . '"' : '';
    $attrs .= $style ? ' style="' . e($style) . '"' : '';
@endphp

@if ($url)
    <img src="{{ $url }}" alt="{{ $displayName }}"{!! $attrs !!} class="{{ $classes }} object-cover">
@else
    <span{!! $attrs !!} class="{{ $classes }}">{{ $fallback }}</span>
@endif