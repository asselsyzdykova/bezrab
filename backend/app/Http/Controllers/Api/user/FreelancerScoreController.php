<?php

namespace App\Http\Controllers\Api\user;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\FreelancerScoreService;

class FreelancerScoreController extends Controller
{
    public function show(Request $request)
    {
        $scores = FreelancerScoreService::calculate($request->user());
        return response()->json($scores);
    }
}
