<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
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
        
        

        $user = User::create($fields);

        $token = $user->createToken($request->name);
        
        return response()->json(
          [
             'user' =>  ['name' => $user->name , 'phone' => $user->phone , 'is_admin' => $user->is_admin ],
             'token' => $token->plainTextToken
          ] , 200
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
                return ['message' => "The provided credentials is incorrect"];
            }

        $token = $user->createToken($user->phone);

        return response()->json(
          [
             'user' =>  ['name' => $user->name , 'phone' => $user->phone , 'is_admin' => $user->is_admin],
             'token' => $token->plainTextToken
          ]
        );
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'logged out successfully'
        ] , 200);
    }
}
