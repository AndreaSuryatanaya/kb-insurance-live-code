<?php

namespace App\Http\Controllers;

// use Illuminate\Http\Request;
class HomeController extends Controller
{
    public function index()
    {
        // get data db
        // $data =

        // $data = "Hello world";

        $profile = [
            'name' => 'Budi',
            'age' => 23,
            'is_active' => true,
            'hobby' => ['mancing', 'musik', 'sepeda']
        ];

        return view('home', compact('profile'));
    }

    public function login()
    {
        return view('login');
    }

    public function welcome()
    {
        return view('welcome');
    }
}
