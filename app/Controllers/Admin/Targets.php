<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;

class Targets extends BaseController
{
    /** Super Admin sets Manager targets; Manager sets their Field Users' targets. */
    private function settable(): array
    {
        $me = current_user();
        $q  = db_connect()->table('users')->select('id, name, role')->where('is_active', 1);
        if ($me['role'] === 'manager') {
            $q->where('manager_id', $me['id'])->where('role', 'field_user');
        } else {
            $q->whereIn('role', ['manager', 'field_user']);
        }
        return $q->orderBy('name')->get()->getResultArray();
    }

    public function index()
    {
        $me  = current_user();
        $ids = Hb::scopeUserIds($me);
        $q = db_connect()->table('targets t')->select('t.*, u.name, u.role, s.name AS setter')
            ->join('users u', 'u.id = t.user_id')->join('users s', 's.id = t.set_by', 'left');
        if ($ids !== null) {
            $q->whereIn('t.user_id', $ids);
        }
        $rows = $q->orderBy('t.period_start', 'DESC')->limit(200)->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['achieved']  = Hb::approvedSales((int) $r['user_id'], $r['period_start'], $r['period_end'], $r['role'] === 'manager');
            $r['remaining'] = max(0, (float) $r['amount'] - $r['achieved']);
            $r['percent']   = (float) $r['amount'] > 0 ? round($r['achieved'] / $r['amount'] * 100, 1) : 0;
        }
        return view('admin/targets', ['title' => 'Targets', 'rows' => $rows, 'users' => $this->settable()]);
    }

    public function save()
    {
        $p = $this->request->getPost();
        if (! $this->validateData($p, [
            'user_id' => 'required|is_natural_no_zero', 'period_start' => 'required|valid_date[Y-m-d]',
            'period_end' => 'required|valid_date[Y-m-d]', 'amount' => 'required|decimal|greater_than[0]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if ($p['period_end'] < $p['period_start']) {
            return redirect()->back()->withInput()->with('error', 'Period end must be after start.');
        }
        if (! in_array((int) $p['user_id'], array_map('intval', array_column($this->settable(), 'id')), true)) {
            return redirect()->back()->with('error', 'You cannot set a target for that user.');
        }
        $db = db_connect();
        $db->table('targets')->insert([
            'user_id' => (int) $p['user_id'], 'period_start' => $p['period_start'], 'period_end' => $p['period_end'],
            'amount' => $p['amount'], 'set_by' => current_user()['id'], 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        audit('target', (int) $db->insertID(), 'created');
        \App\Libraries\Notify::to((int) $p['user_id'], 'New sales target', money($p['amount']) . ' for ' . date('d M', strtotime($p['period_start'])) . ' - ' . date('d M', strtotime($p['period_end'])) . '.', 'admin/targets', 'field');
        return redirect()->to('/admin/targets')->with('success', 'Target saved.');
    }
}
