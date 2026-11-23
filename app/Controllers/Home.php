<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        return redirect()->to(home_for_role(session()->get('role')));
    }
}
