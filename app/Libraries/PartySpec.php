<?php

namespace App\Libraries;

/**
 * Single source of truth for the Doctor / Chemist form: used by the admin form,
 * the field-app form, validation and persistence.
 *
 * Field: [name, label, type, required, options]
 * Types: text, tel, email, number, textarea, days, time, datalist, pills (tag input), city (cities dropdown)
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
                ['specialty', 'Primary speciality', 'datalist', true, self::SPECIALITIES],
                ['other_specialities', 'Other specialities', 'pills', false, self::SPECIALITIES],
                ['qualification', 'Qualification (e.g. MBBS, FCPS)', 'text', false],
                ['experience_years', 'Experience (years)', 'number', false],
                ['contact', 'Contact / mobile', 'tel', true],
                ['email', 'Email', 'email', false],
                ['clinic_name', 'Clinic / hospital name', 'text', true],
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
                $r[] = 'is_natural|less_than[80]';
            }
            if ($f[2] === 'text' || $f[2] === 'tel' || $f[2] === 'city') {
                $r[] = 'max_length[191]';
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
        return $row;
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
     * Chemist chosen on the doctor form.
     * null = none, -1 = the posted id is not a real chemist.
     */
    public static function chemistId(array $post): ?int
    {
        $id = (int) ($post['chemist_id'] ?? 0);
        if ($id < 1) {
            return null;
        }
        $ok = db_connect()->table('chemists')->where('id', $id)->countAllResults();

        return $ok ? $id : -1;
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
