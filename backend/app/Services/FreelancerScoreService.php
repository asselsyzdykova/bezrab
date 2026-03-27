<?php

namespace App\Services;

use App\Models\User;
use App\Models\FreelancerProject;

class FreelancerScoreService
{
    public static function calculate(User $user): array
    {
        $profile = $user->freelancerProfile;
        $scores = [];

        $rating = $profile?->rating ?? 0;
        $reviewCount = $profile?->reviews ?? 0;

        $reviewWeight = min($reviewCount / 5, 1);
        $scores['rating'] = round($rating * 6 * $reviewWeight, 1);

        $completed = FreelancerProject::where('freelancer_id', $user->id)
            ->where('status', 'completed')->count();
        $scores['completed_projects'] = min($completed * 2, 20);

        $profileScore = 0;
        if ($profile?->avatar) $profileScore += 5;
        if ($profile?->about) $profileScore += 5;
        if (!empty($profile?->skills)) $profileScore += 5;
        if (!empty($profile?->portfolio_links)) $profileScore += 5;
        $scores['profile_completeness'] = $profileScore;

        $daysSinceLogin = $user->last_login_at
            ? now()->diffInDays($user->last_login_at)
            : 999;
        $scores['activity'] = $daysSinceLogin <= 7 ? 15
            : ($daysSinceLogin <= 30 ? 10
                : ($daysSinceLogin <= 90 ? 5 : 0));

        $scores['is_pro'] = $user->is_pro ? 15 : 0;

        $scores['total'] = array_sum($scores);

        return $scores;
    }
}
