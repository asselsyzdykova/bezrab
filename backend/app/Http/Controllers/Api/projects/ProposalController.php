<?php

namespace App\Http\Controllers\Api\projects;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Notification;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ProposalController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService
    ) {}

    public function apply(Request $request, $projectId)
    {
        $project = Project::findOrFail($projectId);
        $user = $request->user();

        if (!$user || $user->role !== 'freelancer') {
            return response()->json(['message' => 'Only freelancers can apply'], 403);
        }

        $plan = $this->subscriptionService->getActivePlan($user->id);

        if ($plan === 'free') {
            $count = Proposal::where('freelancer_id', $user->id)
                ->where('created_at', '>=', Carbon::now()->startOfMonth())
                ->count();

            if ($count >= 3) {
                return response()->json([
                    'message' => 'Free plan allows only 3 proposals per month. Upgrade to Pro or Premium.',
                ], 403);
            }
        }

        $data = $request->validate([
            'message' => 'required|string',
            'budget'  => 'required|numeric',
        ]);

        $proposal = $project->proposals()->create([
            'freelancer_id' => Auth::id(),
            'message'       => $data['message'],
            'budget'        => $data['budget'],
            'status'        => 'Pending',
        ]);

        if ($profile = $user->freelancerProfile) {
            $profile->proposals = Proposal::where('freelancer_id', $user->id)->count();
            $profile->save();
        }

        Notification::create([
            'user_id'    => $project->client_id,
            'type'       => 'project_application',
            'title'      => 'New message',
            'body'       => 'A freelancer has applied to your project: ' . $project->title,
            'link'       => '/application-details/' . $proposal->id,
            'related_id' => $proposal->id,
        ]);

        return response()->json($proposal, 201);
    }

    public function show($id)
    {
        $proposal = Proposal::with(['freelancer', 'project'])->findOrFail($id);

        if (Auth::id() !== $proposal->project->client_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $projectId      = $proposal->project_id;
        $totalProposals = Proposal::where('project_id', $projectId)->count();

        $position = Proposal::where('project_id', $projectId)
            ->where(function ($query) use ($proposal) {
                $query->where('created_at', '>', $proposal->created_at)
                    ->orWhere(fn($q) => $q
                        ->where('created_at', $proposal->created_at)
                        ->where('id', '>', $proposal->id)
                    );
            })
            ->count() + 1;

        return response()->json([
            'id'         => $proposal->id,
            'freelancer' => [
                'id'         => $proposal->freelancer->id,
                'name'       => $proposal->freelancer->name,
                'avatar_url' => $proposal->freelancer->avatar_url ?? null,
            ],
            'project'                  => [
                'id'    => $proposal->project->id,
                'title' => $proposal->project->title,
            ],
            'proposal_text'            => $proposal->message,
            'budget'                   => $proposal->budget,
            'status'                   => $proposal->status ?? 'Pending',
            'created_at'               => $proposal->created_at,
            'project_proposals_total'  => $totalProposals,
            'project_proposal_position'=> $position,
        ]);
    }

    public function view($id)
    {
        $proposal = Proposal::with(['project', 'freelancer'])->findOrFail($id);

        if (Auth::id() !== $proposal->project->client_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($proposal->status === 'Pending') {
            $proposal->update(['status' => 'Viewed']);
            $this->notify($proposal->freelancer_id, 'application_status', 'Application viewed',
                'Your application for "' . $proposal->project->title . '" has been viewed by the client.',
                $proposal->id
            );
        }

        return response()->json(['message' => 'Application viewed']);
    }

    public function review($id)
    {
        $proposal = Proposal::with(['project', 'freelancer'])->findOrFail($id);

        if (Auth::id() !== $proposal->project->client_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $proposal->update(['status' => 'Under Review']);

        $this->notify($proposal->freelancer_id, 'application_status', 'Application under review',
            'Your application for "' . $proposal->project->title . '" is under review by the client.',
            $proposal->id
        );

        return response()->json(['message' => 'Marked under review']);
    }

    public function accept($id)
    {
        $proposal = Proposal::with(['project', 'freelancer'])->findOrFail($id);

        if (Auth::id() !== $proposal->project->client_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $proposal->update(['status' => 'Accepted']);
        $proposal->project->update(['status' => 'in_progress']);

        $this->notify($proposal->freelancer_id, 'application_status', 'Application accepted',
            'Congratulations! Your application for "' . $proposal->project->title . '" was accepted.',
            $proposal->id
        );

        return response()->json(['message' => 'Proposal accepted']);
    }

    public function reject($id)
    {
        $proposal = Proposal::with(['project', 'freelancer'])->findOrFail($id);

        if (Auth::id() !== $proposal->project->client_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $proposal->update(['status' => 'Rejected']);

        $this->notify($proposal->freelancer_id, 'application_status', 'Application rejected',
            'We are sorry. Your application for "' . $proposal->project->title . '" was not selected.',
            $proposal->id
        );

        return response()->json(['message' => 'Proposal rejected']);
    }

    public function freelancerProposals()
    {
        $perPage   = min(max((int) request()->input('per_page', 8), 1), 50);
        $paginated = Proposal::where('freelancer_id', Auth::id())
            ->with(['project', 'project.client'])
            ->latest()
            ->paginate($perPage);

        $proposals = collect($paginated->items())->map(fn($p) => [
            'id'         => $p->id,
            'project_id' => $p->project_id,
            'project_name'=> $p->project->title,
            'status'     => $p->status ?? 'Pending',
            'created_at' => $p->created_at,
        ]);

        return response()->json([
            'data' => $proposals,
            'meta' => $this->meta($paginated),
        ]);
    }

    public function projectProposals(Request $request, $projectId)
    {
        $project = Project::findOrFail($projectId);

        if (Auth::id() !== $project->client_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $perPage   = min(max((int) $request->input('per_page', 6), 1), 50);
        $paginated = Proposal::where('project_id', $projectId)
            ->with('freelancer')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        $proposals = collect($paginated->items())->map(fn($p) => [
            'id'         => $p->id,
            'freelancer' => [
                'id'         => $p->freelancer->id,
                'name'       => $p->freelancer->name,
                'avatar_url' => $p->freelancer->avatar_url ?? null,
            ],
            'message'    => $p->message,
            'budget'     => $p->budget,
            'status'     => $p->status ?? 'Pending',
            'created_at' => $p->created_at,
        ]);

        return response()->json([
            'data' => $proposals,
            'meta' => $this->meta($paginated),
        ]);
    }


    private function notify(int $userId, string $type, string $title, string $body, int $relatedId): void
    {
        try {
            Notification::create([
                'user_id'    => $userId,
                'type'       => $type,
                'title'      => $title,
                'body'       => $body,
                'link'       => '/freelancer/inbox',
                'related_id' => $relatedId,
            ]);
        } catch (\Exception $e) {
            logger()->error('Failed to create notification: ' . $e->getMessage());
        }
    }

    private function meta($paginated): array
    {
        return [
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'per_page'     => $paginated->perPage(),
            'total'        => $paginated->total(),
        ];
    }
}
