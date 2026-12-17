<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;
use App\Libraries\UserStats;

/** Chart data for the administrator dashboard, split into sections (sales, field activity, attendance, network). Scoped for managers. */
class Charts extends BaseController
{
    private ?array $ids = null;

    private function in($q, string $col)
    {
        return $this->ids === null ? $q : $q->whereIn($col, $this->ids ?: [0]);
    }

    private static function pretty(array $rows, string $key = 'status'): array
    {
        return array_map(static fn ($r) => ucwords(str_replace('_', ' ', (string) $r[$key])), $rows);
    }

    public function data()
    {
        $db         = db_connect();
        $this->ids  = Hb::scopeUserIds(current_user());
        $today      = date('Y-m-d');
        $mStart     = date('Y-m-01');

        // ---- Sales: last 6 months, top people, pipeline
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $months[date('Y-m', strtotime("first day of -$i month"))] = ['label' => date('M', strtotime("first day of -$i month")), 'approved' => 0.0, 'entered' => 0.0];
        }
        $first = array_key_first($months) . '-01';
        $q = $db->table('invoices')->select("DATE_FORMAT(approved_at,'%Y-%m') AS m, SUM(total) AS amt")->where('status', 'approved')->where('approved_at >=', $first)->groupBy('m');
        foreach ($this->in($q, 'field_user_id')->get()->getResultArray() as $r) {
            if (isset($months[$r['m']])) {
                $months[$r['m']]['approved'] = (float) $r['amt'];
            }
        }
        $q = $db->table('invoices')->select("DATE_FORMAT(created_at,'%Y-%m') AS m, SUM(total) AS amt")->whereNotIn('status', ['draft', 'rejected'])->where('created_at >=', $first)->groupBy('m');
        foreach ($this->in($q, 'field_user_id')->get()->getResultArray() as $r) {
            if (isset($months[$r['m']])) {
                $months[$r['m']]['entered'] = (float) $r['amt'];
            }
        }
        $q   = $db->table('invoices i')->select('u.name, SUM(i.total) AS amt')->join('users u', 'u.id = i.field_user_id')->where('i.status', 'approved')->where('i.approved_at >=', $mStart)->groupBy('i.field_user_id')->orderBy('amt', 'DESC')->limit(8);
        $top = $this->in($q, 'i.field_user_id')->get()->getResultArray();
        $q   = $db->table('invoices')->select('status, COUNT(*) AS c')->where('status !=', 'draft')->where('created_at >=', $mStart)->groupBy('status');
        $pipe = $this->in($q, 'field_user_id')->get()->getResultArray();

        // ---- Field activity: valid doctor calls per day (14 days), visit outcomes this month
        $days = [];
        for ($i = 13; $i >= 0; $i--) {
            $days[date('Y-m-d', strtotime("-$i day"))] = ['label' => date('d M', strtotime("-$i day")), 'calls' => 0, 'present' => 0];
        }
        $d0 = array_key_first($days);
        $q  = $db->table('visits')->select('visit_date, COUNT(DISTINCT assigned_to, doctor_id) AS c')->where('target_type', 'doctor')->whereIn('status', ['checked_in', 'completed'])->where('visit_date >=', $d0)->groupBy('visit_date');
        foreach ($this->in($q, 'assigned_to')->get()->getResultArray() as $r) {
            if (isset($days[$r['visit_date']])) {
                $days[$r['visit_date']]['calls'] = (int) $r['c'];
            }
        }
        $q     = $db->table('visits')->select('status, COUNT(*) AS c')->where('visit_date >=', $mStart)->groupBy('status');
        $vstat = $this->in($q, 'assigned_to')->get()->getResultArray();

        // ---- Attendance: % of expected people present per working day; today by team
        $q      = $db->table('users')->select('id, team_id, created_at')->whereIn('role', ['field_user', 'manager'])->where('is_active', 1);
        $people = $this->in($q, 'id')->get()->getResultArray();
        $pid    = array_map('intval', array_column($people, 'id'));
        $hol    = UserStats::holidays($d0, $today);
        if ($pid) {
            foreach ($db->table('attendance')->select('att_date, COUNT(*) AS c')->whereIn('user_id', $pid)->where('status', 'present')->where('att_date >=', $d0)->groupBy('att_date')->get()->getResultArray() as $r) {
                if (isset($days[$r['att_date']])) {
                    $days[$r['att_date']]['present'] = (int) $r['c'];
                }
            }
        }
        $leave  = \App\Libraries\Leaves::days($pid, $d0, $today);
        $inOn   = [];
        if ($pid) {
            foreach ($db->table('attendance')->select('user_id, att_date')->whereIn('user_id', $pid)->where('status', 'present')->where('att_date >=', $d0)->get()->getResultArray() as $r) {
                $inOn[(int) $r['user_id']][$r['att_date']] = true;
            }
        }
        $attPct = [];
        $joined = array_map(static fn ($pe) => UserStats::joinedOn($pe['created_at']), $people);
        foreach ($days as $d => $row) {
            $off      = isset($hol[$d]) || UserStats::isWeeklyOff($d);
            $expected = count(array_filter($joined, static fn ($j) => $j === null || $j <= $d)); // accounts that existed that day
            foreach ($people as $i => $pe) {
                $uid = (int) $pe['id'];
                if (isset($leave[$uid][$d]) && ! isset($inOn[$uid][$d]) && ($joined[$i] === null || $joined[$i] <= $d)) {
                    $expected--; // on approved leave that day
                }
            }
            $attPct[] = $off || ! $expected ? null : min(100, round($row['present'] / $expected * 100));
        }
        $byTeam = [];
        if ($pid) {
            $names  = array_column($db->table('teams')->select('id, name')->get()->getResultArray(), 'name', 'id');
            $marked = array_map('intval', array_column($db->table('attendance')->select('user_id')->whereIn('user_id', $pid)->where('att_date', $today)->where('status', 'present')->get()->getResultArray(), 'user_id'));
            foreach ($people as $pe) {
                $k = (int) ($pe['team_id'] ?? 0);
                $byTeam[$k] ??= ['name' => $k ? ($names[$k] ?? 'Team') : 'No team', 'present' => 0, 'leave' => 0, 'absent' => 0];
                $byTeam[$k][in_array((int) $pe['id'], $marked, true) ? 'present' : (isset($leave[(int) $pe['id']][$today]) ? 'leave' : 'absent')]++;
            }
        }

