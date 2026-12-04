<?php

namespace App\Controllers;

use App\Libraries\Hb;

/** The signed-in user's own profile photo (all roles). */
class Profile extends BaseController
{
    public function index()
    {
        // Field Users do this on the "More" screen of the field app.
        if (current_user()['role'] === 'field_user') {
            return redirect()->to('/field/more');
        }
        return view('admin/profile', [
            'title' => 'My photo',
            'u'     => db_connect()->table('users')->where('id', current_user()['id'])->get()->getRowArray(),
        ]);
    }

    public function photo()
    {
        [$path, $error] = Hb::saveAvatar($this->request->getFile('photo'));
        if (! $path) {
            return redirect()->back()->with('error', $error ?? 'Choose a photo first.');
        }
        Hb::setUserPhoto(current_user()['id'], $path);
        return redirect()->back()->with('success', 'Photo saved.');
    }

    public function removePhoto()
    {
        Hb::setUserPhoto(current_user()['id'], null);
        return redirect()->back()->with('success', 'Photo removed.');
    }
}
