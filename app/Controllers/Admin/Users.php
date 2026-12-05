<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;
use App\Libraries\Notify;

class Users extends BaseController
{
    private function me(): array
    {
        return current_user();
    }

    /** Managers only manage their own Field Users. */
    private function canManage(array $target): bool
    {
        $me = $this->me();
        if ($me['role'] === 'super_admin') {
            return true;
        }
        return $target['role'] === 'field_user' && (int) $target['manager_id'] === $me['id'];
    }

    public function index()
    {
        $me = $this->me();
        $q  = db_connect()->table('users u')->select('u.*, m.name AS manager_name, t.name AS team_name')->join('users m', 'm.id = u.manager_id', 'left')->join('teams t', 't.id = u.team_id', 'left');
        if ($me['role'] === 'manager') {
            $q->where('u.manager_id', $me['id']);
        }
        if ($role = $this->request->getGet('role')) {
            $q->where('u.role', $role);
        }
        if (in_array($this->request->getGet('approval'), ['pending', 'live', 'rejected'], true)) {
            $q->where('u.approval_status', $this->request->getGet('approval'));
        }
        $wait = db_connect()->table('users')->where('approval_status', 'pending');
        if ($me['role'] === 'manager') {
            $wait->where('manager_id', $me['id']);
        }

        return view('admin/users/index', [
            'title'   => 'Users',
            'users'   => $q->orderBy('u.role')->orderBy('u.name')->get()->getResultArray(),
            'waiting' => $wait->countAllResults(),
            'me'      => $me,
        ]);
    }

    /** Progress dashboard of one user (attendance, calls, visits, sales). Visible to Super Admin, and to a manager for their own team. */
    public function dashboard(int $id)
    {
        $me  = $this->me();
        $u   = db_connect()->table('users u')->select('u.*, t.name AS team_name, mg.name AS manager_name')->join('teams t', 't.id = u.team_id', 'left')->join('users mg', 'mg.id = u.manager_id', 'left')->where('u.id', $id)->get()->getRowArray();
        $ids = \App\Libraries\Hb::scopeUserIds($me);
        if (! $u || ($ids !== null && ! in_array($id, $ids, true))) {
            return redirect()->to('/admin')->with('error', 'User not found.');
        }
        $m = \App\Libraries\UserStats::month($this->request->getGet('month'));

        return view('admin/users/dashboard', ['title' => $u['name'], 'u' => $u, 'm' => $m, 's' => \App\Libraries\UserStats::summary($id, $m['from'], $m['to'])]);
    }

    public function form(?int $id = null)
    {
        $db   = db_connect();
        $user = $id ? $db->table('users')->where('id', $id)->get()->getRowArray() : null;
        if ($id && (! $user || ! $this->canManage($user))) {
            return redirect()->to('/admin/users')->with('error', 'User not found.');
        }
        return view('admin/users/form', [
            'title'    => $id ? 'Edit user' : 'New user',
            'u'        => $user,
            'managers' => $db->table('users')->where('role', 'manager')->where('is_active', 1)->get()->getResultArray(),
            'me'       => $this->me(),
        ]);
    }

    public function save(?int $id = null)
    {
        $me = $this->me();
        $db = db_connect();
        $p  = $this->request->getPost();

        $role = $me['role'] === 'manager' ? 'field_user' : ($p['role'] ?? 'field_user');
        $rules = [
            'name'     => 'required|min_length[2]|max_length[150]',
            'login_id' => 'required|min_length[3]|max_length[100]|is_unique[users.login_id,id,' . ($id ?? 0) . ']',
            'role'     => 'in_list[super_admin,manager,field_user,sales_user]',
            'email'    => 'permit_empty|valid_email',
        ];
        if (! $id) {
            $rules['password'] = 'required|min_length[6]';
        }
        $data = array_merge($p, ['role' => $role]);
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $now = date('Y-m-d H:i:s');
        $row = [
            'name'       => trim($p['name']),
            'mobile'     => trim($p['mobile'] ?? ''),
            'email'      => trim($p['email'] ?? ''),
            'login_id'   => trim($p['login_id']),
            'role'       => $role,
            'is_active'  => isset($p['is_active']) ? 1 : 0,
            'manager_id' => $role === 'field_user' ? ($me['role'] === 'manager' ? $me['id'] : (($p['manager_id'] ?? '') ?: null)) : null,
            'city'       => trim((string) ($p['city'] ?? '')) ?: null,
            'updated_at' => $now,
        ];
        if ($row['city'] && ! $db->table('cities')->where('name', $row['city'])->countAllResults()) {
            return redirect()->back()->withInput()->with('errors', ['Choose a city from the list.']);
        }
        if (! empty($p['password'])) {
            $row['password_hash'] = password_hash($p['password'], PASSWORD_DEFAULT);
        }

        $target = null;
        if ($id) {
            $target = $db->table('users')->where('id', $id)->get()->getRowArray();
            if (! $target || ! $this->canManage($target)) {
                return redirect()->to('/admin/users')->with('error', 'Not allowed.');
            }
        }

        // A manager can request a field user, but the account stays off until Super Admin approves it.
        $requested = false;
        $promoted  = false;
        if ($me['role'] === 'manager') {
            if ($id) {
                unset($row['is_active']);
            } else {
                $row['is_active']        = 0;
                $row['approval_status']  = 'pending';
                $row['requested_by']     = $me['id'];
                $row['reject_reason']    = null;
                $requested               = true;
            }
        } elseif (! $id) {
            $row['approval_status'] = 'live';
            $row['approved_by']     = $me['id'];
            $row['approved_at']     = $now;
        } elseif ($target && ($target['approval_status'] ?? 'live') !== 'live' && ! empty($row['is_active'])) {
            $row['approval_status'] = 'live';
            $row['approved_by']     = $me['id'];
            $row['approved_at']     = $now;
            $row['reject_reason']   = null;
            $promoted               = true;
        }
        // Check the photo before saving anything, so a bad file does not leave a half-saved form.
        [$photo, $photoError] = Hb::saveAvatar($this->request->getFile('photo'));
        if ($photoError) {
            return redirect()->back()->withInput()->with('errors', [$photoError]);
        }

        if ($id) {
            $db->table('users')->where('id', $id)->update($row);
            audit('user', $id, $promoted ? 'approved' : 'updated');
            $userId = $id;
        } else {
            $row['created_at'] = $now;
            $db->table('users')->insert($row);
            $userId = (int) $db->insertID();
            audit('user', $userId, $requested ? 'requested' : 'created');
        }
        if ($photo || ($id && ! empty($p['remove_photo']))) {
            Hb::setUserPhoto($userId, $photo);
        }
        if ($requested) {
            Notify::admins(
                'user_request',
                'New user needs approval',
                $me['name'] . ' asked to add ' . $row['name'] . ' (' . $row['login_id'] . '). They cannot sign in until you approve.',
                '/admin/users?approval=pending',
                $me['id'],
                'user',
                $userId
            );
        }
        if ($promoted) {
            Notify::clear('user', $userId);
            $this->tellRequester($target, $me, true, null);
        }
        $msg = $requested ? 'Request sent to Super Admin. This user stays inactive until they approve it.' : 'User saved.';

        return redirect()->to('/admin/users')->with('success', $msg);
    }

