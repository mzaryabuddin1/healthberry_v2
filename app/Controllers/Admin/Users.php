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

    private const PER_PAGE = 20;

    /** Sort key in the URL => column. */
    private const SORTS = [
        'name' => 'u.name', 'login_id' => 'u.login_id', 'role' => 'u.role', 'team' => 't.name', 'manager' => 'm.name',
        'city' => 'u.city', 'status' => 'u.is_active', 'created' => 'u.created_at',
    ];

    public function index()
    {
        $me    = $this->me();
        $db    = db_connect();
        $get   = fn (string $k): string => is_string($v = $this->request->getGet($k)) ? trim($v) : '';
        $f     = ['q' => $get('q'), 'role' => $get('role'), 'team' => $get('team'), 'city' => $get('city'), 'status' => $get('status')];
        $scope = static function ($b) use ($me) {
            if ($me['role'] === 'manager') {
                $b->where('u.manager_id', $me['id']);
            }

            return $b;
        };

        $q = $scope($db->table('users u')->select('u.*, m.name AS manager_name, t.name AS team_name')->join('users m', 'm.id = u.manager_id', 'left')->join('teams t', 't.id = u.team_id', 'left'));
        if ($f['q'] !== '') {
            $q->groupStart()->like('u.name', $f['q'])->orLike('u.login_id', $f['q'])->orLike('u.email', $f['q'])->orLike('u.mobile', $f['q'])->groupEnd();
        }
        if ($f['role'] !== '') {
            $q->where('u.role', $f['role']);
        }
        if ($f['team'] !== '') {
            $q->where('u.team_id', (int) $f['team']);
        }
        if ($f['city'] !== '') {
            $q->where('u.city', $f['city']);
        }
        if ($f['status'] === 'pending') {
            $q->where('u.pending_approval', 1);
        } elseif ($f['status'] === 'active' || $f['status'] === 'inactive') {
            $q->where('u.pending_approval', 0)->where('u.is_active', $f['status'] === 'active' ? 1 : 0);
        }

        $total = $q->countAllResults(false);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min($pages, max(1, (int) $get('page')));
        $sort = isset(self::SORTS[$get('sort')]) ? $get('sort') : '';
        $dir  = $get('dir') === 'desc' ? 'desc' : 'asc';
        if ($sort === '') {
            $q->orderBy('u.role')->orderBy('u.name');
        } else {
            $q->orderBy(self::SORTS[$sort], $dir);
            if ($sort !== 'name') {
                $q->orderBy('u.name');
            }
        }
        $users = $q->orderBy('u.id', $sort === 'created' ? $dir : 'asc')->get(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->getResultArray();

        $cities = $scope($db->table('users u')->select('u.city')->distinct()->where('u.city IS NOT NULL', null, false)->where('u.city !=', '')->orderBy('u.city'))->get()->getResultArray();

        return view('admin/users/index', [
            'title'   => 'Users',
            'users'   => $users,
            'f'       => $f,
            'sort'    => $sort,
            'dir'     => $dir,
            'cities'  => array_column($cities, 'city'),
            'teams'   => $db->table('teams')->select('id, name')->orderBy('name')->get()->getResultArray(),
            'total'   => $total,
            'page'    => $page,
            'pages'   => $pages,
            'perPage' => self::PER_PAGE,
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
            'city'     => 'permit_empty|is_not_unique[cities.name]',
            'daily_call_target' => 'permit_empty|is_natural_no_zero|less_than_equal_to[100]',
        ];
        if (! $id) {
            $rules['password'] = 'required|min_length[6]';
        }
        $data = array_merge($p, ['role' => $role]);
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $row = [
            'name'       => trim($p['name']),
            'mobile'     => trim($p['mobile'] ?? ''),
            'email'      => trim($p['email'] ?? ''),
            'city'       => ($p['city'] ?? '') ?: null,
            'login_id'   => trim($p['login_id']),
            'role'       => $role,
            'is_active'  => isset($p['is_active']) ? 1 : 0,
            'manager_id' => $role === 'field_user' ? ($me['role'] === 'manager' ? $me['id'] : (($p['manager_id'] ?? '') ?: null)) : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if (($p['daily_call_target'] ?? '') !== '') {
            $row['daily_call_target'] = (int) $p['daily_call_target'];
        } elseif (! $id) {
            $row['daily_call_target'] = Hb::dailyTarget();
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
        // A manager cannot activate anyone: a new user (or one still waiting) stays inactive until Super Admin approves.
        $byManager = $me['role'] === 'manager';
        if ($byManager && (! $id || ! empty($target['pending_approval']))) {
            $row['is_active'] = 0;
            $row['pending_approval'] = 1;
        } elseif ($byManager && $id) {
            $row['is_active'] = $target['is_active'];   // the form has no active switch for managers
        } elseif ($row['is_active']) {
            $row['pending_approval'] = 0;   // Super Admin saving a user as active approves it
        }
        // Check the photo before saving anything, so a bad file does not leave a half-saved form.
        [$photo, $photoError] = Hb::saveAvatar($this->request->getFile('photo'));
        if ($photoError) {
            return redirect()->back()->withInput()->with('errors', [$photoError]);
        }

        if ($id) {
            $db->table('users')->where('id', $id)->update($row);
            audit('user', $id, 'updated');
            $userId = $id;
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $db->table('users')->insert($row);
            $userId = (int) $db->insertID();
            audit('user', $userId, 'created');
            if ($byManager) {
                Notify::role('super_admin', 'New user waiting for approval', $row['name'] . ' (' . role_label($role) . ') was added by ' . $me['name'] . '. The account stays inactive until you approve it.', 'admin/users');
            }
        }
        // A new target applies to today straight away.
        \App\Libraries\DayAttendance::refresh($userId, date('Y-m-d'));
        if ($photo || ($id && ! empty($p['remove_photo']))) {
            Hb::setUserPhoto($userId, $photo);
        }
        return redirect()->to('/admin/users')->with('success', $byManager && ! $id ? 'User saved as inactive. Super Admin has been notified to approve the account.' : 'User saved.');
    }

    /** Super Admin approves a user added by a manager: the account becomes active. */
    public function approve(int $id)
    {
        $db = db_connect();
        $u  = $db->table('users')->where('id', $id)->where('pending_approval', 1)->get()->getRowArray();
        if (! $u) {
            return redirect()->back()->with('error', 'This user is not waiting for approval.');
        }
        $db->table('users')->where('id', $id)->update(['is_active' => 1, 'pending_approval' => 0, 'updated_at' => date('Y-m-d H:i:s')]);
        audit('user', $id, 'approved');
        if ($u['manager_id']) {
            Notify::to((int) $u['manager_id'], 'User approved', $u['name'] . ' is now active and can sign in.', 'admin/users');
        }

        return redirect()->back()->with('success', $u['name'] . ' approved and activated.');
    }

    public function reject(int $id)
    {
        $db = db_connect();
        $u  = $db->table('users')->where('id', $id)->where('pending_approval', 1)->get()->getRowArray();
        if (! $u) {
            return redirect()->back()->with('error', 'This user is not waiting for approval.');
        }
        $reason = trim((string) $this->request->getPost('reason'));
        $db->table('users')->where('id', $id)->update(['pending_approval' => 0, 'updated_at' => date('Y-m-d H:i:s')]);
        audit('user', $id, 'not_approved', $reason ?: null);
        if ($u['manager_id']) {
            Notify::to((int) $u['manager_id'], 'User not approved', $u['name'] . ' stays inactive.' . ($reason !== '' ? ' Reason: ' . $reason : ''), 'admin/users');
        }

        return redirect()->back()->with('success', $u['name'] . ' was not approved and stays inactive.');
    }

    /** Super Admin opens the app as this user, without their password or sign-in photo. */
    public function loginAs(int $id)
    {
        $me = $this->me();
        if ($me['role'] !== 'super_admin' || session()->get('impersonator_id')) {
            return redirect()->back()->with('error', 'Not allowed.');
        }
        if ($id === $me['id']) {
            return redirect()->back()->with('error', 'You are already signed in as this user.');
        }
        $user = db_connect()->table('users')->where('id', $id)->get()->getRowArray();
        if (! $user || ! (int) $user['is_active'] || ! empty($user['pending_approval'])) {
            return redirect()->back()->with('error', 'This user cannot be signed in.');
        }

        audit('user', $id, 'login_as', $user['name']);
        session()->regenerate();
        session()->set([
            'user_id'            => (int) $user['id'],
            'name'               => $user['name'],
            'role'               => $user['role'],
            'impersonator_id'    => $me['id'],
            'impersonator_name'  => $me['name'],
        ]);

        return redirect()->to(home_for_role($user['role']))->with('success', 'You are now signed in as ' . $user['name'] . '.');
    }

    public function toggle(int $id)
    {
        $db = db_connect();
        $u  = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $u || ! $this->canManage($u) || $id === $this->me()['id']) {
            return redirect()->back()->with('error', 'Not allowed.');
        }
        if (! empty($u['pending_approval'])) {
            return redirect()->back()->with('error', 'This user is waiting for Super Admin approval.');
        }
        $new = $u['is_active'] ? 0 : 1;
        $db->table('users')->where('id', $id)->update(['is_active' => $new, 'updated_at' => date('Y-m-d H:i:s')]);
        audit('user', $id, $new ? 'activated' : 'deactivated');
        return redirect()->back()->with('success', 'User ' . ($new ? 'activated' : 'deactivated') . '. History is kept.');
    }
}