        // ---- Network: doctors added per month, by status, top cities; gifts given
        $dm = [];
        for ($i = 5; $i >= 0; $i--) {
            $dm[date('Y-m', strtotime("first day of -$i month"))] = ['label' => date('M', strtotime("first day of -$i month")), 'c' => 0];
        }
        foreach ($db->table('doctors')->select("DATE_FORMAT(created_at,'%Y-%m') AS m, COUNT(*) AS c")->where('created_at >=', array_key_first($dm) . '-01')->where('merged_into', null)->groupBy('m')->get()->getResultArray() as $r) {
            if (isset($dm[$r['m']])) {
                $dm[$r['m']]['c'] = (int) $r['c'];
            }
        }
        $dstat  = $db->table('doctors')->select('status, COUNT(*) AS c')->where('merged_into', null)->groupBy('status')->get()->getResultArray();
        $cities = $db->table('doctors')->select('city, COUNT(*) AS c')->where('status', 'active')->where('city IS NOT NULL', null, false)->where('city !=', '')->groupBy('city')->orderBy('c', 'DESC')->limit(8)->get()->getResultArray();
        $gq     = $db->table('gift_stock_moves g')->select('i.name, SUM(g.qty) AS q')->join('gift_items i', 'i.id = g.gift_item_id')->where('g.type', 'given')->where('g.created_at >=', date('Y-m-d', strtotime('-90 days')))->groupBy('g.gift_item_id')->orderBy('q', 'DESC')->limit(8);
        $gifts  = $this->in($gq, 'g.field_user_id')->get()->getResultArray();

        // ---- Doctor specialities: approved sales over the same six months
        $spec = "COALESCE(NULLIF(d.specialty, ''), 'Not set')";
        $sq   = $db->table('invoices i')->select("$spec AS spec, p.name AS product, SUM(ii.line_total * (1 - i.discount / 100)) AS amt", false)
            ->join('doctors d', 'd.id = i.doctor_id')->join('invoice_items ii', 'ii.invoice_id = i.id')->join('products p', 'p.id = ii.product_id')
            ->where('i.status', 'approved')->where('i.approved_at >=', $first)->groupBy('spec, ii.product_id')->orderBy('amt', 'DESC');
        $bySpec = $topProduct = [];
        foreach ($this->in($sq, 'i.field_user_id')->get()->getResultArray() as $r) {
            $bySpec[$r['spec']] = ($bySpec[$r['spec']] ?? 0) + (float) $r['amt'];
            $topProduct[$r['spec']] ??= ['label' => $r['spec'] . ': ' . $r['product'], 'amt' => round((float) $r['amt'])];   // rows come biggest first
        }
        arsort($bySpec);
        $bySpec = array_slice($bySpec, 0, 10, true);
        usort($topProduct, static fn ($a, $b) => $b['amt'] <=> $a['amt']);
        $topProduct = array_slice($topProduct, 0, 10);

        return $this->response->setJSON([
            'speciality' => [
                'sales'   => ['labels' => array_keys($bySpec), 'data' => array_map('round', array_values($bySpec))],
                'product' => ['labels' => array_column($topProduct, 'label'), 'data' => array_column($topProduct, 'amt')],
            ],
            'sales' => [
                'months' => array_column($months, 'label'), 'approved' => array_map('round', array_column($months, 'approved')), 'target' => array_map(fn ($m) => Hb::monthTarget($m, $this->ids), array_keys($months)), 'entered' => array_map('round', array_column($months, 'entered')),
                'top' => ['labels' => array_column($top, 'name'), 'data' => array_map('round', array_column($top, 'amt'))],
                'pipeline' => ['labels' => self::pretty($pipe), 'data' => array_map('intval', array_column($pipe, 'c'))],
            ],
            'field' => [
                'days' => array_column($days, 'label'), 'calls' => array_column($days, 'calls'),
                'visits' => ['labels' => self::pretty($vstat), 'keys' => array_column($vstat, 'status'), 'data' => array_map('intval', array_column($vstat, 'c'))],
            ],
            'attendance' => [
                'days' => array_column($days, 'label'), 'pct' => $attPct, 'people' => count($pid),
                'teams' => ['labels' => array_column($byTeam, 'name'), 'present' => array_column($byTeam, 'present'), 'leave' => array_column($byTeam, 'leave'), 'absent' => array_column($byTeam, 'absent')],
            ],
            'network' => [
                'months' => array_column($dm, 'label'), 'added' => array_column($dm, 'c'),
                'status' => ['labels' => self::pretty($dstat), 'data' => array_map('intval', array_column($dstat, 'c'))],
                'cities' => ['labels' => array_column($cities, 'city'), 'data' => array_map('intval', array_column($cities, 'c'))],
                'gifts'  => ['labels' => array_column($gifts, 'name'), 'data' => array_map('intval', array_column($gifts, 'q'))],
            ],
        ]);
    }
}
