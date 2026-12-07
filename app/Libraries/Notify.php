<?php

namespace App\Libraries;

/** In-app notifications (the bell). Never throws: a failed notification must not break the action that caused it. */
class Notify
{
    /**
     * @param int|list<int> $userIds
     * @param string        $adminUrl link for back-office users (also used for managers)
     * @param string|null   $fieldUrl link for Field Users (they only have the mobile app)
     */
    public static function to($userIds, string $title, string $body = '', string $adminUrl = '', ?string $fieldUrl = null): void
    {
        try {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) $userIds))));
            $me  = (int) session()->get('user_id');
            $ids = array_values(array_diff($ids, [$me]));   // never notify yourself
            if (! $ids) {
                return;
            }
            $db    = db_connect();
            $roles = array_column($db->table('users')->select('id, role')->whereIn('id', $ids)->get()->getResultArray(), 'role', 'id');
            $now   = date('Y-m-d H:i:s');
            $rows  = [];
            foreach ($ids as $id) {
                $field = ($roles[$id] ?? '') === 'field_user';
                $url   = $field ? ($fieldUrl ?? '') : ($adminUrl !== '' ? $adminUrl : (string) $fieldUrl);
                $rows[] = ['user_id' => $id, 'title' => mb_substr($title, 0, 191), 'body' => $body !== '' ? mb_substr($body, 0, 500) : null, 'url' => $url !== '' ? $url : null, 'is_read' => 0, 'created_at' => $now];
            }
            $db->table('notifications')->insertBatch($rows);
        } catch (\Throwable $e) {
            log_message('error', 'Notify failed: ' . $e->getMessage());
        }
    }

    /** All active users with this role. */
    public static function role(string $role, string $title, string $body = '', string $adminUrl = '', ?string $fieldUrl = null): void
    {
        $ids = array_column(db_connect()->table('users')->select('id')->where('role', $role)->where('is_active', 1)->get()->getResultArray(), 'id');
        self::to($ids, $title, $body, $adminUrl, $fieldUrl);
    }

    /** The manager of a user, or the Super Admins when the user has none (or is a manager). */
    public static function approversOf(int $userId, string $title, string $body = '', string $adminUrl = '', ?string $fieldUrl = null): void
    {
        $u = db_connect()->table('users')->select('role, manager_id')->where('id', $userId)->get()->getRowArray();
        if ($u && $u['role'] === 'field_user' && $u['manager_id']) {
            self::to((int) $u['manager_id'], $title, $body, $adminUrl, $fieldUrl);
        } else {
            self::role('super_admin', $title, $body, $adminUrl, $fieldUrl);
        }
    }

    public static function unread(?int $userId = null): int
    {
        static $cache = [];
        $userId ??= (int) session()->get('user_id');
        if (! $userId) {
            return 0;
        }

        return $cache[$userId] ??= (int) db_connect()->table('notifications')->where('user_id', $userId)->where('is_read', 0)->countAllResults();
    }
}
