<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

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
        $q  = db_connect()->table('users u')->select('u.*, m.name AS manager_name')->join('users m', 'm.id = u.manager_id', 'left');
        if ($me['role'] === 'manager') {
            $q->where('u.manager_id', $me['id']);
        }
        if ($role = $this->request->getGet('role')) {
            $q->where('u.role', $role);
        }
        return view('admin/users/index', ['title' => 'Users', 'users' => $q->orderBy('u.role')->orderBy('u.name')->get()->getResultArray()]);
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

        $row = [
            'name'       => trim($p['name']),
            'mobile'     => trim($p['mobile'] ?? ''),
            'email'      => trim($p['email'] ?? ''),
            'login_id'   => trim($p['login_id']),
            'role'       => $role,
            'is_active'  => isset($p['is_active']) ? 1 : 0,
            'manager_id' => $role === 'field_user' ? ($me['role'] === 'manager' ? $me['id'] : (($p['manager_id'] ?? '') ?: null)) : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if (! empty($p['password'])) {
            $row['password_hash'] = password_hash($p['password'], PASSWORD_DEFAULT);
        }

        if ($id) {
            $target = $db->table('users')->where('id', $id)->get()->getRowArray();
            if (! $target || ! $this->canManage($target)) {
                return redirect()->to('/admin/users')->with('error', 'Not allowed.');
            }
            $db->table('users')->where('id', $id)->update($row);
            audit('user', $id, 'updated');
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $db->table('users')->insert($row);
            audit('user', (int) $db->insertID(), 'created');
        }
        return redirect()->to('/admin/users')->with('success', 'User saved.');
    }

    public function toggle(int $id)
    {
        $db = db_connect();
        $u  = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $u || ! $this->canManage($u) || $id === $this->me()['id']) {
            return redirect()->back()->with('error', 'Not allowed.');
        }
        $new = $u['is_active'] ? 0 : 1;
        $db->table('users')->where('id', $id)->update(['is_active' => $new, 'updated_at' => date('Y-m-d H:i:s')]);
        audit('user', $id, $new ? 'activated' : 'deactivated');
        return redirect()->back()->with('success', 'User ' . ($new ? 'activated' : 'deactivated') . '. History is kept.');
    }
}
