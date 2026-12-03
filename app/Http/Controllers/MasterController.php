<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\MasterPageService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterController extends Controller
{
    public function index(Request $request, MasterPageService $page): View
    {
        return view('master', $page->forUser($request->user()));
    }
}
