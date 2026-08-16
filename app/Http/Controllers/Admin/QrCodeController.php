<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class QrCodeController extends Controller
{
    /**
     * Display the QR code generation page.
     */
    public function index()
    {
        $menuUrl = url('/');
        return view('admin.qr.index', compact('menuUrl'));
    }
}
