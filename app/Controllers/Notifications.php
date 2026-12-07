<?php

namespace App\Controllers;

/** The bell: a list of the signed-in user's notifications (back office and field app). */
class Notifications extends BaseController
{
    private function field(): bool
    {
        return str_starts_with(trim(service('uri')->getPath(), '/'), 'field');
    }

    private function base(): string
    {
        return $this->field() ? 'field' : 'admin';
    }

    public function index()
    {
        $rows = db_connect()->table('notifications')->where('user_id', current_user()['id'])->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();

        return view('notifications/index', [
            'title' => 'Notifications', 'rows' => $rows, 'layout' => $this->field() ? 'layouts/field' : 'layouts/admin',
            'base' => $this->base(), 'hbf' => '', 'back' => $this->field() ? 'field' : null,
        ]);
    }

    /** Mark one as read and go to what it is about. */
    public function open(int $id)
    {
        $db = db_connect();
        $n  = $db->table('notifications')->where('id', $id)->where('user_id', current_user()['id'])->get()->getRowArray();
        if (! $n) {
            return redirect()->to('/' . $this->base() . '/notifications');
        }
        $db->table('notifications')->where('id', $id)->update(['is_read' => 1]);

        return redirect()->to($n['url'] ? '/' . ltrim($n['url'], '/') : '/' . $this->base() . '/notifications');
    }

    public function readAll()
    {
        db_connect()->table('notifications')->where('user_id', current_user()['id'])->update(['is_read' => 1]);

        return redirect()->to('/' . $this->base() . '/notifications')->with('success', 'All marked as read.');
    }
}
