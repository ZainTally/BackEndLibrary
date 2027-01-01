<?php 

namespace App\Actions;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class OTPManagement
{
    public static function sendOTPCode(string $phone)
    {
        // if the user requested too many codes in a short time it will be blocked till the period is passed
        if(RateLimiter::tooManyAttempts("min:$phone" , 1))
            {
                return response()->json([
                    'message' => 'you have sent too many attemps please try again later',
                ], 429);
            }
        RateLimiter::hit("min:$phone" , 10); // it can be 60 secounds later and we can add a day limit not just a minute limit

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
    }

    public static  function verifyOTPCode(string $phone , string $OTP) :bool
    {
         $hashedOTP = Cache::get("otp:$phone");
         if(!$hashedOTP || ! Hash::check($OTP, $hashedOTP))
            {
                return false;
            }

        Cache::forget("otp:$phone");
        return true;
    }
    
}
