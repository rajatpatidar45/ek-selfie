<?php

namespace App\Http\Controllers\Api;
use Illuminate\Support\Facades\Validator;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Str;

class UserController extends Controller
{
    public function register(Request $request){

        $validator = Validator::make(request()->all(), [
            'email' => 'required|email|max:255',
        ]); 

        $email = $request->input(Constants::USER_EMAIL);
        $name = $request->input(Constants::USER_NAME);
        $opt_in = $request->input(Constants::USER_OPT_IN);
        $first_name = $request->input(Constants::USER_FIRST_NAME);

        if ($validator->fails()) {
            $errors = $validator->errors();
            return response()->json([
                'error' => $errors
            ], 422);
        } 
        
        $email_matched_user = User::where('email',$email)->first(); 

        /** user match */
        if($email_matched_user){
            if(Auth::loginUsingId($email_matched_user->id)){
                $success['access_token'] =  $email_matched_user->createToken('MyAuthApp')->plainTextToken; 
                $success['message'] =  "Sign in successfully"; 
                $success['user_id'] =    $email_matched_user->id;
                $success['token_type'] ='Bearer';
                return 
                response()->json([
                    $success
                ]);
             }
        }
        else
        {   
            $opt_in_Value = isset($opt_in) && $opt_in === "on" ? 1 : 0;

            if($first_name){
              $name = $first_name . " " . $name;
            }

            $user = User::create([
                'name' => isset($name) ? $name : "User",
                'email' => $email,
                'opt_in' => $opt_in_Value,
                'password' =>Str::random(11)
            ]); 
           
            if($user){
                $token = $user->createToken('auth_token')->plainTextToken;
                return response()->json([
                    'access_token' => $token,
                    'token_type' => 'Bearer',
                    'user_id'=>$user->id,
                    'message'=>"registered successfully"
                ]);
            }else
            {
                return response()->json([
                    'message'=>'registration failed'
                ]);
            }
        } 
    
    } 

    public function token(Request $request)
    {
        $apiKey = $request->header('X-API-KEY');
        $expectedKey = config('services.token_issue_api_key');

        if (!$expectedKey) {
            return response()->json([
                'message' => 'API key not configured',
            ], 500);
        }

        if (!$apiKey) {
            return response()->json([
                'message' => 'API key required',
            ], 401);
        }

        if (!is_string($apiKey) || !hash_equals($expectedKey, $apiKey)) {
            return response()->json([
                'message' => 'API key invalid',
            ], 403);
        }

        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'name' => 'nullable|string|max:255|in:token',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user) {
            $user = User::create([
                'name' => $validated['name'] ?? 'User',
                'email' => $validated['email'],
                'password' => Str::random(11),
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user_id' => $user->id,
            'message' => 'token issued',
        ]);
    }
}