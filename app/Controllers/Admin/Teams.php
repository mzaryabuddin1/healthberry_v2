<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * Team management (Super Admin). A user belongs to at most one team (users.team_id).
 * Each team has an attendance point + radius on the map; members mark daily attendance there.
 */
class Teams extends BaseController
{
    public function index()
    {
        $db   = db_connect();
        $teams = $db->table('teams t')
            ->select('t.*, m.name AS manager_name, (SELECT COUNT(*) FROM users u WHERE u.team_id = t.id AND u.role = \'field_user\') AS members')
            ->join('users m', 'm.id = t.manager_id', 'left')
            ->orderBy('t.is_active', 'DESC')->orderBy('t.name')->get()->getResultArray();
        $unassigned = $db->table('users')->whereIn('role', ['field_user', 'manager'])->where('is_active', 1)->where('team_id', null)->countAllResults();

        return view('admin/teams/index', ['title' => 'Teams', 'teams' => $teams, 'unassigned' => $unassigned]);
    }

    public function form(?int $id = null)
    {
        $db   = db_connect();
        $team = $id ? $db->table('teams')->where('id', $id)->get()->getRowArray() : null;
        if ($id && ! $team) {
            return redirect()->to('/admin/teams')->with('error', 'Team not found.');
        }
        $users = $db->table('users u')->select('u.id, u.name, u.role, u.team_id, u.is_active, t.name AS team_name')
            ->join('teams t', 't.id = u.team_id', 'left')
            ->whereIn('u.role', ['field_user', 'manager'])->orderBy('u.name')->get()->getResultArray();

        return view('admin/teams/form', [
            'title' => $id ? 'Edit team' : 'New team', 'team' => $team, 'users' => $users,
            'members' => $id ? array_column($db->table('users')->select('id')->where('team_id', $id)->get()->getResultArray(), 'id') : [],
        ]);
    }

    public function save(?int $id = null)
    {
        $db = db_connect();
        $p  = $this->request->getPost();
        $ok = $this->validateData($p, [
            'name'     => 'required|min_length[2]|max_length[120]',
            'radius_m' => 'required|is_natural_no_zero|greater_than_equal_to[20]|less_than_equal_to[5000]',
            'lat'      => 'permit_empty|decimal|greater_than_equal_to[-90]|less_than_equal_to[90]',
            'lng'      => 'permit_empty|decimal|greater_than_equal_to[-180]|less_than_equal_to[180]',
        ], ['radius_m' => ['greater_than_equal_to' => 'Radius must be between 20 and 5000 metres.', 'less_than_equal_to' => 'Radius must be between 20 and 5000 metres.']]);
        if (! $ok) {
            return redirect()->back()->withInput()->with('errors', array_values($this->validator->getErrors()));
        }
        $lat = ($p['lat'] ?? '') !== '' ? (float) $p['lat'] : null;
        $lng = ($p['lng'] ?? '') !== '' ? (float) $p['lng'] : null;
        if (($lat === null) !== ($lng === null)) {
            return redirect()->back()->withInput()->with('error', 'Set both latitude and longitude, or clear both.');
        }
        if ($db->table('teams')->where('name', trim($p['name']))->where('id !=', $id ?? 0)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'A team with this name already exists.');
        }

        $managerId = (int) ($p['manager_id'] ?? 0) ?: null;
        if ($managerId && ! $db->table('users')->where('id', $managerId)->where('role', 'manager')->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Choose a valid manager.');
        }

        // Members: only field users that are free or already in this team.
        $want = array_values(array_unique(array_map('intval', (array) ($p['members'] ?? []))));
        $ids  = $want ? array_column($db->table('users')->select('id, team_id')->whereIn('id', $want)->where('role', 'field_user')->get()->getResultArray(), 'team_id', 'id') : [];
        $clash = [];
        foreach ($ids as $uid => $tid) {
            if ($tid !== null && (int) $tid !== (int) $id) {
                $clash[] = $uid;
            }
        }
        if ($clash) {
            return redirect()->back()->withInput()->with('error', 'Some selected users already belong to another team. A user can be in one team only.');
        }
        if ($managerId) {
            $mt = $db->table('users')->select('team_id')->where('id', $managerId)->get()->getRowArray();
            if ($mt && $mt['team_id'] !== null && (int) $mt['team_id'] !== (int) $id) {
                return redirect()->back()->withInput()->with('error', 'That manager already leads another team.');
            }
        }
        $members = array_map('intval', array_keys($ids));

        $now = date('Y-m-d H:i:s');
        $row = [
            'name' => trim($p['name']), 'manager_id' => $managerId, 'lat' => $lat, 'lng' => $lng,
            'radius_m' => (int) $p['radius_m'], 'location_label' => trim((string) ($p['location_label'] ?? '')) ?: null,
            'is_active' => isset($p['is_active']) ? 1 : 0, 'updated_at' => $now,
        ];

        $db->transStart();
        if ($id) {
            $db->table('teams')->where('id', $id)->update($row);
            $db->table('users')->where('team_id', $id)->update(['team_id' => null, 'manager_id' => null]);
        } else {
            $db->table('teams')->insert($row + ['created_at' => $now]);
            $id = (int) $db->insertID();
        }
        if ($members) {
            $db->table('users')->whereIn('id', $members)->update(['team_id' => $id, 'manager_id' => $managerId]);
        }
        if ($managerId) {
            $db->table('users')->where('id', $managerId)->update(['team_id' => $id]);
        }
        $db->transComplete();
        audit('team', $id, 'saved', count($members) . ' member(s)');

        return redirect()->to('/admin/teams')->with('success', 'Team saved.');
    }

    public function delete(int $id)
    {
        $db = db_connect();
        if (! $db->table('teams')->where('id', $id)->countAllResults()) {
            return redirect()->back()->with('error', 'Team not found.');
        }
        $db->table('users')->where('team_id', $id)->update(['team_id' => null, 'manager_id' => null]);
        $db->table('teams')->where('id', $id)->delete();
        audit('team', $id, 'deleted');

        return redirect()->to('/admin/teams')->with('success', 'Team deleted. Its members are free to join another team. Past attendance is kept.');
    }
}
