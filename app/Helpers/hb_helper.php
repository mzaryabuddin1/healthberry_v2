<?php

const HB_ROLES = [
    'super_admin' => 'Super Admin',
    'manager'     => 'Manager',
    'field_user'  => 'Field User',
    'sales_user'  => 'Sales User',
];

if (! function_exists('home_for_role')) {
    function home_for_role(?string $role): string
    {
        return match ($role) {
            'field_user', 'manager' => '/field',
            'super_admin', 'sales_user' => '/admin',
            default => '/login',
        };
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return HB_ROLES[$role] ?? (string) $role;
    }
}

if (! function_exists('doctor_label')) {
    /** Doctor name with city in brackets, when the city is known. */
    function doctor_label(?string $name, ?string $city = null): string
    {
        $name = (string) $name;
        $city = trim((string) $city);

        return $city === '' ? $name : $name . ' (' . $city . ')';
    }
}

if (! function_exists('current_user')) {
    function current_user(): array
    {
        $s = session();
        return [
            'id'   => (int) $s->get('user_id'),
            'name' => $s->get('name'),
            'role' => $s->get('role'),
        ];
    }
}

if (! function_exists('user_avatar')) {
    /** Round avatar of a user: the profile photo, or initials on the role colour. $u needs name, role and photo. */
    function user_avatar(array $u, string $style = ''): string
    {
        $parts    = preg_split('/\s+/', trim((string) ($u['name'] ?? '')));
        $initials = mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
        $inner    = ! empty($u['photo'])
            ? '<img src="' . esc(base_url($u['photo']), 'attr') . '" alt="' . esc($u['name'] ?? '', 'attr') . '" loading="lazy">'
            : '<span>' . esc($initials) . '</span>';

        return '<div class="hb-team-avatar role-' . esc($u['role'] ?? '', 'attr') . '" style="' . esc($style, 'attr') . '">' . $inner . '</div>';
    }
}

if (! function_exists('has_role')) {
    function has_role(string ...$roles): bool
    {
        return in_array(session()->get('role'), $roles, true);
    }
}

if (! function_exists('qty_bonus')) {
    /** "10 + 1" when a bonus was given, plain "10" otherwise. */
    function qty_bonus($qty, $bonus = 0): string
    {
        $bonus = (int) $bonus;
        return (int) $qty . ($bonus > 0 ? ' + ' . $bonus : '');
    }
}

if (! function_exists('money')) {
    function money($v): string
    {
        return 'PKR ' . number_format((float) $v, 0);
    }
}

if (! function_exists('status_badge')) {
    /** Returns a themed badge for a status string. */
    function status_badge(?string $status): string
    {
        $status = (string) $status;
        $map = [
            'success' => ['active', 'approved', 'completed', 'verified', 'given', 'issued', 'planned', 'checked_in'],
            'warning' => ['pending', 'pending_approval', 'manager_review', 'super_admin_review', 'submitted', 'requested', 'assigned', 'waiting', 'draft'],
            'danger'  => ['rejected', 'returned', 'missed', 'cancelled', 'not_given', 'not_accepted', 'inactive'],
        ];
        $tone = 'ink';
        foreach ($map as $t => $list) {
            if (in_array($status, $list, true)) {
                $tone = $t;
                break;
            }
        }
        $label = ucwords(str_replace('_', ' ', $status));
        return '<span class="hb-badge hb-badge-' . $tone . '">' . esc($label) . '</span>';
    }
}

if (! function_exists('distance_m')) {
    /** Haversine distance in metres. */
    function distance_m(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r  = 6371000;
        $a1 = deg2rad($lat1);
        $a2 = deg2rad($lat2);
        $dl = deg2rad($lat2 - $lat1);
        $dg = deg2rad($lng2 - $lng1);
        $h  = sin($dl / 2) ** 2 + cos($a1) * cos($a2) * sin($dg / 2) ** 2;
        return 2 * $r * asin(min(1, sqrt($h)));
    }
}

if (! function_exists('party_approval_on')) {
    /** Settings switch. Off = a newly added doctor or chemist is active at once, with no Manager / Super Admin review. */
    function party_approval_on(): bool
    {
        return (string) setting_val('party_approval', '1') !== '0';
    }
}

if (! function_exists('setting_val')) {
    function setting_val(string $key, $default = null)
    {
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            foreach (db_connect()->table('settings')->get()->getResultArray() as $r) {
                $cache[$r['skey']] = $r['svalue'];
            }
        }
        return $cache[$key] ?? $default;
    }
}

if (! function_exists('asset_v')) {
    /** Asset URL with a version taken from the file time, so browsers never keep a stale copy after an update. */
    function asset_v(string $path): string
    {
        $f = FCPATH . $path;

        return base_url($path) . (is_file($f) ? '?v=' . filemtime($f) : '');
    }
}

if (! function_exists('city_options')) {
    /** [province => [city names]] for the city dropdown. */
    function city_options(): array
    {
        $out = [];
        foreach (db_connect()->table('cities')->orderBy('province')->orderBy('name')->get()->getResultArray() as $c) {
            $out[$c['province'] ?: 'Other'][] = $c['name'];
        }
        return $out;
    }
}

if (! function_exists('audit')) {
    function audit(string $entity, int $id, string $action, ?string $reason = null): void
    {
        db_connect()->table('audit_logs')->insert([
            'actor_id'   => (int) session()->get('user_id') ?: null,
            'entity'     => $entity,
            'entity_id'  => $id,
            'action'     => $action,
            'reason'     => $reason,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}

if (! function_exists('info_tip')) {
    /** Small "i" that explains a card on hover, keyboard focus or tap. */
    function info_tip(string $text): string
    {
        return '<span class="hb-tip" tabindex="0" role="note" aria-label="' . esc($text, 'attr') . '">i<span class="hb-tip-text" aria-hidden="true">' . esc($text) . '</span></span>';
    }
}

if (! function_exists('bell_link')) {
    /** Bell with the unread count; $href is the notifications page for the current app. */
    function bell_link(string $href, string $class = 'hb-bell'): string
    {
        $n = \App\Libraries\Notify::unread();

        return '<a href="' . esc($href, 'attr') . '" class="' . $class . '" title="Notifications" aria-label="Notifications' . ($n ? ', ' . $n . ' unread' : '') . '">' . icon('bell', 20)
            . ($n ? '<span class="hb-bell-n">' . ($n > 99 ? '99+' : $n) . '</span>' : '') . '</a>';
    }
}

if (! function_exists('icon')) {
    /** Inline Lucide-style SVG icon (works offline, no JS). */
    function icon(string $name, int $size = 22): string
    {
        static $p = [
            'home'         => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
            'filter'       => '<path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"/>',
            'calendar'     => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
            'users'        => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
            'receipt'      => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8M12 17.5v-11"/>',
            'gift'         => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/>',
            'user'         => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'plus'         => '<path d="M5 12h14M12 5v14"/>',
            'map-pin'      => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
            'camera'       => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>',
            'check'        => '<path d="M20 6 9 17l-5-5"/>',
            'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
            'log-out'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
            'package'      => '<path d="m7.5 4.27 9 5.15M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/>',
            'file-text'    => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5ZM14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
            'download'     => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
            'target'       => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
            'pill'         => '<path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/>',
            'bell'         => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
            'clock'        => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
            'phone'        => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        ];
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
    }
}
