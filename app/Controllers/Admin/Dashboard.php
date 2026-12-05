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

        if ($user['role'] === 'sales_user') {
            $data['stats'] = [
                ['Awaiting verification', $db->table('invoices')->where('status', 'submitted')->countAllResults(), 'receipt'],
                ['Verified (with manager)', $db->table('invoices')->where('status', 'verified')->countAllResults(), 'check'],
                ['Returned by me', $db->table('invoices')->where('status', 'returned')->where('sales_user_id', $user['id'])->countAllResults(), 'arrow-left'],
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
            ['Planned visits today', $visitQ()->where('visit_date', $today)->whereIn('status', ['planned', 'checked_in'])->countAllResults(), 'calendar'],
            ['Completed this month', $visitQ()->where('visit_date >=', $monthStart)->where('status', 'completed')->countAllResults(), 'check'],
            ['Missed this month', $visitQ()->where('visit_date >=', $monthStart)->where('status', 'missed')->countAllResults(), 'circle-alert'],
            ['Pending self-plans', $user['role'] === 'super_admin' ? $db->table('visits')->where('status', 'pending_approval')->countAllResults() : 0, 'history'],
        ];

        $approvedQ = $invQ()->selectSum('total', 'amt')->where('status', 'approved')->where('DATE(approved_at) >=', $monthStart);
        $data['sales_month'] = (float) ($approvedQ->get()->getRowArray()['amt'] ?? 0);

        $pendingDocs = $db->table('doctors')->where('status', $user['role'] === 'super_admin' ? 'super_admin_review' : 'manager_review')->countAllResults();
        $pendingInv  = $invQ()->where('status', $user['role'] === 'sales_user' ? 'submitted' : 'verified')->countAllResults();
        $data['approvals'] = [
            ['Doctor approvals', $pendingDocs, site_url('admin/doctors?status=' . ($user['role'] === 'super_admin' ? 'super_admin_review' : 'manager_review'))],
            ['Invoices to approve', $pendingInv, site_url('admin/invoices?status=verified')],
            ['GPS exceptions', $visitQ()->where('exception_status', 'pending')->countAllResults(), site_url('admin/visits?exception=1')],
        ];
        if ($user['role'] === 'super_admin') {
            array_unshift($data['approvals'], ['New users to approve', $db->table('users')->where('approval_status', 'pending')->countAllResults(), site_url('admin/users?approval=pending')]);
        }

        // Top target progress for team (field users)
        $targets = [];
        $q = $db->table('targets t')->select('t.*, u.name')->join('users u', 'u.id = t.user_id')
            ->where('t.period_start <=', $today)->where('t.period_end >=', $today);
        if ($ids !== null) {
            $q->whereIn('t.user_id', $ids);
        }
        foreach ($q->get()->getResultArray() as $t) {
            $s = Hb::approvedSales((int) $t['user_id'], $t['period_start'], $t['period_end'], false);
            $t['achieved'] = $s;
            $t['percent']  = (float) $t['amount'] > 0 ? round($s / $t['amount'] * 100, 1) : 0;
            $targets[] = $t;
        }
        $data['targets'] = $targets;

        return view('admin/dashboard', $this->withTeam($data));
    }

    private const TEAM_PAGE = 12;

    /** Team members visible to this user, one page at a time (infinite scroll on the dashboard). */
    private function teamPage(int $page): array
    {
        $ids = Hb::scopeUserIds(current_user());
        $q   = db_connect()->table('users')->select('id, name, role, mobile, is_active, photo')->where('approval_status', 'live');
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
