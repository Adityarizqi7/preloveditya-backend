<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\Address;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function updateProfile(UpdateProfileRequest $request)
    {
        return DB::transaction(function () use ($request) {

            $user = auth_user();

            $user->update([
                'name' => $request->name,
            ]);

            if ($request->address_id) {

                $address = Address::where('id', $request->address_id)
                    ->where('user_id', $user->id)
                    ->firstOrFail();

                $address->update([
                    'province' => $request->province_name,
                    'regency' => $request->regency_name,
                    'district' => $request->district_name,
                    'village' => $request->village_name,
                    'full_address' => $request->full_address,
                    'postal_code' => $request->postal_code,
                    'receiver_name' => $request->receiver_name,
                    'phone' => $request->phone,
                    'is_default' => $request->is_default,
                ]);

            } else {

                $address = Address::create([
                    'user_id' => $user->id,
                    'province' => $request->province_name,
                    'regency' => $request->regency_name,
                    'district' => $request->district_name,
                    'village' => $request->village_name,
                    'full_address' => $request->full_address,
                    'postal_code' => $request->postal_code,
                    'receiver_name' => $request->receiver_name,
                    'phone' => $request->phone,
                    'is_default' => $request->is_default,
                ]);
            }

            
            // 4. update buyer / seller profile (default address)
            if ($user->hasRole('buyer') && $user->buyerProfile) {
                if ($request->is_default != '') {
                    $user->buyerProfile->update([
                        'province' => $request->province_name,
                        'regency' => $request->regency_name,
                        'name' => $request->name,
                        'profiling_completed' => true,
                        'phone' => $request->phone,
                        'address' => $request->full_address
                    ]);
                }
                $user->buyerProfile->update([
                    'name' => $request->name,
                    'profiling_completed' => true,
                    'phone' => $request->phone,
                    'address' => $request->full_address
                ]);
            }

            if ($user->hasRole('seller') && $user->sellerProfile) {
                if ($request->is_default != '') {
                    $user->sellerProfile->update([
                        'province' => $request->province_name,
                        'regency' => $request->regency_name,
                        'name' => $request->name,
                        'profiling_completed' => true,
                        'phone' => $request->phone,
                        'address' => $request->full_address
                    ]);    
                }
                $user->sellerProfile->update([
                    'name' => $request->name,
                    'profiling_completed' => true,
                    'phone' => $request->phone,
                    'address' => $request->full_address
                ]);
            }

            return response()->json([
                'message' => 'Profile & alamat berhasil diupdate',
                'data' => $user->load('addresses')
            ]);
        });
    }
}
