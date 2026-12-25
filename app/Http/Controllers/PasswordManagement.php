<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\str;

class PasswordManagement extends Controller
{
    public function sendOTPCode(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required' , 'regex:/^09\d{8}\z/']
        ]);
        $phone = $data['phone'];

        // if the user requested too many codes in a short time it will be blocked till the period is passed
        if(RateLimiter::tooManyAttempts("min:$phone" , 1))
            {
                return response()->json([
                    'message' => 'you have sent too many attemps please try again later',
                ], 429);
            }
        RateLimiter::hit("min:$phone" , 10); // it can be 60 secounds later and we can add a day limit not just a minute limit

        $reply = response()->json([
            'message' => 'if your phone number is exists , the code will be sent'
        ]);

        if(!User::where('phone' , $phone)->exists())
            {
                return $reply;
            }

        

        $otp = (string) random_int(100000 , 999999);
        Cache::put("otp:$phone" , Hash::make($otp) , now()->addMinutes(10)); // store the otp code temporarly
        $phone = '+963' . substr($phone , 1);
        $response = Http::withHeaders(['x-api-key' => config('services.textbee.key')])
        ->post(config('services.textbee.url') . '/gateway/send-sms' , [
            'recipients' => [$phone],
            'message' => "Salam Library : {$otp} , DONT share it with any one."
        ]);

        if($response->failed())
            {
                Log::error('textbee failed' , ['status' => $response->status()]);
            }
        
        return $reply;
    }

    public function verifyOTPCode(Request $request)
    {
        $fields = $request->validate([
            'phone' => ['required' , 'regex:/^09\d{8}\z/'],
            'otp' => ['required' , 'digits:6'],
        ]);
        $phone = $fields['phone'];
        $hashedOTP = Cache::get("otp:$phone");

        if(!$hashedOTP || ! Hash::check($fields['otp'] , $hashedOTP))
            {
                return response()->json([
                    'message' => 'the verification code is unvalid or extracted',
                    'success' => false
                ]
                );
            }

        Cache::forget("otp:$phone");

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
