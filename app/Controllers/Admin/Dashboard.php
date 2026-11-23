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
                ->where('i.status', 'submitted')->orderBy('i.id', 'ASC')->limit(10)->get()->getResultArray();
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

        return view('admin/dashboard', $data);
    }
}
