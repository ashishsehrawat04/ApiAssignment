<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\User;


class AuthController extends Controller
{
    public function loginUser(Request $request){

       $validator  = Validator::make($request->all(),[
        'email' =>'required|exists:users',
        'password'=>'required'


       ]);

       if($validator->fails()){

           return response()->json([
             'status'=>false,
             'error' => $validator->errors()->first()
           ]);
       }

       $credentials  = $request->only('email','password');

        if (!Auth::attempt($credentials)){

          return response()->json([
             'status'=>false,
             'error' => "invalid credentials"
           ]);
        }

             $user =  Auth::user();

           return response()->json([
             'status'=>true,
             'message' => "user login successfully ",
             'token' => $user->createToken('api-token')->plainTextToken,
             'data' => $user,
           ]);



    }

    public function registeruser(Request $request){


        $validator  = Validator::make($request->all(),[
            'name' =>'required',
            'email' =>'required|email|unique:users',
            'password'=>'required'
        ]);

       if($validator->fails()){

           return response()->json([
             'status'=>false,
             'error' => $validator->errors()->first()
           ]);
       }

       $user = User::create([
        'name'=>$request->name,
        'email'=>$request->email,
        'password'=>$request->password,
       ]);

       return response()->json([
             'status'=>true,
             'message' => "user created successfully",
             'token' => $user->createToken('api-token')->plainTextToken,
             'data' => $user,
           ]);




    }
}
