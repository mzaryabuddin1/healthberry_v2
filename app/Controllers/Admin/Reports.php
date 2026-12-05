<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;
use App\Libraries\ReportFile;

class Reports extends BaseController
{
    public const TABS = [
        'visits'     => 'Visits',
        'attendance' => 'Daily attendance',
        'invoices'   => 'Invoices',
        'products'   => 'Product sales',
        'targets'    => 'Target progress',
        'gifts'      => 'Gift handovers',
        'approvals'  => 'Approval history',
    ];

    public function index()
    {
        $me  = current_user();
        $db  = db_connect();
        $g   = $this->request->getGet();
        $tab = isset(self::TABS[$g['r'] ?? '']) ? $g['r'] : 'visits';
        $from = $g['from'] ?? date('Y-m-01');
        $to   = $g['to'] ?? date('Y-m-d');
        $uid  = (int) ($g['user'] ?? 0);
        $city = trim((string) ($g['city'] ?? ''));
        $party = in_array($g['party'] ?? '', ['doctor', 'street'], true) ? $g['party'] : '';
        $g['party'] = $party;
        if ($city !== '' && ! $db->table('cities')->where('name', $city)->countAllResults()) {
            $city = '';
        }
        $ids  = Hb::scopeUserIds($me);
        if ($uid && $ids !== null && ! in_array($uid, $ids, true)) {
            $uid = 0;
        }

        // City means "people who work in this city". User then picks everyone there, or one person.
        $scope = $uid ? [$uid] : $ids;
        if ($city !== '') {
            $cq = $db->table('users')->select('id')->where('city', $city)->whereIn('role', ['field_user', 'manager']);
            if ($ids !== null) {
                $cq->whereIn('id', $ids);
            }
            $cityIds = array_map('intval', array_column($cq->get()->getResultArray(), 'id'));
            if ($uid && ! in_array($uid, $cityIds, true)) {
                $uid = 0;
            }
            $scope = $uid ? [$uid] : ($cityIds ?: [0]);
        }

        [$cols, $rows] = $this->{'r_' . $tab}($db, $from, $to, $scope, $g);

        if (! empty($g['export'])) {
            $who = 'All users';
            if ($uid) {
                $who = (string) ($db->table('users')->select('name')->where('id', $uid)->get()->getRow('name') ?: 'User');
            } elseif ($city !== '') {
                $who = 'All in ' . $city;
            }
            if ($uid && $city !== '') {
                $who .= ' · ' . $city;
            }
            $kind = $party === 'doctor' ? 'Doctors' : ($party === 'street' ? 'Street chemists' : 'Doctors and street chemists');

            return ReportFile::send(
                $this->response,
                (string) $g['export'],
                $tab . ($party !== '' ? '_' . $party : ''),
                self::TABS[$tab],
                $from . ' to ' . $to . ' · ' . $who . ' · ' . $kind,
                $cols,
                $rows
            );
        }

        $uq = $db->table('users')->select('id, name, city')->whereIn('role', ['field_user', 'manager']);
        if ($ids !== null) {
            $uq->whereIn('id', $ids);
        }
        return view('admin/reports', [
            'title' => 'Reports', 'tab' => $tab, 'tabs' => self::TABS, 'cols' => $cols, 'rows' => $rows,
            'from' => $from, 'to' => $to, 'uid' => $uid, 'city' => $city, 'party' => $party,
            'users' => $uq->orderBy('name')->get()->getResultArray(),
        ]);
    }

