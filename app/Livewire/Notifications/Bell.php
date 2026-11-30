<?php

namespace App\Livewire\Notifications;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Bell extends Component
{
    public const DROPDOWN_LIMIT = 5;

    public int $unread = 0;

    public array $latest = [];

    public int $total = 0;

    public bool $allOpen = false;

    public int $allPage = 1;

    public int $allPerPage = 15;

    public array $allItems = [];

    public ?int $lastCount = null;

    public function mount()
    {
        $this->refresh();
    }

    public function refresh()
    {
        $user = Auth::user();

        $this->unread = $user->unreadNotifications()->count();

        $this->total = $user->notifications()->count();

        $notifications = $user->notifications()->latest()->limit(15)->get();

        $actors = $this->actorsFor($notifications);

        $this->latest = $notifications
            ->map(fn ($notification) => $this->formatNotification($notification, $actors))
            ->all();

        if ($this->lastCount !== null && $this->unread > $this->lastCount) {
            $payload = $this->latest[0] ?? [];

            $this->dispatch('notifications-updated', ...$payload);
        }

        $this->lastCount = $this->unread;
    }

    private function actorsFor(Collection $notifications): Collection
    {
        $actorIds = $notifications
            ->map(fn ($notification) => is_array($notification->data) ? ($notification->data['actor_id'] ?? null) : null)
            ->filter()
            ->unique()
            ->all();

        return User::whereIn('id', $actorIds)->get()->keyBy('id');
    }

    private function formatNotification($notification, Collection $actors): array
    {
        $actorId = is_array($notification->data) ? ($notification->data['actor_id'] ?? null) : null;

        return [
            'id' => $notification->id,
            'read_at' => $notification->read_at,
            'created_diff' => $notification->created_at->diffForHumans(),
            'created_group' => $this->createdGroupLabel($notification->created_at),
            'actor_avatar' => $actorId ? (($actors[$actorId] ?? null)?->avatarUrl() ?? '') : '',
            ...(is_array($notification->data) ? $notification->data : []),
        ];
    }

    private function createdGroupLabel($createdAt): string
    {
        if ($createdAt->isToday()) {
            return __('app.notifications.today');
        }

        if ($createdAt->isYesterday()) {
            return __('app.notifications.yesterday');
        }

        return $createdAt->format('d/m/Y');
    }

    public function openAll()
    {
        $this->allOpen = true;
        $this->allPage = 1;
        $this->allItems = $this->pageNotifications(1);
        $this->markAllRead();
    }

    public function closeAll()
    {
        $this->allOpen = false;
    }

    private function pageNotifications(int $page): array
    {
        $notifications = Auth::user()->notifications()
            ->latest()
            ->forPage($page, $this->allPerPage)
            ->get();

        $actors = $this->actorsFor($notifications);

        return $notifications
            ->map(fn ($notification) => $this->formatNotification($notification, $actors))
            ->all();
    }

    public function hasMoreNotifications(): bool
    {
        return $this->total > $this->allPage * $this->allPerPage;
    }

    public function loadMore()
    {
        if (! $this->allOpen) {
            return;
        }

        if (! $this->hasMoreNotifications()) {
            return;
        }

        $this->allPage++;
        $knownIds = array_column($this->allItems, 'id');

        foreach ($this->pageNotifications($this->allPage) as $notification) {
            if (! in_array($notification['id'], $knownIds, true)) {
                $this->allItems[] = $notification;
                $knownIds[] = $notification['id'];
            }
        }
    }

    public function markAllRead()
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);

        $this->refresh();
    }

    public function render()
    {
        return view('livewire.notifications.bell');
    }
}