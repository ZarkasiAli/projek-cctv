<?php

namespace App\Http\Controllers;

use App\Models\MasterVerifikasi;

class MasterVerifikasiController extends Controller
{
    public function index()
    {
        $masterVerifikasiList = MasterVerifikasi::orderBy('id')->get();

        return view('master_verifikasi.index', compact('masterVerifikasiList'));
    }
}
