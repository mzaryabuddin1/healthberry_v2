<?php

namespace App\Libraries;

use App\Controllers\Admin\Parties;

/**
 * Single source of truth for the Doctor / Chemist form: used by the admin form,
 * the field-app form, validation and persistence.
 *
 * Field: [name, label, type, required, options]
 * Types: text, tel, email, number, textarea, days, time, datalist, pills (tag input), city (cities dropdown),
 *        chemist (active chemists dropdown). For 'number' fields, options is the highest value allowed.
 */
class PartySpec
{
    public const SPECIALITIES = [
        'General Physician', 'Cardiologist', 'Dermatologist', 'Pediatrician', 'Gynecologist', 'Orthopedic Surgeon',
        'ENT Specialist', 'Neurologist', 'Psychiatrist', 'Urologist', 'Gastroenterologist', 'Endocrinologist',
        'Pulmonologist', 'Ophthalmologist', 'Dentist', 'Diabetologist', 'Nephrologist', 'Oncologist', 'Radiologist',
    ];

    public const DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

    public static function fields(string $type): array
    {
        if ($type === 'doctors') {
            return [
                ['name', 'Doctor name', 'text', true],
                ['specialty', 'Primary speciality', 'datalist', true, self::specialities()],
                ['other_specialities', 'Other specialities', 'pills', false, self::specialities()],
                ['qualification', 'Qualification (e.g. MBBS, FCPS)', 'text', false],
                ['experience_years', 'Experience (years)', 'number', false, 79],
                ['patients_per_day', 'No. of patients per day', 'number', false, 1000],
                ['contact', 'Contact / mobile', 'tel', false],
                ['email', 'Email', 'email', false],
                ['clinic_name', 'Clinic / hospital name', 'text', true],
                ['activity', 'Activity', 'yesno', false],
                ['chemist_id', 'Chemist', 'chemist', false],
                ['city', 'City', 'city', false],
                ['area', 'Area', 'text', true],
                ['address', 'Full address (optional)', 'textarea', false],
                ['clinic_days', 'Clinic days', 'days', false],
                ['morning_from', 'Morning timing - from', 'time', false],
                ['morning_to', 'Morning timing - to', 'time', false],
                ['evening_from', 'Evening timing - from', 'time', false],
                ['evening_to', 'Evening timing - to', 'time', false],
                ['notes', 'Notes (best time to meet, preferences...)', 'textarea', false],
            ];
        }
        return [
            ['shop_name', 'Shop name', 'text', true],
            ['owner_name', 'Owner name', 'text', false],
            ['contact', 'Contact / mobile', 'tel', true],
            ['phone', 'Shop phone', 'tel', false],
            ['email', 'Email', 'email', false],
            ['city', 'City', 'city', false],
            ['area', 'Area', 'text', true],
            ['address', 'Full address (optional)', 'textarea', false],
            ['open_days', 'Open days', 'days', false],
            ['open_from', 'Opens at', 'time', false],
            ['open_to', 'Closes at', 'time', false],
            ['notes', 'Notes', 'textarea', false],
        ];
    }

    public static function names(string $type): array
    {
        return array_merge(array_column(self::fields($type), 0), ['lat', 'lng']);
    }

    /** Validation rules. Photos are only mandatory for the Field User app (they are on site). */
    public static function rules(string $type): array
    {
        $rules = [];
        foreach (self::fields($type) as $f) {
            $r = [];
            if ($f[3]) {
                $r[] = 'required';
            } else {
                $r[] = 'permit_empty';
            }
            if ($f[2] === 'email') {
                $r[] = 'valid_email';
            }
            if ($f[2] === 'number') {
                $r[] = 'is_natural|less_than_equal_to[' . $f[4] . ']';
            }
            if ($f[2] === 'text' || $f[2] === 'tel' || $f[2] === 'city') {
                $r[] = 'max_length[191]';
            }
            if ($f[2] === 'yesno') {
                $r[] = 'in_list[0,1]';
            }
            if ($f[2] === 'chemist') {
                $r[] = 'is_not_unique[chemists.id]';
            }
            $rules[$f[0]] = implode('|', $r);
        }
        $rules['lat'] = 'required|decimal|greater_than_equal_to[-90]|less_than_equal_to[90]';
        $rules['lng'] = 'required|decimal|greater_than_equal_to[-180]|less_than_equal_to[180]';
        return $rules;
    }

    public static function messages(string $type): array
    {
        $msgs = [
            'lat' => ['required' => 'Please set the map pin (click on the map).', 'decimal' => 'Map pin is invalid.'],
            'lng' => ['required' => 'Please set the map pin (click on the map).', 'decimal' => 'Map pin is invalid.'],
        ];
        foreach (self::fields($type) as $f) {
            $msgs[$f[0]] = ['required' => $f[1] . ' is required.'];
        }
        return $msgs;
    }

