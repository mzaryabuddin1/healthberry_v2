<?php

namespace App\Libraries;

/** Finds likely duplicate doctors (typos entered by field users) and merges them into one record. */
class DoctorMerge
{
    /** Name without titles / punctuation, for comparing. "Dr. Ayesha  Khan" => "ayesha khan". */
    public static function norm(string $name): string
    {
        $n = mb_strtolower($name);
        $n = preg_replace('/\b(dr|doctor|prof|professor|mr|mrs|ms)\b\.?/u', ' ', $n);
        $n = preg_replace('/[^\p{L}\p{N} ]+/u', ' ', $n);

        return trim((string) preg_replace('/\s+/u', ' ', $n));
    }

    private static function digits(?string $s): string
    {
        return substr((string) preg_replace('/\D+/', '', (string) $s), -9);
    }

    private static function similar(array $a, array $b): bool
    {
        // Same phone number => very likely the same person
        if (strlen($a['_tel']) >= 7 && $a['_tel'] === $b['_tel']) {
            return true;
        }
        $x = $a['_n'];
        $y = $b['_n'];
        if ($x === '' || $y === '') {
            return false;
        }
        // Same words in another order ("khan ayesha")
        $tx = explode(' ', $x);
        $ty = explode(' ', $y);
        sort($tx);
        sort($ty);
        $same = $tx === $ty;
        $len  = max(strlen($x), strlen($y));
        $lim  = $len >= 14 ? 3 : ($len >= 8 ? 2 : 1);
        $near = $same || levenshtein(substr($x, 0, 250), substr($y, 0, 250)) <= $lim;
        if (! $near) {
            return false;
        }
        // Names alone are not enough: the places must not clearly differ
        $placeA = mb_strtolower(trim(($a['city'] ?? '') . '|' . ($a['area'] ?? '')));
        $placeB = mb_strtolower(trim(($b['city'] ?? '') . '|' . ($b['area'] ?? '')));
        if (($a['city'] ?? '') && ($b['city'] ?? '') && mb_strtolower($a['city']) !== mb_strtolower($b['city'])) {
            return false;
        }
        if (($a['area'] ?? '') && ($b['area'] ?? '') && mb_strtolower($a['area']) !== mb_strtolower($b['area']) && levenshtein(substr($placeA, 0, 250), substr($placeB, 0, 250)) > 3) {
            return $a['_tel'] !== '' && $a['_tel'] === $b['_tel'];
        }

        return true;
    }

    /** @return list<list<array>> groups of 2+ doctors that look alike */
    public static function suggestions(int $limit = 40): array
    {
        $rows = db_connect()->table('doctors')->select('id, name, specialty, contact, clinic_name, area, city, status, created_at')
            ->where('merged_into', null)->where('status !=', 'rejected')->orderBy('id')->limit(2500)->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['_n']   = self::norm($r['name']);
            $r['_tel'] = self::digits($r['contact']);
        }
        unset($r);

