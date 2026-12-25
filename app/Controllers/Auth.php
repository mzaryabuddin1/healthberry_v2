<?php

namespace App\Controllers;

use App\Libraries\Hb;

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
            return redirect()->back()->withInput()->with('error', 'This account is deactivated. Contact your manager.');
        }

        // Field users and managers must take a photo before the session starts.
        if (in_array($user['role'], ['field_user', 'manager'], true)) {
            session()->regenerate();
            session()->set('pending_login', ['id' => (int) $user['id'], 'at' => time()]);

            return redirect()->to('/sign-in-photo');
        }
        $this->signIn($user);

        return redirect()->to(home_for_role($user['role']));
    }

    public function photoForm()
    {
        $user = $this->pendingUser();
        if (! $user) {
            return redirect()->to('/login')->with('error', 'Please sign in again.');
        }

        return view('auth/login_photo', ['name' => $user['name']]);
    }

    public function photoSave()
    {
        $user = $this->pendingUser();
        if (! $user) {
            session()->setFlashdata('error', 'The sign-in timed out. Please sign in again.');

            return $this->response->setJSON(['redirect' => site_url('login')]);
        }
        $file = $this->request->getFile('photo');
        if (! $file) {
            return $this->response->setJSON(['message' => 'The photo did not reach the server. Please try again.', 'csrf' => csrf_hash()]);
        }
        if (! $file->isValid()) {
            return $this->response->setJSON(['message' => 'The photo upload failed. Please try again.', 'csrf' => csrf_hash()]);
        }
        $photo = Hb::saveImage($file, 'logins');
        if (! $photo) {
            $folder = FCPATH . 'uploads/logins';
            $reason = ! is_dir($folder) || ! is_writable($folder)
                ? 'The photo folder is not writable on the server.'
                : 'The photo could not be saved. Please try again.';

            return $this->response->setJSON(['message' => $reason, 'csrf' => csrf_hash()]);
        }
        try {
            db_connect()->table('login_photos')->insert([
                'user_id' => $user['id'], 'photo' => $photo, 'ip_address' => $this->request->getIPAddress(),
                'user_agent' => mb_substr((string) $this->request->getUserAgent(), 0, 255), 'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Login photo record failed: ' . $e->getMessage());

            return $this->response->setJSON(['message' => 'The photo was taken but sign-in could not be finished. Ask admin to run the database update.', 'csrf' => csrf_hash()]);
        }
        $this->signIn($user);

        return $this->response->setJSON(['redirect' => site_url(ltrim(home_for_role($user['role']), '/'))]);
    }

    /** The user whose password was accepted in the last five minutes and who still owes a photo. */
    private function pendingUser(): ?array
    {
        $p = session()->get('pending_login');
        if (! $p || time() - $p['at'] > 900) {
            return null;
        }

        return db_connect()->table('users')->where('id', $p['id'])->where('is_active', 1)->get()->getRowArray();
    }

    private function signIn(array $user): void
    {
        session()->regenerate();
        session()->remove('pending_login');
        session()->set([
            'user_id' => (int) $user['id'],
            'name'    => $user['name'],
            'role'    => $user['role'],
        ]);
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login')->with('success', 'You have been signed out.');
    }
}
