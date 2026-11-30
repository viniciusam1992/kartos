<?php

namespace App\Enums;

enum AutomationAction: string
{
    case SET_START_DATE = 'set_start_date';
    case SET_DUE_DATE = 'set_due_date';
    case CLEAR_START_DATE = 'clear_start_date';
    case CLEAR_DUE_DATE = 'clear_due_date';
    case MARK_DONE = 'mark_done';
    case MARK_NOT_DONE = 'mark_not_done';
    case ARCHIVE = 'archive';
    case ADD_TAG = 'add_tag';

    public function label(): string
    {
        return __('app.automation.actions.' . $this->value . '.label');
    }

    public function logLabel(int $offset = 0, ?string $tagName = null): string
    {
        $key = 'app.log.automation_' . $this->value;

        if ($this->needsTag()) {
            return __($key, ['tag' => $tagName ?? __('app.automation.unknown_tag')]);
        }

        if ($this->needsOffset()) {
            return __($key, [
                'date' => today()->addDays($offset)->format(
                    str_starts_with(config('app.locale', 'pt_BR'), 'pt') ? 'd/m/Y' : 'm/d/Y'
                ),
            ]);
        }

        return __($key);
    }

    /**
     * Whether this action reads the day offset.
     */
    public function needsOffset(): bool
    {
        return in_array($this, [self::SET_START_DATE, self::SET_DUE_DATE], true);
    }

    public function needsTag(): bool
    {
        return $this === self::ADD_TAG;
    }

    /**
     * Plain-language sentence describing what the rule does to a card.
     */
    public function preview(int $offset = 0, ?string $tagName = null): string
    {
        if ($this->needsTag()) {
            return __('app.automation.actions.' . $this->value . '.preview', [
                'tag' => $tagName ?? __('app.automation.unknown_tag'),
            ]);
        }

        if (! $this->needsOffset()) {
            return __('app.automation.actions.' . $this->value . '.preview');
        }

        return __('app.automation.actions.' . $this->value . '.preview', [
            'date' => self::offsetLabel($offset),
        ]);
    }

    public static function offsetLabel(int $offset): string
    {
        return match (true) {
            $offset === 0 => __('app.automation.offset_today'),
            $offset === 1 => __('app.automation.offset_tomorrow'),
            $offset === 7 => __('app.automation.offset_next_week'),
            $offset === 14 => __('app.automation.offset_in_two_weeks'),
            default => __('app.automation.offset_days', ['days' => $offset]),
        };
    }

    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
