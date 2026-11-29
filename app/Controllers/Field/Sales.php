<?php

namespace App\Controllers\Field;

use App\Controllers\BaseController;

class Sales extends BaseController
{
    /** Offline-capable "add sale" page; the form itself is built in the browser from the cached plan. */
    public function form()
    {
        return view('field/sale_form', ['title' => 'Add sale', 'back' => 'field/invoices', 'hbf' => 'sale']);
    }
}
