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
            return redirect()->to('/login')->with('error', 'The sign-in timed out. Please sign in again.');
        }
        $photo = $this->savePostedPhoto();
        if (! $photo) {
            $folder = FCPATH . 'uploads/logins';
            $reason = ! is_dir($folder) || ! is_writable($folder)
                ? 'The photo folder is not writable on the server.'
                : 'The photo could not be saved. Please try again.';
            log_message('error', 'Sign-in photo was not saved.');

            return redirect()->to('/sign-in-photo')->with('error', $reason);
        }
        try {
            db_connect()->table('login_photos')->insert([
                'user_id' => $user['id'], 'photo' => $photo, 'ip_address' => $this->request->getIPAddress(),
                'user_agent' => mb_substr((string) $this->request->getUserAgent(), 0, 255), 'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Login photo record failed: ' . $e->getMessage());

            return redirect()->to('/sign-in-photo')->with('error', 'The photo was taken but sign-in could not be finished. Ask admin to run the database update.');
        }
        $this->signIn($user);

        return redirect()->to(home_for_role($user['role']));
    }

    /** Save the camera photo from the uploaded file, or from the fallback photo field. */
    private function savePostedPhoto(): ?string
    {
        $file = $this->request->getFile('photo');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $saved = Hb::saveImage($file, 'logins');
            if ($saved) {
                return $saved;
            }
            log_message('error', 'Sign-in photo upload failed. error=' . $file->getError() . ' mime=' . Hb::imageMime($file));
        }

        $raw = (string) $this->request->getPost('photo_data');
        if (! str_starts_with($raw, 'data:image/jpeg;base64,')) {
            log_message('error', 'Sign-in photo did not reach the server.');

            return null;
        }
        $b64 = str_replace(' ', '+', substr($raw, strlen('data:image/jpeg;base64,')));
        $bin = base64_decode($b64, true);
        if ($bin === false || strlen($bin) < 100 || strlen($bin) > 2_000_000 || ! str_starts_with($bin, "\xFF\xD8\xFF")) {
            log_message('error', 'Sign-in photo data was not a valid JPEG.');

            return null;
        }
        $dir = FCPATH . 'uploads/logins';
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return null;
        }
        if (! is_writable($dir)) {
            return null;
        }
        $name = time() . '_' . bin2hex(random_bytes(8)) . '.jpg';
        if (file_put_contents($dir . '/' . $name, $bin) === false) {
            return null;
        }

        return 'uploads/logins/' . $name;
    }

    /** The user whose password was accepted recently and who still owes a photo. */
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

    /** Leave a Login as session and restore the Super Admin who started it. */
    public function stopLoginAs()
    {
        $adminId = (int) session()->get('impersonator_id');
        if (! $adminId) {
            return redirect()->to(home_for_role(session()->get('role')));
        }
        $admin = db_connect()->table('users')->where('id', $adminId)->where('role', 'super_admin')->where('is_active', 1)->get()->getRowArray();
        if (! $admin) {
            session()->destroy();

            return redirect()->to('/login')->with('error', 'Please sign in again.');
        }
        session()->regenerate();
        session()->remove('impersonator_id');
        session()->remove('impersonator_name');
        session()->set([
            'user_id' => (int) $admin['id'],
            'name'    => $admin['name'],
            'role'    => $admin['role'],
        ]);

        return redirect()->to('/admin/users')->with('success', 'You are back as Super Admin.');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login')->with('success', 'You have been signed out.');
    }
}