        $parent = array_keys($rows);
        $find   = static function (int $i) use (&$parent, &$find): int {
            while ($parent[$i] !== $i) {
                $parent[$i] = $parent[$parent[$i]];
                $i = $parent[$i];
            }
            return $i;
        };
        $n = count($rows);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                if (abs(strlen($rows[$i]['_n']) - strlen($rows[$j]['_n'])) > 4 && ($rows[$i]['_tel'] === '' || $rows[$i]['_tel'] !== $rows[$j]['_tel'])) {
                    continue;
                }
                if (self::similar($rows[$i], $rows[$j])) {
                    $parent[$find($j)] = $find($i);
                }
            }
        }
        $groups = [];
        foreach ($rows as $i => $r) {
            $groups[$find($i)][] = $r;
        }
        $out = array_values(array_filter($groups, static fn ($g) => count($g) > 1));
        usort($out, static fn ($a, $b) => count($b) <=> count($a));

        return array_slice($out, 0, $limit);
    }

    /** Usage counts for the comparison screen. */
    public static function usage(array $ids): array
    {
        $db  = db_connect();
        $out = array_fill_keys($ids, ['visits' => 0, 'invoices' => 0, 'gifts' => 0, 'products' => 0]);
        foreach (['visits' => 'visits', 'invoices' => 'invoices', 'gifts' => 'gift_requests', 'products' => 'doctor_products'] as $k => $t) {
            foreach ($db->table($t)->select('doctor_id, COUNT(*) AS c')->whereIn('doctor_id', $ids)->groupBy('doctor_id')->get()->getResultArray() as $r) {
                $out[(int) $r['doctor_id']][$k] = (int) $r['c'];
            }
        }

        return $out;
    }

    /**
     * Merge $mergeIds into $keepId. Returns [ok, message].
     *
     * @param list<int> $mergeIds
     */
    public static function merge(int $keepId, array $mergeIds): array
    {
        $db       = db_connect();
        $mergeIds = array_values(array_diff(array_unique(array_map('intval', $mergeIds)), [$keepId]));
        if (! $mergeIds) {
            return [false, 'Choose at least one duplicate to merge into the record you keep.'];
        }
        $keep = $db->table('doctors')->where('id', $keepId)->get()->getRowArray();
        $dups = $db->table('doctors')->whereIn('id', $mergeIds)->get()->getResultArray();
        if (! $keep || count($dups) !== count($mergeIds)) {
            return [false, 'One of the selected doctors no longer exists.'];
        }
        if ($keep['merged_into'] !== null || array_filter($dups, static fn ($d) => $d['merged_into'] !== null)) {
            return [false, 'A selected doctor was already merged into another record.'];
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();

        // 1) fill blanks of the kept record from the duplicates (first non-empty wins)
        $fill = ['specialty', 'qualification', 'experience_years', 'patients_per_day', 'chemist_id', 'contact', 'email', 'clinic_name', 'city', 'area', 'address', 'clinic_days',
            'morning_from', 'morning_to', 'evening_from', 'evening_to', 'notes', 'lat', 'lng', 'nameplate_photo', 'clinic_photo'];
        $upd = [];
        foreach ($fill as $f) {
            if ($keep[$f] === null || $keep[$f] === '') {
                foreach ($dups as $d) {
                    if ($d[$f] !== null && $d[$f] !== '') {
                        $upd[$f] = $d[$f];
                        break;
                    }
                }
            }
        }
        $tags = $keep['other_specialities'] ?? '';
        foreach ($dups as $d) {
            $tags .= ',' . ($d['other_specialities'] ?? '');
            if ($d['specialty'] && mb_strtolower($d['specialty']) !== mb_strtolower((string) ($upd['specialty'] ?? $keep['specialty']))) {
                $tags .= ',' . $d['specialty'];
            }
        }
        $upd['other_specialities'] = PartySpec::cleanTags($tags) ?: null;
        $db->table('doctors')->where('id', $keepId)->update($upd + ['updated_at' => $now]);

        // 2) products: union
        $have = array_column($db->table('doctor_products')->select('product_id')->where('doctor_id', $keepId)->get()->getResultArray(), 'product_id');
        $add  = [];
        foreach ($db->table('doctor_products')->whereIn('doctor_id', $mergeIds)->get()->getResultArray() as $r) {
            if (! in_array($r['product_id'], $have, true)) {
                $have[] = $r['product_id'];
                $add[]  = ['doctor_id' => $keepId, 'product_id' => $r['product_id']];
            }
        }
        if ($add) {
            $db->table('doctor_products')->insertBatch($add);
        }
        $db->table('doctor_products')->whereIn('doctor_id', $mergeIds)->delete();

        // 3) move history to the kept record
        $moved = [];
        foreach (['visits', 'invoices', 'gift_requests', 'gift_stock_moves', 'visit_punches'] as $t) {
            $db->table($t)->whereIn('doctor_id', $mergeIds)->update(['doctor_id' => $keepId]);
            $moved[$t] = $db->affectedRows();
        }

        // 4) the same user may now have the same doctor twice on one day: cancel the extra *planned* visits
        $clash = $db->query("SELECT assigned_to, visit_date FROM visits WHERE doctor_id = ? AND status IN ('planned','pending_approval','checked_in','completed') GROUP BY assigned_to, visit_date HAVING COUNT(*) > 1", [$keepId])->getResultArray();
        $cancelled = 0;
        foreach ($clash as $c) {
            $rows = $db->table('visits')->where('doctor_id', $keepId)->where('assigned_to', $c['assigned_to'])->where('visit_date', $c['visit_date'])
                ->whereIn('status', ['planned', 'pending_approval', 'checked_in', 'completed'])->orderBy("FIELD(status,'completed','checked_in','planned','pending_approval')", '', false)->orderBy('id')->get()->getResultArray();
            array_shift($rows);
            foreach ($rows as $r) {
                if (in_array($r['status'], ['planned', 'pending_approval'], true)) {
                    $db->table('visits')->where('id', $r['id'])->update(['status' => 'cancelled', 'notes' => trim(($r['notes'] ?? '') . ' [Cancelled: duplicate doctor merged]'), 'updated_at' => $now]);
                    $cancelled++;
                }
            }
        }

        // 5) retire the duplicates (kept for history, never shown as active)
        $db->table('doctors')->whereIn('id', $mergeIds)->update(['status' => 'inactive', 'merged_into' => $keepId, 'merged_at' => $now, 'return_reason' => 'Merged into #' . $keepId, 'updated_at' => $now]);
        $db->transComplete();
        if (! $db->transStatus()) {
            return [false, 'The merge failed and nothing was changed.'];
        }

        audit('doctor', $keepId, 'merged', 'absorbed #' . implode(', #', $mergeIds));
        foreach ($mergeIds as $id) {
            audit('doctor', $id, 'merged_into', '#' . $keepId);
        }

        return [true, count($mergeIds) . ' duplicate(s) merged into ' . $keep['name'] . '. Moved ' . $moved['visits'] . ' visit(s), ' . $moved['invoices'] . ' invoice(s) and ' . $moved['gift_requests'] . ' gift request(s).' . ($cancelled ? ' ' . $cancelled . ' repeated planned visit(s) were cancelled.' : '')];
    }
}
