<?php

namespace App\Http\Controllers\Api\public;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;

class PublicClientController extends Controller
{
    public function show($id)
    {
        $user = User::with(['clientProfile', 'internships'])->findOrFail($id);

        return response()->json([
            'client' => $user->clientProfile,
            'user_created_at' => $user->created_at,
            'internships' => $user->internships ?? [],
            'stats' => [
                'posted' => Project::where('client_id', $id)->count(),
                'active' => Project::where('client_id', $id)->whereIn('status', ['active', 'in_progress'])->count(),
                'completed' => Project::where('client_id', $id)->where('status', 'completed')->count(),
            ],
        ]);
    }

    public function projects(Request $request, $id)
    {
        $projects = Project::where('client_id', $id)
            ->where('status', 'active')
            ->latest()
            ->paginate(5);

        $stats = [
            'posted' => Project::where('client_id', $id)->count(),
            'active' => Project::where('client_id', $id)->whereIn('status', ['active', 'in_progress'])->count(),
            'completed' => Project::where('client_id', $id)->where('status', 'completed')->count(),
        ];

        return response()->json([
            'data' => $projects->items(),
            'meta' => [
                'current_page' => $projects->currentPage(),
                'last_page' => $projects->lastPage(),
                'stats' => $stats,
            ],
        ]);
    }
}
