<?php

namespace App\Controllers;

use App\Libraries\Notify;

class Notifications extends BaseController
{
    public function index()
    {
        $me    = current_user();
        $field = $me['role'] === 'field_user' || $this->request->getGet('app') === 'field';

        return view('notifications/index', [
            'title'  => 'Notifications',
            'layout' => $field ? 'layouts/field' : 'layouts/admin',
            'back'   => $field ? 'field/more' : null,
            'field'  => $field,
            'rows'   => Notify::recent($me['id']),
            'unread' => Notify::unread($me['id']),
        ]);
    }

    public function open(int $id)
    {
        $row = Notify::markRead($id, current_user()['id']);
        if (! $row) {
            return redirect()->to('/notifications')->with('error', 'Notification not found.');
        }
        $link = (string) ($row['link'] ?? '');
        if ($link === '' || ! str_starts_with($link, '/') || str_starts_with($link, '//')) {
            $link = '/notifications';
        }

        return redirect()->to($link);
    }

    public function readAll()
    {
        Notify::markAll(current_user()['id']);
        $back = $this->request->getPost('app') === 'field' ? '/notifications?app=field' : '/notifications';

        return redirect()->to($back)->with('success', 'All notifications marked as read.');
    }
}
