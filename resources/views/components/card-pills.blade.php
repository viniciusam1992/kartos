@props(['type' => null, 'priority' => null, 'system' => null, 'tags' => []])

@if ($priority || $type || $system || $tags)
    <div class="mt-3 flex flex-wrap items-center gap-1.5">
        @if ($priority)
            <span class="priority-chip" style="--priority-color: {{ $priority['color'] }};">
                <i data-lucide="flag" class="size-3"></i>
                <span class="card-pill-label">{{ $priority['name'] }}</span>
            </span>
        @endif
        @if ($system)
            <span class="tag-chip card-pill-system" style="--tag-color: {{ $system['color'] }};">
                @if ($system['icon'] ?? null)
                    <img src="{{ $system['icon'] }}" alt="{{ $system['name'] }}" class="size-3 object-contain">
                @elseif ($system['emoji'] ?? null) <span class="card-pill-system-emoji">{{ $system['emoji'] }}</span> @endif
                <span class="card-pill-label">{{ $system['name'] }}</span>
            </span>
        @endif
        @if ($type)
            <span class="tag-chip card-pill-type" style="--tag-color: {{ $type['color'] }};">
                @if ($type['emoji'] ?? null) <span>{{ $type['emoji'] }}</span> @endif
                <span class="card-pill-label">{{ $type['name'] }}</span>
            </span>
        @endif
        @foreach ($tags as $tag)
            <span class="tag-chip card-pill-tag" style="--tag-color: {{ $tag['color'] }};">
                @if ($tag['emoji'] ?? null) <span>{{ $tag['emoji'] }}</span> @endif
                <span class="card-pill-label">{{ $tag['name'] }}</span>
            </span>
        @endforeach
    </div>
@endif