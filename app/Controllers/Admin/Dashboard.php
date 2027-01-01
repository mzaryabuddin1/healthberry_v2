<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;

class Dashboard extends BaseController
{
    public function index()
    {
        $user = current_user();
        $db   = db_connect();
        $ids  = Hb::scopeUserIds($user);
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');

        $visitQ = fn () => $ids === null ? $db->table('visits') : $db->table('visits')->whereIn('assigned_to', $ids);
        $invQ   = fn () => $ids === null ? $db->table('invoices') : $db->table('invoices')->whereIn('field_user_id', $ids);

        $data = ['title' => 'Dashboard', 'role' => $user['role']];
        $cities = [];
        foreach (['doctors', 'chemists', 'users'] as $t) {
            foreach ($db->table($t)->select('city')->distinct()->where('city IS NOT NULL', null, false)->where('city !=', '')->get()->getResultArray() as $r) {
                $cities[strtolower(trim($r['city']))] ??= trim($r['city']);
            }
        }
        natcasesort($cities);
        $data['cities'] = array_values($cities);

        if ($user['role'] === 'sales_user') {
            $data['stats'] = [
                ['Awaiting approval', $db->table('invoices')->whereIn('status', ['submitted', 'verified'])->countAllResults(), 'receipt', 'Invoices sent from the field that nobody has approved yet.'],
                ['Approved by me', $db->table('invoices')->where('status', 'approved')->where('approved_by', $user['id'])->countAllResults(), 'check', 'Invoices you approved. They count in sales and targets.'],
                ['Returned by me', $db->table('invoices')->where('status', 'returned')->where('sales_user_id', $user['id'])->countAllResults(), 'arrow-left', 'Invoices you sent back to the field user for correction.'],
            ];
            $data['queue'] = $db->table('invoices i')
                ->select('i.*, u.name AS field_name, d.name AS doctor_name, c.shop_name AS chemist_name')
                ->join('users u', 'u.id = i.field_user_id', 'left')
                ->join('doctors d', 'd.id = i.doctor_id', 'left')
                ->join('chemists c', 'c.id = i.chemist_id', 'left')
                ->where('i.status !=', 'draft')
                // Waiting for verification first (oldest first), then the rest, newest first.
                ->orderBy("i.status = 'submitted'", 'DESC', false)
                ->orderBy("CASE WHEN i.status = 'submitted' THEN i.id ELSE -i.id END", 'ASC', false)
                ->limit(10)->get()->getResultArray();
            return view('admin/dashboard', $data);
        }

        $data['stats'] = [
            ['Planned visits today', $visitQ()->where('visit_date', $today)->whereIn('status', ['planned', 'checked_in'])->countAllResults(), 'calendar', "Doctor and chemist visits planned for today that are not finished yet."],
            ['Completed this month', $visitQ()->where('visit_date >=', $monthStart)->where('status', 'completed')->countAllResults(), 'check', 'Doctor and chemist visits completed since the 1st of this month.'],
            ['Missed this month', $visitQ()->where('visit_date >=', $monthStart)->where('status', 'missed')->countAllResults(), 'circle-alert', 'Visits planned this month whose date passed without a call.'],
            ['Pending self-plans', $user['role'] === 'super_admin' ? $db->table('visits')->where('status', 'pending_approval')->countAllResults() : 0, 'history', 'Visits planned by field users themselves that are waiting for Super Admin approval.'],
        ];

        $data['kpi'] = $this->kpi($ids);

        $pendingDocsQ = $db->table('doctors')->whereIn('status', $user['role'] === 'super_admin' ? ['manager_review', 'super_admin_review'] : ['manager_review']);
        if ($user['role'] === 'manager') {
            $pendingDocsQ->whereIn('requested_by', array_values(array_diff($ids ?? [], [$user['id']])) ?: [0]);
        }
        $pendingDocs = $pendingDocsQ->countAllResults();
        $pendingInv  = $invQ()->whereIn('status', ['submitted', 'verified'])->countAllResults();
        // A manager decides their team's requests, not their own.
        $scopeLeave = static function () use ($db, $ids, $user) {
            $q = $db->table('leaves')->where('status', 'pending');
            if ($ids !== null) {
                $q->whereIn('user_id', array_values(array_diff($ids, [$user['id']])) ?: [0]);
            }
            return $q->countAllResults();
        };
        $data['approvals'] = [
            ['Doctor approvals', $pendingDocs, site_url('admin/doctors?status=' . ($user['role'] === 'super_admin' ? 'pending' : 'manager_review'))],
            ['Invoices to approve', $pendingInv, site_url('admin/invoices?status=submitted')],
            ['Leave requests', $scopeLeave(), site_url('admin/leaves?status=pending')],
            ['GPS exceptions', $visitQ()->where('exception_status', 'pending')->countAllResults(), site_url('admin/visits?exception=1')],
        ];

        // Top target progress for team (field users)
        $targets = [];
        $q = $db->table('targets t')->select('t.*, u.name, u.role')->join('users u', 'u.id = t.user_id')
            ->where('t.period_start <=', $today)->where('t.period_end >=', $today);
        if ($ids !== null) {
            $q->whereIn('t.user_id', $ids);
        }
        foreach ($q->get()->getResultArray() as $t) {
            $s = Hb::approvedSales((int) $t['user_id'], $t['period_start'], $t['period_end'], $t['role'] === 'manager');
            $t['achieved'] = $s;
            $t['percent']  = (float) $t['amount'] > 0 ? round($s / $t['amount'] * 100, 1) : 0;
            $targets[] = $t;
        }
        $data['targets'] = $targets;

        return view('admin/dashboard', $this->withTeam($data));
    }

