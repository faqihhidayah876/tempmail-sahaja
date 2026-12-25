<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class MailAppController extends Controller
{
    public function landing(): View
    {
        return view('landing');
    }

    public function index(): View
    {
        return view('app');
    }
}