    /** Collect a DB row from posted data. */
    public static function collect(string $type, array $post): array
    {
        $row = [];
        foreach (self::names($type) as $n) {
            $v = $post[$n] ?? null;
            if (is_array($v)) {
                $v = implode(',', array_intersect($v, self::DAYS));
            }
            if ($n === 'other_specialities' && is_string($v)) {
                $v = self::cleanTags($v);
            }
            $v = is_string($v) ? trim($v) : $v;
            $row[$n] = ($v === '' || $v === null) ? null : $v;
        }
        if ($type === 'doctors') {
            $row['activity'] = (string) ($row['activity'] ?? '1') === '0' ? 0 : 1;   // Yes unless the form says No
            if (is_string($row['specialty'] ?? null)) {
                $row['specialty'] = self::canonicalSpeciality($row['specialty']);
            }
            if (is_string($row['other_specialities'] ?? null)) {
                $tags = [];
                foreach (explode(',', $row['other_specialities']) as $tag) {
                    $tags[] = self::canonicalSpeciality($tag);
                }
                $row['other_specialities'] = self::cleanTags(implode(',', array_filter($tags))) ?: null;
            }
        }
        return $row;
    }

    /** Speciality suggestions for the doctor form, read from the JSON list. */
    public static function specialities(): array
    {
        return self::loadSpecialities();
    }

    /** Add any new doctor speciality to the JSON list. Existing names are left as they are. */
    public static function rememberDoctorSpecialities(array $row): void
    {
        $names = [];
        if (! empty($row['specialty'])) {
            $names[] = (string) $row['specialty'];
        }
        foreach (explode(',', (string) ($row['other_specialities'] ?? '')) as $tag) {
            $names[] = $tag;
        }
        self::addSpecialities($names);
    }

    /** Use the spelling already stored in the JSON list when the typed name only differs by case. */
    public static function canonicalSpeciality(string $name): ?string
    {
        $name = self::cleanSpeciality($name);
        if ($name === '') {
            return null;
        }
        $key = mb_strtolower($name);
        foreach (self::loadSpecialities() as $known) {
            if (mb_strtolower($known) === $key) {
                return $known;
            }
        }

        return $name;
    }

