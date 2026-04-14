<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Province;
use App\Models\Regency;
use App\Models\District;
use App\Models\Village;
use Illuminate\Http\Request;

class WilayahController extends Controller
{
    public function provinces()
    {
        return response()->json([
            'data' => Province::select('id', 'name')->orderBy('name')->get()
        ]);
    }

    public function regencies(Request $request)
    {
        $request->validate([
            'province_id' => 'required|exists:provinces,id'
        ]);

        return response()->json([
            'data' => Regency::where('province_id', $request->province_id)
                ->select('id', 'name')
                ->orderBy('name')
                ->get()
        ]);
    }

    public function districts(Request $request)
    {
        $request->validate([
            'regency_id' => 'required|exists:regencies,id'
        ]);

        return response()->json([
            'data' => District::where('regency_id', $request->regency_id)
                ->select('id', 'name')
                ->orderBy('name')
                ->get()
        ]);
    }

    public function villages(Request $request)
    {
        $request->validate([
            'district_id' => 'required|exists:districts,id'
        ]);

        return response()->json([
            'data' => Village::where('district_id', $request->district_id)
                ->select('id', 'name')
                ->orderBy('name')
                ->get()
        ]);
    }
}