<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Shared business rules for Healthberry Track (see FRS sections 05-09).
 */
class Hb
{
    public static function db(): BaseConnection
    {
        return db_connect();
    }

    /** IDs of users a given user may see: self + team for managers, everyone for super admin. null = unrestricted. */
    public static function scopeUserIds(array $user): ?array
    {
        if ($user['role'] === 'super_admin' || $user['role'] === 'sales_user') {
            return null;
        }
        $ids = [(int) $user['id']];
        if ($user['role'] === 'manager') {
            foreach (self::db()->table('users')->select('id')->where('manager_id', $user['id'])->get()->getResultArray() as $r) {
                $ids[] = (int) $r['id'];
            }
        }
        return $ids;
    }

    /** Valid calls for the day: unique doctors with a valid (checked-in/completed) visit. Chemist and repeat calls are ignored. */
    public static function dailyDoctorCount(int $userId, string $date): int
    {
        $row = self::db()->table('visits')
            ->select('COUNT(DISTINCT doctor_id) AS c')
            ->where('assigned_to', $userId)
            ->where('visit_date', $date)
            ->where('target_type', 'doctor')
            ->whereIn('status', ['checked_in', 'completed'])
            ->get()->getRowArray();
        return (int) ($row['c'] ?? 0);
    }

    public static function dailyTarget(): int
    {
        return (int) setting_val('daily_doctor_target', 6);
    }

    /** Approved sales amount for a user within a period. Draft/pending/rejected never count. */
    public static function approvedSales(int $userId, string $from, string $to, bool $includeTeam = false): float
    {
        $ids = [$userId];
        if ($includeTeam) {
            foreach (self::db()->table('users')->select('id')->where('manager_id', $userId)->get()->getResultArray() as $r) {
                $ids[] = (int) $r['id'];
            }
        }
        $row = self::db()->table('invoices')
            ->selectSum('total', 'amt')
            ->whereIn('field_user_id', $ids)
            ->where('status', 'approved')
            ->where('DATE(approved_at) >=', $from)
            ->where('DATE(approved_at) <=', $to)
            ->get()->getRowArray();
        return (float) ($row['amt'] ?? 0);
    }

    /** Current targets with progress for a user. */
    public static function targetProgress(int $userId, ?string $role = null): array
    {
        $today = date('Y-m-d');
        $rows  = self::db()->table('targets')
            ->where('user_id', $userId)
            ->where('period_end >=', $today)
            ->orderBy('period_start', 'ASC')
            ->get()->getResultArray();

        foreach ($rows as &$t) {
            $sales = self::approvedSales($userId, $t['period_start'], $t['period_end'], $role === 'manager');
            $amt   = (float) $t['amount'];
            $t['achieved']  = $sales;
            $t['remaining'] = max(0, $amt - $sales);
            $t['percent']   = $amt > 0 ? round($sales / $amt * 100, 1) : 0;
        }
        return $rows;
    }

    public static function logInvoice(int $invoiceId, string $action, ?array $old = null, ?array $new = null, ?string $reason = null): void
    {
        self::db()->table('invoice_history')->insert([
            'invoice_id' => $invoiceId,
            'actor_id'   => (int) session()->get('user_id') ?: null,
            'action'     => $action,
            'old_data'   => $old ? json_encode($old) : null,
            'new_data'   => $new ? json_encode($new) : null,
            'reason'     => $reason,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Replace invoice items from posted arrays and recompute total. Returns [items, total]. */
    public static function saveItems(int $invoiceId, array $productIds, array $qtys, ?array $prices = null): array
    {
        $db = self::db();
        $db->table('invoice_items')->where('invoice_id', $invoiceId)->delete();
        $items = [];
        $total = 0;
        foreach ($productIds as $i => $pid) {
            $qty = (int) ($qtys[$i] ?? 0);
            if (! $pid || $qty < 1) {
                continue;
            }
            $product = $db->table('products')->where('id', $pid)->where('is_active', 1)->get()->getRowArray();
            if (! $product) {
                continue;
            }
            $price = $prices !== null && isset($prices[$i]) && $prices[$i] !== '' ? (float) $prices[$i] : (float) $product['sale_price'];
            $line  = $qty * $price;
            $items[] = [
                'invoice_id' => $invoiceId,
                'product_id' => (int) $pid,
                'qty'        => $qty,
                'unit_price' => $price,
                'line_total' => $line,
            ];
            $total += $line;
        }
        if ($items) {
            $db->table('invoice_items')->insertBatch($items);
        }
        $db->table('invoices')->where('id', $invoiceId)->update(['total' => $total, 'updated_at' => date('Y-m-d H:i:s')]);
        return [$items, $total];
    }

    public static function invoiceItems(int $invoiceId): array
    {
        return self::db()->table('invoice_items ii')
            ->select('ii.*, p.name AS product_name, p.sku')
            ->join('products p', 'p.id = ii.product_id', 'left')
            ->where('ii.invoice_id', $invoiceId)
            ->get()->getResultArray();
    }

    /** Save an uploaded image into public/uploads/<dir>, returns relative path or null. */
    public static function saveImage($file, string $dir): ?string
    {
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        if (! in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }
        $target = FCPATH . 'uploads/' . $dir;
        if (! is_dir($target)) {
            mkdir($target, 0775, true);
        }
        $name = $file->getRandomName();
        $file->move($target, $name);
        return 'uploads/' . $dir . '/' . $name;
    }

    /**
     * Save an optional upload. Returns [path|null, error|null]: no file chosen => [null, null].
     *
     * @param list<string> $mimes
     */
    public static function saveUpload($file, string $dir, array $mimes, int $maxBytes, string $label): array
    {
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if (! $file->isValid() || $file->hasMoved()) {
            return [null, "$label could not be uploaded."];
        }
        if (! in_array($file->getMimeType(), $mimes, true)) {
            return [null, "$label has an unsupported file type."];
        }
        if ($file->getSize() > $maxBytes) {
            return [null, "$label is too large (max " . round($maxBytes / 1048576) . ' MB).'];
        }
        $target = FCPATH . 'uploads/' . $dir;
        if (! is_dir($target)) {
            mkdir($target, 0775, true);
        }
        $name = $file->getRandomName();
        $file->move($target, $name);

        return ['uploads/' . $dir . '/' . $name, null];
    }

    /** Label for the party (doctor or chemist) of a visit/invoice row. */
    public static function partyName(array $row): string
    {
        return $row['doctor_name'] ?? $row['chemist_name'] ?? '-';
    }
}
