<?php

namespace App\Http\Controllers\Auth;


use Exception;
use App\Http\Controllers\Controller;
use App\Http\Requests\TokenStoreRequest;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;


class RefreshTokenController extends Controller
{
    public function refreshToken(TokenStoreRequest $request)
    {
        try {
            $sanctumToken = $request->token;
            $token = PersonalAccessToken::findToken($sanctumToken);
            $user = $token->tokenable;

            $token = $user->createToken('auth_token')->plainTextToken;

            return new JsonResponse([
                'token'      => $token,
            ], 201);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => trans('all.message.token_is_invalid')], 422);
        }
    }

    public function checkVersion(Request $request)
    {
        return response()->json([
            'status' => true,
            "latest_version" => "2.0.0",
            "minimum_supported_version" => "1.8.0",
            "force_update" => true,
            "show_popup" => true,
            "android_store_url" => "https://play.google.com/store/apps/details?id=com.jajatrends.app",
            "ios_store_url" => "https://apps.apple.com/app/idXXXXXXXXX",

        ]);
    }
}
