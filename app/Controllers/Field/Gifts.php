<?php

namespace App\Controllers\Field;

use App\Controllers\BaseController;
use App\Libraries\GiftStock;

class Gifts extends BaseController
{
    public function index()
    {
        $me = (int) current_user()['id'];

        $requests = db_connect()->table('gift_requests g')->select('g.*, i.name AS gift_name')
            ->join('gift_items i', 'i.id = g.gift_item_id', 'left')->where('g.field_user_id', $me)
            ->orderBy('g.id', 'DESC')->limit(30)->get()->getResultArray();

        return view('field/gifts', [
            'title'    => 'My gifts', 'back' => 'field/more',
            'stock'    => GiftStock::userStock([$me]),
            'doctors'  => $this->plannedDoctors($me),
            'returns'  => GiftStock::returns([$me], ['waiting', 'declined'], 10),
            'requests' => $requests,
            'history'  => GiftStock::handovers([$me], [], 30),
        ]);
    }

    /**
     * Doctors in the user's visit plan (approved plans from the last 30 days onwards), today's first,
     * then upcoming, then past. One entry per doctor.
     */
    private function plannedDoctors(int $userId): array
    {
        $today = date('Y-m-d');
        $rows  = db_connect()->table('visits v')->select('v.id AS visit_id, v.visit_date, v.status, d.id, d.name, d.area, d.city')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.assigned_to', $userId)->where('v.target_type', 'doctor')->where('d.status', 'active')
            ->whereIn('v.status', ['planned', 'checked_in', 'completed'])
            ->where('v.visit_date >=', date('Y-m-d', strtotime('-30 days')))
            ->get()->getResultArray();

        // today (0), upcoming soonest first (1), past latest first (2)
        $rank = static fn ($r) => $r['visit_date'] === $today ? [0, 0] : ($r['visit_date'] > $today ? [1, strtotime($r['visit_date'])] : [2, -strtotime($r['visit_date'])]);
        usort($rows, static fn ($a, $b) => [$rank($a), $a['name']] <=> [$rank($b), $b['name']]);

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['id']] ??= $r;
        }

        return $out;
    }

    public function form()
    {
        $db = db_connect();

        return view('field/gift_form', [
            'title'   => 'Request a gift', 'back' => 'field/gifts',
            'items'   => $db->table('gift_items')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'stock'   => GiftStock::availableMap(),
        ]);
    }

    /** Field user asks for gifts for their own bag; an admin approves it. */
    public function request()
    {
        $db = db_connect();
        $me = current_user();
        $p  = $this->request->getPost();

        $qty  = (int) ($p['qty'] ?? 0);
        $item = $this->giftItemId($p);
        if ($item < 0) {
            return redirect()->back()->withInput()->with('error', 'That gift is not available.');
        }
        if (! $item || $qty < 1) {
            return redirect()->back()->withInput()->with('error', 'Choose a gift, or type a new gift name, and enter a quantity.');
        }
        if ($qty > 1000) {
            return redirect()->back()->withInput()->with('error', 'That quantity is too large.');
        }
        $date = trim((string) ($p['expected_date'] ?? ''));
        if ($date !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return redirect()->back()->withInput()->with('error', 'Enter a valid date.');
        }

        $now = date('Y-m-d H:i:s');
        $db->table('gift_requests')->insert([
            'field_user_id' => $me['id'], 'gift_item_id' => $item, 'qty' => $qty,
            'expected_date' => $date ?: null, 'request_note' => trim((string) ($p['note'] ?? '')) ?: null,
            'status' => 'requested', 'requested_by' => $me['id'], 'created_at' => $now, 'updated_at' => $now,
        ]);
        audit('gift', (int) $db->insertID(), 'requested');
        \App\Libraries\Notify::approversOf((int) $me['id'], 'Gift request', $me['name'] . ' asked for ' . $qty . ' gift unit(s).', 'admin/gifts');

        return redirect()->to('/field/gifts')->with('success', 'Request sent. The gifts show in your account once approved.');
    }

    /**
     * Existing gift id, or a newly typed name saved as a gift item.
     * Returns 0 when nothing usable was entered, and -1 when the name is an inactive gift.
     */
    private function giftItemId(array $p): int
    {
        $db   = db_connect();
        $id   = (int) ($p['gift_item_id'] ?? 0);
        $name = trim(preg_replace('/\s+/', ' ', (string) ($p['gift_name'] ?? '')) ?? '');
        if ($id) {
            $row = $db->table('gift_items')->where('id', $id)->get()->getRowArray();
            if ($row && (int) $row['is_active'] === 1) {
                return $id;
            }
        }
        if ($name === '' || mb_strlen($name) > 150) {
            return 0;
        }
        foreach ($db->table('gift_items')->get()->getResultArray() as $row) {
            if (mb_strtolower(trim((string) $row['name'])) !== mb_strtolower($name)) {
                continue;
            }
            return (int) $row['is_active'] === 1 ? (int) $row['id'] : -1;
        }
        $now = date('Y-m-d H:i:s');
        $db->table('gift_items')->insert(['name' => $name, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $newId = (int) $db->insertID();
        audit('gift_item', $newId, 'created', $name);

        return $newId;
    }

    public function cancel(int $id)
    {
        $db = db_connect();
        $g  = $db->table('gift_requests')->where('id', $id)->where('field_user_id', current_user()['id'])->get()->getRowArray();
        if (! $g || $g['status'] !== 'requested') {
            return redirect()->back()->with('error', 'Only requests that are still waiting for approval can be cancelled.');
        }
        $db->table('gift_requests')->where('id', $id)->update(['status' => 'cancelled', 'reason' => 'Cancelled by field user', 'updated_at' => date('Y-m-d H:i:s')]);
        audit('gift', $id, 'cancelled', 'by field user');

        return redirect()->back()->with('success', 'Request cancelled.');
    }

    /** Give gifts from the bag to a doctor in the visit plan. */
    public function give()
    {
        $me     = (int) current_user()['id'];
        $p      = $this->request->getPost();
        $item   = (int) ($p['gift_item_id'] ?? 0);
        $doctor = (int) ($p['doctor_id'] ?? 0);
        $qty    = (int) ($p['qty'] ?? 0);
        if (! $item || ! $doctor || $qty < 1) {
            return redirect()->back()->withInput()->with('error', 'Choose a gift, a doctor and a quantity.');
        }
        if (! isset($this->plannedDoctors($me)[$doctor])) {
            return redirect()->back()->withInput()->with('error', 'Choose a doctor from your visit plan.');
        }
        // Link the gift to the latest valid call on this doctor, if there is one.
        $visit = db_connect()->table('visits')->where('assigned_to', $me)->where('doctor_id', $doctor)->whereIn('status', ['checked_in', 'completed'])
            ->orderBy('visit_date', 'DESC')->orderBy('id', 'DESC')->get()->getRowArray();
        if ($err = GiftStock::give($me, $item, $doctor, $qty, trim((string) ($p['note'] ?? '')), $visit ? (int) $visit['id'] : null)) {
            return redirect()->back()->withInput()->with('error', $err);
        }
        audit('gift_item', $item, 'given', "qty $qty to doctor $doctor");
        $left = GiftStock::bag($me, $item)['holding'];

        return redirect()->to('/field/gifts')->with('success', "Handover of $qty recorded. $left left with you.");
    }

    /** Send units back to the admin; they stay with the field user until the admin confirms. */
    public function sendBack()
    {
        $p    = $this->request->getPost();
        $item = (int) ($p['gift_item_id'] ?? 0);
        $qty  = (int) ($p['qty'] ?? 0);
        if (! $item || $qty < 1) {
            return redirect()->back()->withInput()->with('error', 'Choose a gift and a quantity.');
        }
        if ($err = GiftStock::askReturn((int) current_user()['id'], $item, $qty, trim((string) ($p['note'] ?? '')))) {
            return redirect()->back()->withInput()->with('error', $err);
        }
        audit('gift_item', $item, 'return_requested', "qty $qty");

        return redirect()->to('/field/gifts')->with('success', 'Return sent. Hand the gifts to the admin, who will confirm them.');
    }

    public function withdrawReturn(int $id)
    {
        if (! db_connect()->table('gift_returns')->where('id', $id)->where('field_user_id', current_user()['id'])->countAllResults()) {
            return redirect()->back()->with('error', 'Return not found.');
        }
        if ($err = GiftStock::closeReturn($id, 'withdrawn')) {
            return redirect()->back()->with('error', $err);
        }
        audit('gift_return', $id, 'withdrawn');

        return redirect()->back()->with('success', 'Return withdrawn.');
    }
}
