<?php

namespace App\Controllers;

class Auth extends BaseController
{
    public function login()
    {
        if (session()->get('user_id')) {
            return redirect()->to(home_for_role(session()->get('role')));
        }
        return view('auth/login');
    }

    public function attempt()
    {
        $loginId  = trim((string) $this->request->getPost('login_id'));
        $password = (string) $this->request->getPost('password');

        $user = db_connect()->table('users')->where('login_id', $loginId)->get()->getRowArray();

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Invalid login ID or password.');
        }
        if (! (int) $user['is_active']) {
            $why = match ($user['approval_status'] ?? 'live') {
                'pending'  => 'This account is waiting for Super Admin approval and cannot sign in yet.',
                'rejected' => 'This account was not approved. Contact your manager.',
                default    => 'This account is deactivated. Contact your manager.',
            };

            return redirect()->back()->withInput()->with('error', $why);
        }

        session()->regenerate();
        session()->set([
            'user_id' => (int) $user['id'],
            'name'    => $user['name'],
            'role'    => $user['role'],
        ]);

        return redirect()->to(home_for_role($user['role']));
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login')->with('success', 'You have been signed out.');
    }
}