    private static function specialityFile(): string
    {
        return rtrim(WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'specialities.json';
    }

    private static function starterSpecialities(): array
    {
        $path = APPPATH . 'Data' . DIRECTORY_SEPARATOR . 'specialities.json';
        $raw  = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return self::uniqueSpecialities(is_array($raw) ? $raw : self::SPECIALITIES);
    }

    /** @return list<string> */
    private static function loadSpecialities(): array
    {
        $file = self::specialityFile();
        if (! is_file($file)) {
            self::writeSpecialities($file, self::seedSpecialities());
        }
        $raw = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return self::uniqueSpecialities(is_array($raw) ? $raw : self::starterSpecialities());
    }

    /** Starter list, plus specialities already saved on doctors, so old names still appear. */
    private static function seedSpecialities(): array
    {
        $list = self::starterSpecialities();
        try {
            $rows = db_connect()->table('doctors')->select('specialty, other_specialities')->get()->getResultArray();
        } catch (\Throwable $e) {
            return $list;
        }
        foreach ($rows as $row) {
            $list[] = (string) ($row['specialty'] ?? '');
            foreach (explode(',', (string) ($row['other_specialities'] ?? '')) as $tag) {
                $list[] = $tag;
            }
        }

        return self::uniqueSpecialities($list);
    }

    /** @param list<string> $names */
    private static function addSpecialities(array $names): void
    {
        $file = self::specialityFile();
        $dir  = dirname($file);
        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            log_message('error', 'Speciality folder could not be created.');
            return;
        }

        $fh = fopen($file, 'c+');
        if ($fh === false) {
            log_message('error', 'Speciality file could not be opened.');
            return;
        }
        try {
            if (! flock($fh, LOCK_EX)) {
                log_message('error', 'Speciality file could not be locked.');
                return;
            }
            $raw  = stream_get_contents($fh);
            $list = self::uniqueSpecialities(is_string($raw) && $raw !== '' ? (json_decode($raw, true) ?: []) : self::seedSpecialities());
            $seen = [];
            foreach ($list as $known) {
                $seen[mb_strtolower($known)] = true;
            }
            $changed = $raw === '' || $raw === false;
            foreach ($names as $name) {
                $name = self::cleanSpeciality((string) $name);
                $key  = mb_strtolower($name);
                if ($name === '' || isset($seen[$key])) {
                    continue;
                }
                $list[] = $name;
                $seen[$key] = true;
                $changed = true;
            }
            if ($changed) {
                $json = json_encode(array_values($list), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
                ftruncate($fh, 0);
                rewind($fh);
                fwrite($fh, $json);
                fflush($fh);
            }
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    /** @param list<string> $list */
    private static function writeSpecialities(string $file, array $list): void
    {
        $json = json_encode(array_values($list), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
        if (@file_put_contents($file, $json, LOCK_EX) === false) {
            log_message('error', 'Speciality file could not be saved.');
        }
    }

    private static function cleanSpeciality(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/', ' ', $name));

        return mb_substr($name, 0, 120);
    }

    /** @param list<mixed> $names @return list<string> */
    private static function uniqueSpecialities(array $names): array
    {
        $seen = [];
        $out  = [];
        foreach ($names as $name) {
            if (! is_string($name) && ! is_numeric($name)) {
                continue;
            }
            $name = self::cleanSpeciality((string) $name);
            $key  = mb_strtolower($name);
            if ($name === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = $name;
            $out[] = $name;
        }

        return $out;
    }

    /** "a, b ,A" => "a,b" (trimmed, de-duplicated, max 255 chars). */
    public static function cleanTags(string $csv): string
    {
        $seen = [];
        foreach (explode(',', $csv) as $t) {
            $t = trim((string) preg_replace('/\s+/', ' ', $t));
            if ($t !== '' && ! isset($seen[mb_strtolower($t)])) {
                $seen[mb_strtolower($t)] = $t;
            }
        }
        return mb_substr(implode(',', $seen), 0, 255);
    }

    /**
     * New doctor / chemist requested from the field app. Field Users go to Manager review first.
     * A Manager's doctor is active at once. A Manager's chemist still goes to Super Admin.
     * While approval is switched off in Settings, every new doctor and chemist is active at once.
     *
     * @param  array<string, mixed> $files uploaded photos keyed by field name
     * @return array{ok: bool, message: string}
     */
    public static function submitRequest(string $type, array $post, array $files, array $me, string $clientUid): array
    {
        $c    = Parties::CFG[$type];
        $db   = db_connect();
        $name = $c['name'];

        $validation = service('validation')->reset()->setRules(self::rules($type), self::messages($type));
        if (! $validation->run($post)) {
            return ['ok' => false, 'message' => implode(' ', $validation->getErrors())];
        }
        $row = self::collect($type, $post);
        foreach ($c['photos'] as $ph) {
            $row[$ph] = Hb::saveImage($files[$ph] ?? null, $type);
        }
        if (! $row[$c['photos'][0]] || ! $row[$c['photos'][1]]) {
            return ['ok' => false, 'message' => 'Both photos are required (take them with your camera).'];
        }

        $dup = $db->table($c['table'])->select($name . ' AS n, area')->like($name, (string) $row[$name])->where('area', $row['area'])->get()->getRowArray();
        $now = date('Y-m-d H:i:s');
        $managerDoctor = $type === 'doctors' && $me['role'] === 'manager';
        $activeNow = $managerDoctor || ! party_approval_on();
        $status = $activeNow ? 'active' : ($me['role'] === 'manager' ? 'super_admin_review' : 'manager_review');
        $db->table($c['table'])->insert($row + [
            'status' => $status,
            'requested_by' => $me['id'], 'manager_by' => $managerDoctor ? $me['id'] : null,
            'approved_by' => $managerDoctor ? $me['id'] : null,
            'client_uid' => $clientUid, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $id = (int) $db->insertID();
        if ($type === 'doctors') {
            self::saveDoctorProducts($id, self::productIds($post));
            self::rememberDoctorSpecialities($row);
        }
        audit($type, $id, $activeNow ? 'created' : 'requested');

        if (! $activeNow) {
            \App\Libraries\Notify::approversOf((int) $me['id'], 'New ' . strtolower($c['label']) . ' to review', $row[$name] . ' was added by ' . $me['name'] . '.', 'admin/' . $type . '?status=' . ($me['role'] === 'manager' ? 'super_admin_review' : 'manager_review'));
        }

        $msg = $activeNow
            ? $c['label'] . ' ' . $row[$name] . ' added and active.'
            : $c['label'] . ' ' . $row[$name] . ' submitted for review.';
        if ($dup) {
            $msg .= ' Similar entry already exists: ' . $dup['n'] . ' (' . $dup['area'] . ').';
        }

        return ['ok' => true, 'message' => $msg];
    }

    /** Product ids posted from the doctor form (existing products only). */
    public static function productIds(array $post): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($post['product_ids'] ?? [])))));
        if (! $ids) {
            return [];
        }
        return array_map('intval', array_column(db_connect()->table('products')->select('id')->whereIn('id', $ids)->get()->getResultArray(), 'id'));
    }

    public static function saveDoctorProducts(int $doctorId, array $productIds): void
    {
        $db = db_connect();
        $db->table('doctor_products')->where('doctor_id', $doctorId)->delete();
        if ($productIds) {
            $db->table('doctor_products')->insertBatch(array_map(static fn ($pid) => ['doctor_id' => $doctorId, 'product_id' => $pid], $productIds));
        }
    }
}
