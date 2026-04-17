<?php

namespace App\Http\Controllers\Api\public;

use App\Http\Controllers\Controller;
use App\Models\FreelancerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use App\Services\FreelancerScoreService;

class FreelancerListController extends Controller
{
    public function index()
    {
        $search = request()->string('search')->trim()->value();
        $category = request()->string('category')->trim()->value();
        $page = max((int) request()->input('page', 1), 1);
        $perPage = (int) request()->input('per_page', 8);
        $perPage = $perPage > 0 ? min($perPage, 50) : 8;

        $query = User::where('users.role', 'freelancer')
            ->leftJoin('subscriptions', 'users.id', '=', 'subscriptions.user_id')
            ->with(['freelancerProfile', 'subscription'])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->select('users.*')
            ->groupBy('users.id');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', '%' . $search . '%')
                    ->orWhereHas('freelancerProfile', function ($profileQuery) use ($search) {
                        $profileQuery->where('skills', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($category) {
            $query->whereHas('freelancerProfile', function ($profileQuery) use ($category) {
                $profileQuery->whereJsonContains('skills', $category);
            });
        }

        $query->orderByRaw("MIN(CASE
            WHEN subscriptions.plan = '" . config('services.stripe.price_premium') . "' THEN 1
            WHEN subscriptions.plan = '" . config('services.stripe.price_pro') . "' THEN 2
            ELSE 3
            END) ASC");

        $users = $query->get();

        $planTier = static function ($plan) {
            return in_array(strtolower((string) $plan), ['premium', 'pro'], true) ? 0 : 1;
        };

        $sortedFreelancers = $users->map(function ($user) {
            $profile = $user->freelancerProfile;
            $certificates = $user->freelancerProfile->certificates ?? [];
            if (!is_array($certificates)) {
                $certificates = [];
            }
            $reviewCount = $user->reviews_count ?? 0;
            $rating = round($user->reviews_avg_rating ?? 0, 1);

            $score = FreelancerScoreService::calculate($user)['total'];
            return [
                'id' => $user->id,
                'name' => $user->name,
                'role' => 'freelancer',
                'about' => $user->freelancerProfile->about ?? '',
                'is_pro' => $user->is_pro,
                'is_verified' => $user->is_verified,
                'plan' => $user->plan,
                'rating'  => $rating,
                'reviews' => $reviewCount,
                'location' => $user->freelancerProfile->location ?? '',
                'skills' => $user->freelancerProfile->skills ?? [],
                'score' => $score,
                'avatar_url' => ($profile && $profile->avatar) ? Storage::url($profile->avatar) : null,
                'certificate_urls' => array_values(array_map(function ($certificate) {
                    return Storage::url($certificate);
                }, $certificates)),
            ];
        })->sort(function ($a, $b) use ($planTier) {
            $tierCompare = $planTier($a['plan']) <=> $planTier($b['plan']);
            if ($tierCompare !== 0) {
                return $tierCompare;
            }

            return ($b['score'] ?? 0) <=> ($a['score'] ?? 0);
        })->values();

        $total = $sortedFreelancers->count();
        $lastPage = max((int) ceil($total / $perPage), 1);
        $currentPage = min($page, $lastPage);
        $freelancers = $sortedFreelancers->forPage($currentPage, $perPage)->values();

        return response()->json([
            'data' => $freelancers,
            'meta' => [
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
            ],
        ]);
    }

    public function show($id)
    {
        $user = User::where('role', 'freelancer')
            ->with('freelancerProfile')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->find($id);


        if (!$user) {
            return response()->json(['message' => 'Freelancer not found'], 404);
        }

        $profile = $user->freelancerProfile;
        $certificates = $profile->certificates ?? [];
        if (!is_array($certificates)) $certificates = [];

        $reviewCount = $user->reviews_count ?? 0;
        $rating = round($user->reviews_avg_rating ?? 0, 1);

        return response()->json([
            'id'               => $user->id,
            'name'             => $user->name,
            'role'             => $user->role,
            'about'            => $profile->about ?? '',
            'rating'          => $rating,
            'reviews'         => $reviewCount,
            'location'         => $profile->location ?? '',
            'skills'           => $profile->skills ?? [],
            'portfolio_links'  => $profile->portfolio_links ?? [],
            'avatar_url' => ($profile && $profile->avatar) ? Storage::url($profile->avatar) : null,
            'certificate_urls' => array_map(fn($c) => Storage::url($c), $certificates),
            'university'       => $user->university,
            'study_year'       => $user->study_year,
        ]);
    }

    public function skills()
    {
        $skills = FreelancerProfile::pluck('skills')
            ->flatten()
            ->unique()
            ->filter()
            ->values();
        return response()->json($skills);
    }
}
