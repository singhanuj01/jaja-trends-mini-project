<?php

namespace App\Http\Controllers\Frontend;


use App\Enums\Status;
use App\Models\Analytic;
use App\Models\ThemeSetting;

use App\Http\Controllers\Controller;
use Sabberworm\CSS\Settings;

class RootController extends Controller
{
    public function index(): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Contracts\Foundation\Application
    {
        $analytics    = Analytic::with('analyticSections')->get();
        $themeFavicon = ThemeSetting::where(['key' => 'theme_favicon_logo'])->first();
        $favIcon      = $themeFavicon ? $themeFavicon->faviconLogo : '';
        // dump($analytics);
        // dd($favIcon);

        return view('master', ['analytics' => $analytics, 'favicon' => $favIcon]);
    }

    public function android()
    {
        return response()->json([
            [
                "relation" => ["delegate_permission/common.handle_all_urls"],
                "target" => [
                    "namespace" => "android_app",
                    "package_name" => "com.jajatrends.app",
                    "sha256_cert_fingerprints" => [
                        "B7:1C:9B:3F:8E:5A:2B:6D:4B:9C:1A:2D:3E:4F:5A:6B:7C:8D:9E:0F:A1:B2:C3:D4:E5:F6:G7:H8:I9:J0"
                    ]
                ]
            ]
        ]);
    }

   
}
