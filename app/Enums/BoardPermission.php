<?php

namespace App\Enums;

enum BoardPermission: string
{
    case CREATE_COLUMN = 'create_column';
    case EDIT_COLUMN = 'edit_column';
    case DELETE_COLUMN = 'delete_column';
    case CREATE_CARD = 'create_card';
    case CREATE_VERSION = 'create_version';
    case EDIT_CARD = 'edit_card';
    case MOVE_CARD_ANY = 'move_card_any';
    case CONCLUDE_CARD = 'conclude_card';
    case ARCHIVE_CARD = 'archive_card';
    case DELETE_CARD = 'delete_card';
    case MOVE_COPY_BETWEEN_BOARDS = 'move_copy_between_boards';
    case ATTACH_ANY = 'attach_any';
    case MANAGE_CHECKLIST_ANY = 'manage_checklist_any';
    case TOGGLE_CHECKLIST_ANY = 'toggle_checklist_any';
    case VIEW_HISTORY = 'view_history';
    case EDIT_BOARD = 'edit_board';
    case CHANGE_WALLPAPER = 'change_wallpaper';
    case MANAGE_TAGS = 'manage_tags';
    case MANAGE_SYSTEMS = 'manage_systems';
    case MANAGE_PRIORITIES = 'manage_priorities';
    case MANAGE_TYPES = 'manage_types';
    case VIEW_REPORTS = 'view_reports';
    case MANAGE_MEMBERS = 'manage_members';
    case MANAGE_PERMISSIONS = 'manage_permissions';
    case DELETE_BOARD = 'delete_board';

    public function label(): string
    {
        return __('app.permissions.' . $this->value);
    }

    public function group(): string
    {
        return match ($this) {
            self::CREATE_CARD, self::CREATE_VERSION, self::EDIT_CARD, self::MOVE_CARD_ANY,
            self::CONCLUDE_CARD, self::ARCHIVE_CARD, self::DELETE_CARD, self::MOVE_COPY_BETWEEN_BOARDS => 'tasks',
            self::ATTACH_ANY, self::MANAGE_CHECKLIST_ANY, self::TOGGLE_CHECKLIST_ANY, self::VIEW_HISTORY => 'collaboration',
            self::CREATE_COLUMN, self::EDIT_COLUMN, self::DELETE_COLUMN => 'columns',
            self::EDIT_BOARD, self::CHANGE_WALLPAPER, self::MANAGE_TAGS, self::MANAGE_SYSTEMS,
            self::MANAGE_PRIORITIES, self::MANAGE_TYPES, self::VIEW_REPORTS => 'board',
            default => 'other',
        };
    }

    /**
     * @return array<string, array<int, BoardPermission>>
     */
    public static function configurableGroups(): array
    {
        $groups = [];
        foreach (self::configurable() as $permission) {
            $groups[$permission->group()][] = $permission;
        }

        return $groups;
    }

    /**
     * Permissions that are automatically granted to board admins.
     *
     * @return array<int, BoardPermission>
     */
    public static function adminPermissions(): array
    {
        return self::cases();
    }

    /**
     * Default permissions granted to new regular members.
     * Base member rules apply without extra permissions.
     *
     * @return array<int, BoardPermission>
     */
    public static function defaultMemberPermissions(): array
    {
        return [];
    }

    /**
     * Permissions that can be configured for members in the UI.
     *
     * @return array<int, BoardPermission>
     */
    public static function configurable(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $p) => ! in_array($p, [
                self::MANAGE_MEMBERS,
                self::MANAGE_PERMISSIONS,
                self::DELETE_BOARD,
            ], true)
        ));
    }

    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}