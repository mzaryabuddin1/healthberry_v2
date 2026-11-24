<?php

namespace App\Libraries;

/**
 * Single source of truth for the Doctor / Chemist form: used by the admin form,
 * the field-app form, validation and persistence.
 *
 * Field: [name, label, type, required, options]
 * Types: text, tel, email, number, textarea, days, time, datalist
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
                ['other_specialities', 'Other specialities (comma separated)', 'text', false],
                ['qualification', 'Qualification (e.g. MBBS, FCPS)', 'text', false],
                ['experience_years', 'Experience (years)', 'number', false],
                ['contact', 'Contact / mobile', 'tel', true],
                ['email', 'Email', 'email', false],
                ['clinic_name', 'Clinic / hospital name', 'text', true],
                ['city', 'City', 'text', false],
                ['area', 'Area', 'text', true],
                ['address', 'Full address', 'textarea', true],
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
            ['city', 'City', 'text', false],
            ['area', 'Area', 'text', true],
            ['address', 'Full address', 'textarea', true],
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
            if ($f[2] === 'text' || $f[2] === 'tel') {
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
            $v = is_string($v) ? trim($v) : $v;
            $row[$n] = ($v === '' || $v === null) ? null : $v;
        }
        return $row;
    }
}
