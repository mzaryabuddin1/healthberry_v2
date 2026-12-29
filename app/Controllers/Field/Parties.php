<?php

namespace App\Controllers\Field;

use App\Controllers\Admin\Parties as AdminParties;
use App\Controllers\BaseController;
use App\Libraries\PartySpec;

class Parties extends BaseController
{
    public function index(string $type)
    {
        $c    = AdminParties::CFG[$type];
        $me   = current_user();
        $city = \App\Libraries\Hb::userCity((int) $me['id']);
        $q    = db_connect()->table($c['table']);
        if ($me['role'] === 'manager') {
            $team = \App\Libraries\Hb::scopeUserIds($me) ?: [(int) $me['id']];
            $q->groupStart();
            if ($city === '') {
                $q->where('requested_by', $me['id']);
            } else {
                $q->groupStart()
                    ->where('city', $city)
                    ->groupStart()->where('status', 'active')->orWhere('requested_by', $me['id'])->groupEnd()
                  ->groupEnd();
            }
            $q->orGroupStart()->whereIn('requested_by', $team)->where('status !=', 'active')->groupEnd();
            $q->groupEnd();
        } elseif ($type === 'doctors') {
            // Field users see every active doctor, plus the requests they sent.
            $q->groupStart()->where('status', 'active')->orWhere('requested_by', $me['id'])->groupEnd();
        } elseif ($city === '') {
            $q->where('requested_by', $me['id']);
        } else {
            $q->groupStart()
                ->where('city', $city)
                ->groupStart()->where('status', 'active')->orWhere('requested_by', $me['id'])->groupEnd()
              ->groupEnd();
        }
        $q->orderBy('id', 'DESC');
        // Doctors are all sent with the page. The app shows 10 at a time, so Load more needs no second request.
        if ($type !== 'doctors') {
            $q->limit(500);
        }
        $rows = $q->get()->getResultArray();

        return view('field/parties', [
            'title' => $c['title'], 'type' => $type, 'c' => $c, 'rows' => $rows, 'me' => $me, 'city' => $city, 'hbf' => 'parties',
        ]);
    }

    /** Start today's call on an active doctor, then open it so they can mark the visit. */
    public function call(int $id)
    {
        $me   = current_user();
        $city = \App\Libraries\Hb::userCity((int) $me['id']);
        $db   = db_connect();
        $docQ = $db->table('doctors')->where('id', $id)->where('status', 'active');
        // Managers still call doctors in their own city. Field users can call any active doctor.
        if ($me['role'] !== 'field_user') {
            $docQ = $city === '' ? null : $docQ->where('city', $city);
        }
        $doc = $docQ ? $docQ->get()->getRowArray() : null;
        if (! $doc) {
            $why = $me['role'] === 'field_user' ? 'That doctor cannot be called.' : ($city === '' ? 'Your account has no city, so you cannot call.' : 'That doctor is not in your city.');

            return redirect()->to('/field/doctors')->with('error', $why);
        }
        $today = date('Y-m-d');
        $visit = $db->table('visits')->where('assigned_to', $me['id'])->where('doctor_id', $id)->where('visit_date', $today)
            ->whereIn('status', ['pending_approval', 'planned', 'checked_in', 'completed'])->orderBy('id', 'DESC')->get()->getRowArray();
        if ($visit && $visit['status'] === 'pending_approval') {
            $db->table('visits')->where('id', $visit['id'])->update(['status' => 'planned', 'updated_at' => date('Y-m-d H:i:s')]);
            $visit['status'] = 'planned';
        }
        if (! $visit) {
            $now = date('Y-m-d H:i:s');
            $db->table('visits')->insert([
                'assigned_to' => $me['id'], 'created_by' => $me['id'], 'is_self_plan' => 1,
                'target_type' => 'doctor', 'doctor_id' => $id, 'chemist_id' => null,
                'visit_date' => $today, 'status' => 'planned', 'exception_status' => 'none',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $visit = ['id' => (int) $db->insertID(), 'status' => 'planned'];
        }

        return redirect()->to('/field/visits/' . $visit['id'])->with('success', $visit['status'] === 'planned' ? 'Today\'s call is ready. Mark the visit when you are at the clinic.' : 'This doctor is already on your list for today.');
    }

    /** New requests are saved by hb-field.js through field/sync/push, so they also work without internet. */
    public function form(string $type)
    {
        $c    = AdminParties::CFG[$type];
        $user = db_connect()->table('users')->select('city')->where('id', current_user()['id'])->get()->getRowArray();

        return view('field/party_form', [
            'title' => 'Request ' . $c['label'], 'back' => 'field/' . $type, 'hbf' => 'party', 'type' => $type, 'c' => $c,
            'fields' => PartySpec::fields($type), 'defaults' => ['city' => $user['city'] ?? ''],
        ]);
    }
}
