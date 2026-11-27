<?php

namespace App\Http\Controllers;

use App\Service;

class ServicesController extends Controller
{
    public function index()
    {
        return view('services.index');
    }

    public function serviceDetails($id)
    {
        $service = Service::findOrFail($id);

        return view('services.service-details', compact('service'));
    }
}
