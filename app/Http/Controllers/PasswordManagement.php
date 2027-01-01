<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\str;
use App\Actions\OTPManagement;

class PasswordManagement extends Controller
{
    public function sendOTPCode(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required' , 'regex:/^09\d{8}\z/']
        ]);
        $phone = $data['phone'];


        $reply = response()->json([
            'message' => 'the code will be sent to the provied phone number'
        ]);

        if(!User::where('phone' , $phone)->exists())
            {
                return $reply;
            }

        return OTPManagement::sendOTPCode($phone);
    }

    public function verifyOTPCode(Request $request)
    {
        $fields = $request->validate([
            'phone' => ['required' , 'regex:/^09\d{8}\z/'],
            'otp' => ['required' , 'digits:6'],
        ]);
        $phone = $fields['phone'];
        
        if(!OTPManagement::verifyOTPCode($phone , $fields['otp']))
            {
                return response()->json([
                    'message' => 'the verification code is unvalid or extracted',
                    'success' => false
                ]
                );
            }

        $temporaryToken = str::random(64);
        Cache::put("reset:$phone" , Hash::make($temporaryToken) , now()->addMinutes(60));
        return response()->json(
            [
                "token" => $temporaryToken,
                "success" => true
            ]
         );

        
    }

    public function resetPassword(Request $request)
    {
        $fields = $request->validate([
            'phone' => ['required' , 'regex:/^09\d{8}\z/'],
            'token' => ['required'],
            'password' => ['required' , 'min:4'],
        ]);

        $phone = $fields['phone'];
        $hashedToken = Cache::get("reset:$phone");

        
        if(!$hashedToken || !Hash::check($fields['token'] , $hashedToken))
            {
                return response()->json([
                    'message' => 'the session is extracted please request another code',
                    'success' => false
                    
                ] , 422);
            }
        $user = User::where('phone' , $phone)->firstOrfail();
        $user->update(['password' => Hash::make($fields['password'])]);

        Cache::forget("reset:$phone");
        $user->tokens()->delete();

        return response()->json([
            'message' => 'password updated successfully',
            'success' => true
        ]);
    }
}
