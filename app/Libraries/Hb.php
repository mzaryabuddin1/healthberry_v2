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

    /** City stored on the user. Empty when none is set. */
    public static function userCity(int $userId): string
    {
        $row = self::db()->table('users')->select('city')->where('id', $userId)->get()->getRowArray();

        return trim((string) ($row['city'] ?? ''));
    }

    /** City to plan in: the one asked for, else the user's own. Returns [city, all cities that have active doctors]. */
    public static function planCity(int $userId, string $asked): array
    {
        $own    = self::userCity($userId);
        $cities = array_column(self::db()->table('doctors')->select('city')->distinct()->where('status', 'active')->where('city IS NOT NULL', null, false)->where('city !=', '')->get()->getResultArray(), 'city');
        if ($own !== '' && ! in_array($own, $cities, true)) {
            $cities[] = $own;
        }
        sort($cities);
        $city = in_array($asked, $cities, true) ? $asked : ($own !== '' ? $own : ($cities[0] ?? ''));

        return [$city, $cities];
    }

    public static function cityDoctors(string $city): array
    {
        return $city === '' ? [] : self::db()->table('doctors d')->select('d.id, d.name, d.specialty, d.area, d.city, d.clinic_name, d.lat, d.lng, c.shop_name AS chemist_name')->join('chemists c', 'c.id = d.chemist_id', 'left')->where('d.status', 'active')->where('d.city', $city)->orderBy('d.name')->get()->getResultArray();
    }

    /** Every active doctor, for a field user who is not limited to one city. */
    public static function activeDoctors(): array
    {
        return self::db()->table('doctors d')->select('d.id, d.name, d.specialty, d.area, d.city, d.clinic_name, d.lat, d.lng, c.shop_name AS chemist_name')->join('chemists c', 'c.id = d.chemist_id', 'left')->where('d.status', 'active')->orderBy('d.name')->get()->getResultArray();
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

    /** Daily doctor-call target of one user; without a user, the default given to new users. */
    public static function dailyTarget(?int $userId = null): int
    {
        if ($userId) {
            $row = self::db()->table('users')->select('daily_call_target')->where('id', $userId)->get()->getRowArray();
            if ($row && (int) $row['daily_call_target'] > 0) {
                return (int) $row['daily_call_target'];
            }
        }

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

    /**
     * Sales target for one calendar month ("YYYY-MM"), for the users in $ids (null = everyone).
     * A manager's target already covers the team, so their field users' targets are not added on top of it.
     * A target running over several months counts only the share of days that fall in this month.
     */
    public static function monthTarget(string $ym, ?array $ids = null): float
    {
        $from = $ym . '-01';
        $to   = date('Y-m-t', strtotime($from));
        $q    = self::db()->table('targets t')->select('t.*, u.role, u.manager_id')->join('users u', 'u.id = t.user_id')
            ->where('t.period_start <=', $to)->where('t.period_end >=', $from)->orderBy('t.id');
        if ($ids !== null) {
            $q->whereIn('t.user_id', $ids ?: [0]);
        }
        $rows = [];
        foreach ($q->get()->getResultArray() as $t) {
            $rows[$t['user_id'] . '|' . $t['period_start'] . '|' . $t['period_end']] = $t;   // set again for the same period = replaced
        }
        $managers = [];
        foreach ($rows as $t) {
            if ($t['role'] === 'manager') {
                $managers[(int) $t['user_id']] = true;
            }
        }
        $days  = static fn (string $a, string $b): int => (int) round((strtotime($b) - strtotime($a)) / 86400) + 1;
        $total = 0.0;
        foreach ($rows as $t) {
            if ($t['role'] === 'field_user' && isset($managers[(int) $t['manager_id']])) {
                continue;
            }
            $total += (float) $t['amount'] * $days(max($from, $t['period_start']), min($to, $t['period_end'])) / $days($t['period_start'], $t['period_end']);
        }
        return round($total);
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

    /** Discount percent from a sale form. -1 means the value is not between 0 and 100. */
    public static function discountPercent($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        if (! is_numeric($value)) {
            return -1.0;
        }
        $n = round((float) $value, 2);

        return ($n < 0 || $n > 100) ? -1.0 : $n;
    }

    /** Replace invoice items from posted arrays and recompute total. Returns [items, total].
     *  Without an explicit price, the unit price is the product trade price (TP).
     *  $discount is a percent taken off the TP total. Null keeps the discount already stored. */
    public static function saveItems(int $invoiceId, array $productIds, array $qtys, ?array $prices = null, $discount = null, array $bonuses = []): array
    {
        $db = self::db();
        $db->table('invoice_items')->where('invoice_id', $invoiceId)->delete();
        $items = [];
        $gross = 0;
        foreach ($productIds as $i => $pid) {
            $qty = (int) ($qtys[$i] ?? 0);
            if (! $pid || $qty < 1) {
                continue;
            }
            $product = $db->table('products')->where('id', $pid)->where('is_active', 1)->get()->getRowArray();
            if (! $product) {
                continue;
            }
            if ($prices !== null && isset($prices[$i]) && $prices[$i] !== '') {
                $price = (float) $prices[$i];
            } elseif ($product['tp'] === null || $product['tp'] === '') {
                continue;
            } else {
                $price = (float) $product['tp'];
            }
            $line  = round($qty * $price, 2); // bonus units are free: only qty is priced
            $items[] = [
                'invoice_id' => $invoiceId,
                'product_id' => (int) $pid,
                'qty'        => $qty,
                'bonus'      => max(0, min(100000, (int) ($bonuses[$i] ?? 0))),
                'unit_price' => $price,
                'line_total' => $line,
            ];
            $gross += $line;
        }
        if ($discount === null) {
            $discount = (float) ($db->table('invoices')->select('discount')->where('id', $invoiceId)->get()->getRow('discount') ?? 0);
        }
        $discount = max(0, min(100, (float) $discount));
        $total    = round($gross * (1 - $discount / 100), 2);
        if ($items) {
            $db->table('invoice_items')->insertBatch($items);
        }
        $db->table('invoices')->where('id', $invoiceId)->update([
            'discount' => $discount, 'total' => $total, 'updated_at' => date('Y-m-d H:i:s'),
        ]);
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
        if (! in_array(self::imageMime($file), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }
        $target = FCPATH . 'uploads/' . $dir;
        if (! is_dir($target) && ! @mkdir($target, 0775, true) && ! is_dir($target)) {
            return null;
        }
        if (! is_writable($target)) {
            return null;
        }
        try {
            $name = $file->getRandomName();
            $file->move($target, $name);
        } catch (\Throwable $e) {
            log_message('error', 'Image save failed: ' . $e->getMessage());

            return null;
        }

        return 'uploads/' . $dir . '/' . $name;
    }

    /** Mime from the file itself. Falls back to the image header when the server reports a generic type. */
    public static function imageMime($file): string
    {
        $mime = strtolower((string) $file->getMimeType());
        if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return $mime;
        }
        $path = method_exists($file, 'getTempName') ? $file->getTempName() : $file->getRealPath();
        $head = is_string($path) && is_file($path) ? (string) file_get_contents($path, false, null, 0, 16) : '';
        if (str_starts_with($head, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if (str_starts_with($head, "\x89PNG\r\n\x1A\n")) {
            return 'image/png';
        }
        if (str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP') {
            return 'image/webp';
        }

        return $mime;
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

    /**
     * Save a profile photo as a 400x400 JPEG in public/uploads/avatars.
     * Returns [path|null, error|null]: no file chosen => [null, null].
     */
    public static function saveAvatar($file): array
    {
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if (! $file->isValid() || $file->hasMoved()) {
            return [null, 'The photo could not be uploaded. It may be too large.'];
        }
        if (! in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return [null, 'The photo must be a JPG, PNG or WebP image.'];
        }
        $size = @getimagesize($file->getTempName());
        if (! $size || $file->getSize() > 8 * 1048576 || $size[0] * $size[1] > 40_000_000) {
            return [null, 'The photo is too large (max 8 MB).'];
        }
        if (! is_dir(FCPATH . 'uploads/avatars')) {
            mkdir(FCPATH . 'uploads/avatars', 0775, true);
        }
        $path = 'uploads/avatars/' . bin2hex(random_bytes(16)) . '.jpg';
        try {
            \Config\Services::image('gd', null, false)->withFile($file->getTempName())
                ->reorient(true)->fit(400, 400, 'center')->convert(IMAGETYPE_JPEG)->save(FCPATH . $path, 85);
        } catch (\Throwable $e) {
            log_message('error', 'Avatar upload failed: ' . $e->getMessage());
            return [null, 'The photo could not be read. Try another image.'];
        }
        return [$path, null];
    }

    /** Set (or clear, with null) a user's profile photo and delete the file it replaces. */
    public static function setUserPhoto(int $userId, ?string $path): void
    {
        $db  = self::db();
        $old = $db->table('users')->select('photo')->where('id', $userId)->get()->getRowArray()['photo'] ?? null;
        $db->table('users')->where('id', $userId)->update(['photo' => $path, 'updated_at' => date('Y-m-d H:i:s')]);
        if ($old && $old !== $path && str_starts_with($old, 'uploads/avatars/') && is_file(FCPATH . $old)) {
            unlink(FCPATH . $old);
        }
        audit('user', $userId, $path ? 'photo_changed' : 'photo_removed');
    }

    /** Label for the party (doctor or chemist) of a visit/invoice row. */
    public static function partyName(array $row): string
    {
        return $row['doctor_name'] ?? $row['chemist_name'] ?? '-';
    }
}
