<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    // ✅ LIST
    public function index()
    {
        $addresses = auth_user()
            ->addresses()
            ->with(['province', 'regency', 'district', 'village'])
            ->get();

        return response()->json([
            'data' => $addresses
        ]);
    }

    // ✅ DETAIL
    public function show($id)
    {
        $address = Address::where('user_id', auth_user()->id())
            ->findOrFail($id);

        return response()->json([
            'data' => $address
        ]);
    }

    // ✅ CREATE
    public function store(Request $request)
    {
        $request->validate([
            'province_id' => 'required|exists:provinces,id',
            'regency_id' => 'required|exists:regencies,id',
            'district_id' => 'required|exists:districts,id',
            'village_id' => 'required|exists:villages,id',
            'full_address' => 'required|string',
            'receiver_name' => 'required|string',
            'phone' => 'required|string',
        ]);

        return DB::transaction(function () use ($request) {

            $user = auth_user();

            // kalau belum ada default → set jadi default
            $isDefault = !$user->addresses()->exists();

            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $address = Address::create([
                'user_id' => $user->id,
                'province_id' => $request->province_id,
                'regency_id' => $request->regency_id,
                'district_id' => $request->district_id,
                'village_id' => $request->village_id,
                'full_address' => $request->full_address,
                'postal_code' => $request->postal_code,
                'receiver_name' => $request->receiver_name,
                'phone' => $request->phone,
                'is_default' => $isDefault,
            ]);

            return response()->json([
                'message' => 'Alamat berhasil ditambahkan',
                'data' => $address
            ]);
        });
    }

    // ✅ UPDATE
    public function update(Request $request, $id)
    {
        $request->validate([
            'province_id' => 'required|exists:provinces,id',
            'regency_id' => 'required|exists:regencies,id',
            'district_id' => 'required|exists:districts,id',
            'village_id' => 'required|exists:villages,id',
            'full_address' => 'required|string',
            'receiver_name' => 'required|string',
            'phone' => 'required|string',
        ]);

        return DB::transaction(function () use ($request, $id) {

            $user = auth_user();

            $address = Address::where('user_id', $user->id)
                ->findOrFail($id);

            $address->update($request->all());

            return response()->json([
                'message' => 'Alamat berhasil diupdate',
                'data' => $address
            ]);
        });
    }

    // ✅ DELETE
    public function destroy($id)
    {
        return DB::transaction(function () use ($id) {

            $user = auth_user();

            $address = Address::where('user_id', $user->id)
                ->findOrFail($id);

            $wasDefault = $address->is_default;

            $address->delete();

            // kalau yang dihapus default → set default baru
            if ($wasDefault) {
                $newDefault = $user->addresses()->first();

                if ($newDefault) {
                    $newDefault->update(['is_default' => true]);
                }
            }

            return response()->json([
                'message' => 'Alamat berhasil dihapus'
            ]);
        });
    }

    // ✅ SET DEFAULT
    public function setDefault($id)
    {
        return DB::transaction(function () use ($id) {

            $user = auth_user();

            $address = Address::where('user_id', $user->id)
                ->findOrFail($id);

            // reset semua
            $user->addresses()->update(['is_default' => false]);

            // set baru
            $address->update(['is_default' => true]);

            // 🔥 update ke buyer / seller profile
            if ($user->hasRole('buyer') && $user->buyerProfile) {
                $user->buyerProfile->update([
                    'province_id' => $address->province_id,
                    'regency_id' => $address->regency_id,
                ]);
            }

            if ($user->hasRole('seller') && $user->sellerProfile) {
                $user->sellerProfile->update([
                    'province_id' => $address->province_id,
                    'regency_id' => $address->regency_id,
                ]);
            }

            return response()->json([
                'message' => 'Default address berhasil diubah'
            ]);
        });
    }
}