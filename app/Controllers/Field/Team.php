<?php

namespace App\Controllers\Field;

use App\Controllers\BaseController;
use App\Libraries\Hb;
use App\Libraries\UserStats;

/** Field Manager screens: the team's attendance / call / sales progress and visit planning. */
class Team extends BaseController
{
    /** Active members the manager may see (team + direct reports), without the manager. */
    private function members(): array
    {
        $me  = current_user();
        $ids = array_values(array_diff(Hb::scopeUserIds($me) ?? [], [$me['id']]));
        if (! $ids) {
            return [];
        }
        return db_connect()->table('users')->select('id, name, role, mobile, is_active, photo')->whereIn('id', $ids)->orderBy('is_active', 'DESC')->orderBy('name')->get()->getResultArray();
    }

    public function index()
    {
        $me      = current_user();
        $members = $this->members();
        $today   = UserStats::today(array_merge([$me['id']], array_column($members, 'id')));
        $holiday = UserStats::holidays(date('Y-m-d'), date('Y-m-d'));
        $team    = db_connect()->table('teams t')->select('t.name, t.radius_m, t.location_label')->join('users u', 'u.team_id = t.id')->where('u.id', $me['id'])->get()->getRowArray();

        return view('field/team', [
            'title' => 'My team', 'hbf' => '', 'members' => $members, 'today' => $today, 'me' => $me,
            'pendingInv' => db_connect()->table('invoices')->whereIn('field_user_id', Hb::scopeUserIds($me))->whereIn('status', ['submitted', 'verified'])->countAllResults(),
            'pendingLeave' => db_connect()->table('leaves')->whereIn('user_id', array_column($members, 'id') ?: [0])->where('status', 'pending')->countAllResults(),
            'goal' => Hb::dailyTarget(), 'holiday' => reset($holiday) ?: null, 'team' => $team,
        ]);
    }

    public function member(int $id)
    {
        $me = current_user();
        if (! in_array($id, Hb::scopeUserIds($me) ?? [], true)) {
            return redirect()->to('/field/team')->with('error', 'That user is not in your team.');
        }
        $u = db_connect()->table('users')->where('id', $id)->get()->getRowArray();
        if (! $u) {
            return redirect()->to('/field/team')->with('error', 'User not found.');
        }
        $m = UserStats::month($this->request->getGet('month'));

        return view('field/team_member', [
            'title' => $u['name'], 'back' => 'field/team', 'hbf' => '', 'u' => $u, 'm' => $m, 's' => UserStats::summary($id, $m['from'], $m['to']),
        ]);
    }

    public function planForm()
    {
        $me   = current_user();
        $sel  = (int) ($this->request->getGet('user') ?: $me['id']);
        $users = array_merge([['id' => $me['id'], 'name' => $me['name'] . ' (me)']], array_map(static fn ($m) => ['id' => $m['id'], 'name' => $m['name']], array_filter($this->members(), static fn ($m) => $m['is_active'])));

        return view('field/team_plan', [
            'title' => 'Plan visits', 'back' => 'field/team', 'hbf' => '', 'users' => $users, 'sel' => $sel, 'me' => $me,
            'doctors'  => $this->cityParties('doctors'),
            'chemists' => $this->cityParties('chemists'),
            'city'     => Hb::userCity((int) $me['id']),
        ]);
    }

    /** Active doctors or chemists in the manager's city. */
    private function cityParties(string $type): array
    {
        $city = Hb::userCity((int) current_user()['id']);
        if ($city === '') {
            return [];
        }
        $q = db_connect()->table($type === 'doctors' ? 'doctors' : 'chemists')->where('status', 'active')->where('city', $city);

        return $type === 'doctors'
            ? $q->select('id, name, area, clinic_name')->orderBy('name')->get()->getResultArray()
            : $q->select('id, shop_name AS name, area')->orderBy('shop_name')->get()->getResultArray();
    }
}
