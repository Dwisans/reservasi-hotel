<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;

/** Beranda publik. Sumber: docs/KONTRAK-ROUTING.md §2 #1. */
class HomeController extends Controller
{
    public function index()
    {
        return view('landing.home');
    }
}
