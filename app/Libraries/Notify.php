<?php

namespace App\Libraries;

/** In-app notifications. A row is one message for one recipient. */
class Notify
{
    public static function send(int $userId, string $type, string $title, string $body, ?string $link = null, ?int $actorId = null, ?string $entity = null, ?int $entityId = null): void
    {
        if ($userId <= 0 || ($actorId && $userId === $actorId)) {
            return;
        }
        db_connect()->table('notifications')->insert([
            'user_id'    => $userId,
            'actor_id'   => $actorId ?: null,
            'type'       => $type,
            'title'      => $title,
            'body'       => $body,
            'link'       => $link,
            'entity'     => $entity,
            'entity_id'  => $entityId,
            'is_read'    => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Every active Super Admin, except the person who caused the event. */
    public static function admins(string $type, string $title, string $body, ?string $link = null, ?int $actorId = null, ?string $entity = null, ?int $entityId = null): void
    {
        $rows = db_connect()->table('users')->select('id')->where('role', 'super_admin')->where('is_active', 1)->get()->getResultArray();
        foreach ($rows as $r) {
            self::send((int) $r['id'], $type, $title, $body, $link, $actorId, $entity, $entityId);
        }
    }

    public static function unread(int $userId): int
    {
        return db_connect()->table('notifications')->where('user_id', $userId)->where('is_read', 0)->countAllResults();
    }

    public static function recent(int $userId, int $limit = 50): array
    {
        return db_connect()->table('notifications')->where('user_id', $userId)->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
    }

    public static function markRead(int $id, int $userId): ?array
    {
        $db  = db_connect();
        $row = $db->table('notifications')->where('id', $id)->where('user_id', $userId)->get()->getRowArray();
        if (! $row) {
            return null;
        }
        if (! (int) $row['is_read']) {
            $db->table('notifications')->where('id', $id)->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
        }

        return $row;
    }

    public static function markAll(int $userId): void
    {
        db_connect()->table('notifications')->where('user_id', $userId)->where('is_read', 0)
            ->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
    }

    /** Close open alerts for one record once it has been decided. */
    public static function clear(string $entity, int $entityId): void
    {
        db_connect()->table('notifications')->where('entity', $entity)->where('entity_id', $entityId)->where('is_read', 0)
            ->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
    }
}