    private function r_visits($db, $from, $to, $scope, $g): array
    {
        $q = $db->table('visits v')->select('v.visit_date, u.name AS u, COALESCE(d.name, c.shop_name) AS party, v.target_type, v.status, v.checkin_at, v.distance_m')
            ->join('users u', 'u.id = v.assigned_to')->join('doctors d', 'd.id = v.doctor_id', 'left')->join('chemists c', 'c.id = v.chemist_id', 'left')
            ->where('v.visit_date >=', $from)->where('v.visit_date <=', $to);
        $this->partyOn($q, 'v.target_type', $g);
        if ($scope !== null) $q->whereIn('v.assigned_to', $scope);
        $rows = $q->orderBy('v.visit_date', 'DESC')->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['target_type'] = $r['target_type'] === 'chemist' ? 'Street' : 'Doctor';
        }
        unset($r);
        return [['Date', 'User', 'Party', 'Kind', 'Status', 'Check-in time', 'Distance (m)'], $rows];
    }

    private function r_attendance($db, $from, $to, $scope, $g): array
    {
        $party = $g['party'] ?? '';
        $uniq  = $party === 'street'
            ? 'COUNT(DISTINCT v.chemist_id) AS uniq'
            : 'COUNT(DISTINCT CASE WHEN v.target_type="doctor" THEN v.doctor_id END) AS uniq';
        $q = $db->table('visits v')->select('v.visit_date, u.name AS u, ' . $uniq . ', COUNT(*) AS calls', false)
            ->join('users u', 'u.id = v.assigned_to')->whereIn('v.status', ['checked_in', 'completed'])
            ->where('v.visit_date >=', $from)->where('v.visit_date <=', $to);
        $this->partyOn($q, 'v.target_type', $g);
        if ($scope !== null) $q->whereIn('v.assigned_to', $scope);
        $target = Hb::dailyTarget();
        $rows = [];
        foreach ($q->groupBy('v.visit_date, v.assigned_to')->orderBy('v.visit_date', 'DESC')->get()->getResultArray() as $r) {
            $rows[] = [$r['visit_date'], $r['u'], $r['uniq'] . '/' . $target, $r['calls'] - $r['uniq'] > 0 ? $r['calls'] - $r['uniq'] : 0, (int) $r['uniq'] >= $target ? 'Complete' : 'Incomplete'];
        }
        $uniqLabel = $party === 'street' ? 'Unique chemists' : 'Unique doctors';
        return [['Date', 'User', $uniqLabel, 'Repeat/other calls', 'Status'], $rows];
    }

    private function r_invoices($db, $from, $to, $scope, $g): array
    {
        $q = $db->table('invoices i')->select("i.invoice_no, u.name AS u, CASE WHEN i.sale_type = 'street' THEN 'Street' ELSE 'Doctor' END AS kind, COALESCE(d.name, c.shop_name) AS party, i.status, i.total, i.approved_at, i.created_at", false)
            ->join('users u', 'u.id = i.field_user_id')->join('doctors d', 'd.id = i.doctor_id', 'left')->join('chemists c', 'c.id = i.chemist_id', 'left')
            ->where('DATE(i.created_at) >=', $from)->where('DATE(i.created_at) <=', $to)->where('i.status !=', 'draft');
        $this->saleOn($q, $g);
        if ($scope !== null) $q->whereIn('i.field_user_id', $scope);
        return [['Invoice', 'Field user', 'Kind', 'Party', 'Status', 'Total', 'Approved at', 'Created'], $q->orderBy('i.id', 'DESC')->get()->getResultArray()];
    }

    private function r_products($db, $from, $to, $scope, $g): array
    {
        $q = $db->table('invoice_items ii')->select('p.name, p.sku, SUM(ii.qty) AS qty, SUM(ii.line_total) AS amt')
            ->join('invoices i', 'i.id = ii.invoice_id')->join('products p', 'p.id = ii.product_id')
            ->where('i.status', 'approved')->where('DATE(i.approved_at) >=', $from)->where('DATE(i.approved_at) <=', $to);
        $this->saleOn($q, $g);
        if ($scope !== null) $q->whereIn('i.field_user_id', $scope);
        return [['Product', 'SKU', 'Qty (approved)', 'Approved sales'], $q->groupBy('p.id')->orderBy('amt', 'DESC')->get()->getResultArray()];
    }

    private function r_targets($db, $from, $to, $scope, $g): array
    {
        $q = $db->table('targets t')->select('t.*, u.name, u.role')->join('users u', 'u.id = t.user_id')->where('t.period_end >=', $from)->where('t.period_start <=', $to);
        if ($scope !== null) $q->whereIn('t.user_id', $scope);
        $rows = [];
        foreach ($q->get()->getResultArray() as $t) {
            $a = Hb::approvedSales((int) $t['user_id'], $t['period_start'], $t['period_end'], $t['role'] === 'manager');
            $rows[] = [$t['name'], $t['period_start'] . ' to ' . $t['period_end'], $t['amount'], $a, max(0, $t['amount'] - $a), ((float) $t['amount'] > 0 ? round($a / $t['amount'] * 100, 1) : 0) . '%'];
        }
        return [['User', 'Period', 'Target', 'Approved sales', 'Remaining', 'Achievement'], $rows];
    }

    private function r_gifts($db, $from, $to, $scope, $g): array
    {
        $q = $db->table('gift_stock_moves m')->select('m.created_at, d.name AS doc, i.name AS gift, m.qty, u.name AS u, m.note')
            ->join('doctors d', 'd.id = m.doctor_id', 'left')->join('gift_items i', 'i.id = m.gift_item_id')->join('users u', 'u.id = m.field_user_id', 'left')
            ->where('m.type', 'given')->where('DATE(m.created_at) >=', $from)->where('DATE(m.created_at) <=', $to);
        if (($g['party'] ?? '') === 'street') {
            return [['Given at', 'Doctor', 'Gift', 'Qty', 'Given by', 'Note'], []];
        }
        if ($scope !== null) $q->whereIn('m.field_user_id', $scope);
        return [['Given at', 'Doctor', 'Gift', 'Qty', 'Given by', 'Note'], $q->orderBy('m.id', 'DESC')->get()->getResultArray()];
    }

    private function r_approvals($db, $from, $to, $scope, $g): array
    {
        $q = $db->table('audit_logs a')->select('a.created_at, a.entity, a.entity_id, a.action, u.name AS actor, a.reason')->join('users u', 'u.id = a.actor_id', 'left')
            ->whereIn('a.entity', ['doctors', 'chemists', 'visit', 'invoice'])->where('DATE(a.created_at) >=', $from)->where('DATE(a.created_at) <=', $to);
        if (($g['party'] ?? '') === 'doctor') {
            $q->where('a.entity', 'doctors');
        } elseif (($g['party'] ?? '') === 'street') {
            $q->where('a.entity', 'chemists');
        }
        if ($scope !== null) {
            $q->whereIn('a.actor_id', $scope);
        }
        return [['When', 'Entity', 'ID', 'Action', 'By', 'Reason'], $q->orderBy('a.id', 'DESC')->limit(500)->get()->getResultArray()];
    }

    /** Visits are doctor calls or street (chemist) calls. */
    private function partyOn($q, string $column, array $g): void
    {
        if (($g['party'] ?? '') === 'doctor') {
            $q->where($column, 'doctor');
        } elseif (($g['party'] ?? '') === 'street') {
            $q->where($column, 'chemist');
        }
    }

    /** Invoices store sale_type so a street sale never belongs to a doctor. */
    private function saleOn($q, array $g): void
    {
        if (in_array($g['party'] ?? '', ['doctor', 'street'], true)) {
            $q->where('i.sale_type', $g['party']);
        }
    }
}
