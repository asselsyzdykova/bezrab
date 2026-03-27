<?php

namespace App\Http\Controllers\Api\communication;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\FreelancerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\ClientProfile;

class ReviewController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'reviewed_id' => 'required|exists:users,id',
            'freelancer_project_id' => 'required|exists:freelancer_projects,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $existing = Review::where('reviewer_id', Auth::id())
            ->where('freelancer_project_id', $data['freelancer_project_id'])
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Already reviewed'], 409);
        }

        $review = Review::create([
            'reviewer_id' => Auth::id(),
            'reviewed_id' => $data['reviewed_id'],
            'freelancer_project_id' => $data['freelancer_project_id'],
            'rating' => $data['rating'],
            'comment' => $data['comment'],
        ]);

        $this->updateRating($data['reviewed_id']);

        return response()->json($review, 201);
    }

    public function index(Request $request, $userId)
    {
        $perPage = (int) $request->input('per_page', 3);

        $paginated = Review::where('reviewed_id', $userId)
            ->with('reviewer')
            ->latest()
            ->paginate($perPage);

        $reviews = collect($paginated->items())
            ->map(function ($review) {
                return [
                    'id' => $review->id,
                    'name' => $review->reviewer->name,
                    'avatar' => $review->reviewer->avatar_url,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'created_at' => $review->created_at,
                ];
            });

        return response()->json([
            'data' => $reviews,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ]
        ]);
    }

    private function updateRating($userId)
    {
        $avg = Review::where('reviewed_id', $userId)->avg('rating');
        $count = Review::where('reviewed_id', $userId)->count();
        $freelancerProfile = FreelancerProfile::where('user_id', $userId)->first();
        if ($freelancerProfile) {
            $freelancerProfile->update([
                'rating' => round($avg, 1),
                'reviews' => $count,
            ]);
            return;
        }
        $clientProfile = ClientProfile::where('user_id', $userId)->first();
        if ($clientProfile) {
            $clientProfile->update([
                'rating' => round($avg, 1),
                'reviews' => $count,
            ]);
        }
    }
}
