<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DisplaySetting;
use Illuminate\Contracts\View\View;

class PreviewController extends Controller
{
    public function index(): View
    {
        $settings = DisplaySetting::singleton();

        return view('display.preview', compact('settings'));
    }
}
