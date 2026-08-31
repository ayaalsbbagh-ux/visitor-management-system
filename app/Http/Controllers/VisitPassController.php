<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use Illuminate\Http\Request;

class VisitPassController extends Controller
{
    public function print(Visit $visit)
    {
        // يمكنك إرجاع عرض Blade مباشر للطباعة من المتصفح
        return view('visit-pass', compact('visit'));
    }
}