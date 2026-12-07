<?php

namespace App\Http\Controllers\FacilitaVida;

use App\Http\Controllers\Controller;

class FacilitaVidaController extends Controller
{
    public function index()
    {
        return view('facilita-vida.index');
    }

    public function hospitalDashboard()
    {
        return view('facilita-vida.dashboard');
    }
}
