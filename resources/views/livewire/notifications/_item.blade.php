@php
    $notificationKind = $notification['category'] ?? 'mention';
    $notificationActor = $notification['actor_name'] ?? '';
    $notificationCard = $notification['card_title'] ?? '';
    $notificationBoard = $notification['board_name'] ?? '';
    if ($notificationKind === 'assignment') {
        $notificationRole = in_array($notification['role'] ?? 'developer', ['tester', 'responsible'], true)
            ? $notification['role']
            : 'developer';
        $notificationAction = ! empty($notification['assigned']) ? 'assigned' : 'unassigned';
        $notificationMessage = __("app.notifications.{$notificationAction}_{$notificationRole}", [
            'actor' => $notificationActor,
            'card' => $notificationCard,
        ]);
        $notificationIcon = ! empty($notification['assigned']) ? 'user-check' : 'user-minus';
        $notificationIconClass = ! empty($notification['assigned'])
            ? 'bg-emerald-50 text-emerald-600'
            : 'bg-amber-50 text-amber-600';
        $avatarVariant = ! empty($notification['assigned']) ? 'dark' : 'gray';
    } elseif ($notificationKind === 'reaction') {
        $notificationMessage = __('app.notifications.reaction', [
            'actor' => $notificationActor,
            'card' => $notificationCard,
            'emoji' => $notification['emoji'] ?? '',
        ]);
        $notificationIcon = 'smile-plus';
        $notificationIconClass = 'bg-slate-100 text-slate-600';
        $avatarVariant = 'gray';
    } elseif ($notificationKind === 'attachment') {
        $notificationMessage = __('app.notifications.attachment', [
            'actor' => $notificationActor,
            'card' => $notificationCard,
        ]);
        $notificationIcon = 'paperclip';
        $notificationIconClass = 'bg-violet-50 text-violet-600';
        $avatarVariant = 'gray';
    } elseif ($notificationKind === 'description') {
        $notificationMessage = __('app.notifications.description', [
            'actor' => $notificationActor,
            'card' => $notificationCard,
        ]);
        $notificationIcon = 'file-text';
        $notificationIconClass = 'bg-cyan-50 text-cyan-700';
        $avatarVariant = 'gray';
    } else {
        $notificationMessage = __('app.notifications.mention', [
            'actor' => $notificationActor,
            'card' => $notificationCard,
        ]);
        $notificationIcon = 'at-sign';
        $notificationIconClass = 'bg-sky-50 text-sky-600';
        $avatarVariant = 'kanban';
    }
    $notificationUrl = $notification['url'] ?? '#';
@endphp
<a href="{{ $notificationUrl }}"
   role="listitem"
   class="group flex items-start gap-3 px-2 py-3 transition">
    <span class="relative shrink-0">
        <x-avatar :name="$notificationActor" :src="$notification['actor_avatar'] ?? null" size="h-9 w-9" variant="{{ $avatarVariant }}" :title="$notificationActor" />
        <span class="absolute bottom-0 right-0 flex size-4 items-center justify-center rounded-full {{ $notificationIconClass }}"
              style="border: 1.5px solid var(--kanban-surface)">
            <i data-lucide="{{ $notificationIcon }}" class="size-2"></i>
        </span>
    </span>
    <span class="min-w-0 flex-1">
        <p class="text-sm font-medium leading-snug text-slate-800">{{ $notificationMessage }}</p>
        <p class="mt-1 flex items-center gap-1 text-xs text-slate-400">
            <span>{{ $notification['created_diff'] ?? '' }}</span>
            @if ($notificationBoard)
                <i data-lucide="folder" class="size-3 shrink-0"></i>
                <span class="truncate">{{ $notificationBoard }}</span>
            @endif
        </p>
    </span>
    @if (empty($notification['read_at']))
        <span class="mt-1 size-2 shrink-0 rounded-full bg-red-500"></span>
    @endif
</a>