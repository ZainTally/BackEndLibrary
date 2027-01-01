<?php

namespace App\Http\Controllers;

use App\Actions\OTPManagement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $fields = $request->validate([
            'name' => ['required'  , 'max:20'],
            'phone' => ['required' , Rule::unique('users' , 'phone') , 'regex:/^09\d{8}\z/'], // starts with 09 and 10 numbers no more
            'password' => ['required' , 'min:4'],
            ]
        );
        
        //we should store the data temporarly to create the user after verifying his phone number
        $phone = $fields['phone'];
        Cache::put("register:$phone" , ['name' => $fields['name'] , 'phone' => $phone , 'password' => Hash::make($fields['password']) ]
        , now()->addMinutes(10));

        OTPManagement::sendOTPCode($phone);
        
        return response()->json([
            'message' => 'the code will be sent to the provied phone number'
        ]);
    }

    public function verfiyRegisteration(Request $request)
    {
        $fields = $request->validate([
            'phone' => ['required' , Rule::unique('users' , 'phone') , 'regex:/^09\d{8}\z/'],
            'otp' => ['required' , 'digits:6'],
        ]);

        $phone = $fields['phone'];
        
        
        if(OTPManagement::verifyOTPCode($phone , $fields['otp']))
            {
                $userData = Cache::get("register:$phone"); // getting the data from the cache
                $user = User::create($userData);

                $token = $user->createToken($user->name);

                Cache::forget("register:$phone");

                return response()->json(
                [
                    'user' =>  ['name' => $user->name , 'phone' => $user->phone , 'is_admin' => $user->is_admin ],
                    'token' => $token->plainTextToken
                ] , 200
                );
            }

        //if otp code is false or extracted:
        return response()->json([
                    'message' => 'the verification code is unvalid or extracted',
                    'success' => false
                ]
                );

    }

    public function login(Request $request)
    {
        $fields = $request->validate([
            'phone' => ['required' , Rule::exists('users' , 'phone') , 'regex:/^09\d{8}\z/'],
            'password' => ['required' , 'min:4'],
            ]
        );

        $user = User::where('phone' , $request->phone)->first();

        if(!$user || !Hash::check($request->password , $user->password))
            {
                return response()->json( ['message' => "The provided credentials is incorrect"] , 422);
            }

        $token = $user->createToken($user->phone);

        return response()->json(
          [
             'user' =>  ['name' => $user->name , 'phone' => $user->phone , 'is_admin' => $user->is_admin],
             'token' => $token->plainTextToken
          ]
         , 200);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'logged out successfully'
        ] , 200);
    }
}
