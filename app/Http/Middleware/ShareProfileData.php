<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Profile;
use Illuminate\Support\Facades\View;

class ShareProfileData
{
    public function handle($request, Closure $next)
    {
        $profile = Profile::latest()->first();
        View::share('profile', $profile);
        
        return $next($request);
    }
}