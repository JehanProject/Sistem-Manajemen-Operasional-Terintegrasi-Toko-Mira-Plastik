<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class Home extends BaseController
{
    public function index(): RedirectResponse
    {
        return redirect()->to(session()->get('role_code') === 'KASIR' ? '/kasir' : '/dashboard');
    }
}
