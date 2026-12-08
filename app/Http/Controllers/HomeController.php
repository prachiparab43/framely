<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('profile');

        return view('home', [
            'user' => $user,
        ]);
    }
}
