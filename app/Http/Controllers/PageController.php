<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('pages.home', [
            'events' => array_slice(config('school.events'), 0, 3),
            'facilities' => array_slice(config('school.facilities'), 0, 4),
            'achievements' => array_slice(config('school.achievements'), 0, 4),
        ]);
    }

    public function about(): View
    {
        return view('pages.about');
    }

    public function leadership(): View
    {
        return view('pages.leadership');
    }

    public function admission(): View
    {
        return view('pages.admission');
    }

    public function facilities(): View
    {
        return view('pages.facilities');
    }

    public function achievements(): View
    {
        return view('pages.achievements');
    }

    public function events(): View
    {
        return view('pages.events');
    }
}