    /** Super Admin accepts or refuses a manager's user request. */
    public function decide(int $id, string $action)
    {
        $me = $this->me();
        if ($me['role'] !== 'super_admin') {
            return redirect()->back()->with('error', 'Only Super Admin can approve users.');
        }
        $db = db_connect();
        $u  = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $u || ($u['approval_status'] ?? 'live') === 'live') {
            return redirect()->back()->with('error', 'This user is not waiting for approval.');
        }
        $reason = trim((string) $this->request->getPost('reason'));
        $now    = date('Y-m-d H:i:s');
        if ($action === 'reject' && $reason === '') {
            return redirect()->back()->with('error', 'A reason is required to reject a user.');
        }
        if ($action === 'approve') {
            $db->table('users')->where('id', $id)->update([
                'is_active' => 1, 'approval_status' => 'live', 'approved_by' => $me['id'],
                'approved_at' => $now, 'reject_reason' => null, 'updated_at' => $now,
            ]);
            audit('user', $id, 'approved');
        } else {
            $db->table('users')->where('id', $id)->update([
                'is_active' => 0, 'approval_status' => 'rejected', 'approved_by' => $me['id'],
                'approved_at' => $now, 'reject_reason' => $reason, 'updated_at' => $now,
            ]);
            audit('user', $id, 'rejected', $reason);
        }
        Notify::clear('user', $id);
        $this->tellRequester($u, $me, $action === 'approve', $action === 'reject' ? $reason : null);

        return redirect()->back()->with('success', $action === 'approve' ? $u['name'] . ' is now a live user.' : 'User request rejected.');
    }

    private function tellRequester(array $user, array $admin, bool $approved, ?string $reason): void
    {
        $to = (int) ($user['requested_by'] ?: $user['manager_id']);
        Notify::send(
            $to,
            'user_decision',
            $approved ? 'User approved' : 'User request rejected',
            $approved
                ? $user['name'] . ' can now sign in.'
                : $user['name'] . ' was not approved.' . ($reason ? ' Reason: ' . $reason : ''),
            '/admin/users',
            $admin['id'],
            'user',
            (int) $user['id']
        );
    }

    public function toggle(int $id)
    {
        $db = db_connect();
        $u  = $db->table('users')->where('id', $id)->get()->getRowArray();
        $me = $this->me();
        if (! $u || ! $this->canManage($u) || $id === $me['id']) {
            return redirect()->back()->with('error', 'Not allowed.');
        }
        if (($u['approval_status'] ?? 'live') !== 'live') {
            return redirect()->back()->with('error', 'This user is not live yet. Super Admin has to approve them first.');
        }
        $new = $u['is_active'] ? 0 : 1;
        if ($me['role'] !== 'super_admin' && $new === 1) {
            return redirect()->back()->with('error', 'Only Super Admin can make a user live.');
        }
        $db->table('users')->where('id', $id)->update(['is_active' => $new, 'updated_at' => date('Y-m-d H:i:s')]);
        audit('user', $id, $new ? 'activated' : 'deactivated');
        return redirect()->back()->with('success', 'User ' . ($new ? 'activated' : 'deactivated') . '. History is kept.');
    }
}