    /** Headline numbers: active reps, today's doctor calls, this month's target vs sales, strength vs present. */
    private function kpi(?array $ids): array
    {
        $db    = db_connect();
        $today = date('Y-m-d');
        $scope = static fn ($q, string $col) => $ids === null ? $q : $q->whereIn($col, $ids ?: [0]);

        $people = $scope($db->table('users')->select('id, role')->whereIn('role', ['field_user', 'manager'])->where('is_active', 1), 'id')->get()->getResultArray();
        $all    = array_map('intval', array_column($people, 'id'));
        $reps   = array_map('intval', array_column(array_filter($people, static fn ($u) => $u['role'] === 'field_user'), 'id'));
        $roleCounts = ['field_user' => 0, 'manager' => 0, 'super_admin' => 0, 'sales_user' => 0];
        foreach ($scope($db->table('users')->select('role'), 'id')->get()->getResultArray() as $u) {
            if (isset($roleCounts[$u['role']])) {
                $roleCounts[$u['role']]++;
            }
        }

        $called = $scope($db->table('visits')->select('assigned_to, doctor_id')->distinct()->where('visit_date', $today)->where('target_type', 'doctor')->whereIn('status', ['checked_in', 'completed']), 'assigned_to')->get()->getResultArray();
        $sales  = $scope($db->table('invoices')->selectSum('total', 'amt')->where('status', 'approved')->where('approved_at >=', date('Y-m-01 00:00:00')), 'field_user_id')->get()->getRowArray();

        $holiday = \App\Libraries\UserStats::holidays($today, $today)[$today] ?? (\App\Libraries\UserStats::isWeeklyOff($today) ? 'Weekly off' : null);

        $present = $all ? array_map('intval', array_column($db->table('attendance')->select('user_id')->whereIn('user_id', $all)->where('att_date', $today)->where('status', 'present')->get()->getResultArray(), 'user_id')) : [];
        $leave   = count(array_diff(array_keys(\App\Libraries\Leaves::on($today, $all)), $present));

        $callTarget = $all ? (int) ($db->table('users')->selectSum('daily_call_target', 't')->whereIn('id', $all)->get()->getRowArray()['t'] ?? 0) : 0;

        return [
            'call_target' => $callTarget,
            'team_calls'  => count(array_filter($called, static fn ($c) => in_array((int) $c['assigned_to'], $all, true))),
            'reps'     => count($reps),
            'users_total' => array_sum($roleCounts),
            'roles' => $roleCounts,
            'reps_out' => count(array_intersect($reps, array_map('intval', array_column($called, 'assigned_to')))),
            'calls'    => count($called),
            'planned'  => $scope($db->table('visits')->where('visit_date', $today)->where('target_type', 'doctor')->whereIn('status', ['planned', 'checked_in', 'completed', 'missed']), 'assigned_to')->countAllResults(),
            'target'   => Hb::monthTarget(date('Y-m'), $ids),
            'sales'    => (float) ($sales['amt'] ?? 0),
            'strength' => count($all),
            'present'  => count($present),
            'leave'    => $leave,
            'day_off'  => $holiday,
        ];
    }

    private const TEAM_PAGE = 12;

    /** Team members visible to this user, one page at a time (infinite scroll on the dashboard). */
    private function teamPage(int $page): array
    {
        $ids = Hb::scopeUserIds(current_user());
        $q   = db_connect()->table('users')->select('id, name, role, mobile, is_active, photo');
        if ($ids !== null) {
            $q->whereIn('id', $ids);
        }
        $rows = $q->orderBy('is_active', 'DESC')->orderBy('name', 'ASC')
            ->limit(self::TEAM_PAGE + 1, max(0, $page - 1) * self::TEAM_PAGE)->get()->getResultArray();
        $more = count($rows) > self::TEAM_PAGE;

        return [array_slice($rows, 0, self::TEAM_PAGE), $more];
    }

    private function withTeam(array $data): array
    {
        [$members, $more] = $this->teamPage(1);
        $data['team_html'] = view('partials/team_cards', ['members' => $members]);
        $data['team_more'] = $more;

        return $data;
    }

    public function team()
    {
        [$members, $more] = $this->teamPage(max(1, (int) $this->request->getGet('page')));

        return $this->response->setJSON([
            'html' => view('partials/team_cards', ['members' => $members]),
            'more' => $more,
        ]);
    }
}
