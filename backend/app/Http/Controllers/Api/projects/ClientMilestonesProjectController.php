<?php

namespace App\Http\Controllers\Api\projects;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\FreelancerProject;
use App\Models\Milestone;

class ClientMilestonesProjectController extends Controller
{
    public function index(Request $request)
    {
        $perPage = (int) $request->input('per_page', 3);
        $perPage = $perPage > 0 ? min($perPage, 50) : 3;

        $query = FreelancerProject::where('client_id', Auth::id())
            ->with(['freelancer', 'milestones']);

        $paginated = $query->latest('created_at')->paginate($perPage);

        $totalCount = (int) FreelancerProject::where('client_id', Auth::id())->count();
        $activeCount = (int) FreelancerProject::where('client_id', Auth::id())
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();
        $completedCount = (int) FreelancerProject::where('client_id', Auth::id())
            ->where('status', 'completed')
            ->count();

        return response()->json([
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'stats' => [
                    'posted' => $totalCount,
                    'active' => $activeCount,
                    'completed' => $completedCount,
                ],
            ],
        ]);
    }

    public function confirmMilestone(Milestone $milestone)
    {
        if ($milestone->project->client_id !== Auth::id()) {
            return response()->json(['message' => 'unauthorized'], 403);
        }
        $milestone->update(['status' => 'completed']);
        $freelancerProject = $milestone->project;

        $hasUnfinished = $freelancerProject->milestones()
            ->where('status', '!=', 'completed')
            ->exists();
        $projectCompleted = false;
        if (!$hasUnfinished) {
            $freelancerProject->update(['status' => 'completed']);
            $projectCompleted = true;
        }

        return response()->json([
            'message' => 'milestone confirmed',
            'project_completed' => $projectCompleted,
            'freelancer_id' => $freelancerProject->freelancer_id,
            'freelancer_project_id' => $freelancerProject->id,
        ]);
    }

    public function rejectProject(FreelancerProject $project)
    {
        if ($project->client_id !== Auth::id()) {
            return response()->json(['message' => 'unauthorized'], 403);
        }
        $project->update(['status' => 'rejected']);
        return response()->json(['message' => 'project rejected', 'project' => $project]);
    }
}
