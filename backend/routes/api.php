<?php


use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\user\UserController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\user\FreelancerProfileController;
use App\Http\Controllers\Api\public\FreelancerListController;
use App\Http\Controllers\Api\user\ClientProfileController;
use App\Http\Controllers\Api\projects\ClientProjectController;
use App\Http\Controllers\Api\projects\ProjectController;
use App\Http\Controllers\Api\communication\NotificationController;
use App\Http\Controllers\Api\projects\ProposalController;
use App\Http\Controllers\Api\communication\ChatController;
use App\Http\Controllers\Api\payments\SubscriptionController;
use App\Http\Controllers\Api\user\CityController;
use App\Http\Controllers\Api\admin\ManagerController;
use App\Http\Controllers\Api\admin\AdminController;
use App\Http\Controllers\Api\projects\ClientMilestonesProjectController;
use App\Http\Controllers\Api\admin\TaskController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\projects\FreelancerProjectController;
use App\Http\Controllers\Api\public\InternshipController;
use App\Http\Controllers\Api\public\NewsController;
use App\Http\Controllers\Api\admin\SupportController;
use App\Http\Controllers\Api\admin\ReportController;
use App\Http\Controllers\Api\payments\MilestonePaymentController;
use App\Http\Controllers\Api\payments\StripeWebhookController;
use App\Http\Controllers\Api\admin\ManagerVerificationController;
use App\Http\Controllers\Api\public\PublicClientController;
use App\Http\Controllers\Api\communication\ReviewController;
use App\Http\Controllers\Api\public\CampusHubController;
use App\Http\Controllers\Api\user\FreelancerScoreController;

//base, without auth

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/freelancers', [FreelancerListController::class, 'index']);
Route::get('/freelancers/skills', [FreelancerListController::class, 'skills']);

Route::get('/internships', [InternshipController::class, 'index']);

Route::get('/campus-hubs', [CampusHubController::class, 'index']);

Route::get('/cities', [CityController::class, 'index']);

Route::get('/public/clients/{id}', [PublicClientController::class, 'show']);
Route::get('/public/clients/{id}/projects', [PublicClientController::class, 'projects']);

Route::get('/news', [NewsController::class, 'index']);


// Stripe webhook
Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handle']);

// email verif
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, '__invoke'])
    ->middleware(['signed'])
    ->name('verification.verify');

Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
    ->middleware(['throttle:6,1'])
    ->name('verification.send');

//auth

Route::middleware(['auth:sanctum', 'blocked'])->group(function () {

//base

    Route::get('/me', [UserController::class, 'me']);
    Route::get('/users/{id}', [UserController::class, 'show']);
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // notif
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // chat
    Route::get('/conversations', [ChatController::class, 'conversations']);
    Route::get('/messages/{userId}', [ChatController::class, 'index']);
    Route::post('/messages', [ChatController::class, 'store']);
    Route::post('/messages/{userId}/read', [ChatController::class, 'markAsRead']);

    // reviews
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::get('/reviews/{userId}', [ReviewController::class, 'index']);

    // subs
    Route::post('/subscriptions/create-checkout', [SubscriptionController::class, 'createCheckoutSession']);
    Route::post('/subscriptions/confirm', [SubscriptionController::class, 'confirmCheckout']);
    Route::post('/subscriptions/cancel', [SubscriptionController::class, 'cancel']);
    Route::get('/billing/transactions', [SubscriptionController::class, 'transactions']);

    // suuport users
    Route::post('/tickets', [SupportController::class, 'store']);
    Route::get('/my-tickets', [SupportController::class, 'myTickets']);
    Route::get('/tickets/{id}', [SupportController::class, 'show']);

    // reports users
    Route::post('/reports', [ReportController::class, 'store']);

//freelancer

    Route::prefix('freelancer')->middleware('role:freelancer')->group(function () {
        Route::get('/profile', [FreelancerProfileController::class, 'show']);
        Route::post('/profile', [FreelancerProfileController::class, 'update']);
        Route::put('/account', [FreelancerProfileController::class, 'update']);
        Route::put('/settings', [FreelancerProfileController::class, 'updateAccount']);
        Route::delete('/profile', [FreelancerProfileController::class, 'destroy']);

        Route::get('/proposals', [ProposalController::class, 'freelancerProposals']);
        Route::get('/projects', [FreelancerProjectController::class, 'freelancerProjects']);
        Route::get('/score', [FreelancerScoreController::class, 'show']);
    });

    Route::get('/skills', [FreelancerProfileController::class, 'allSkills']);
    Route::get('/freelancers/{id}', [FreelancerListController::class, 'show']);

    Route::post('/freelancer-projects', [FreelancerProjectController::class, 'store'])->middleware('role:freelancer');

    Route::post('/projects/{id}/apply', [ProposalController::class, 'apply'])->middleware('role:freelancer');

//klient

    Route::prefix('client')->middleware('role:user')->group(function () {
        Route::get('/profile', [ClientProfileController::class, 'show']);
        Route::post('/profile', [ClientProfileController::class, 'update']);

        // projects
        Route::post('/projects', [ClientProjectController::class, 'store']);
        Route::get('/projects', [ClientProjectController::class, 'index']);
        Route::get('/projects/milestone', [ClientMilestonesProjectController::class, 'index']);
        Route::get('/projects/{project}', [ClientProjectController::class, 'show']);
        Route::patch('/projects/{id}', [ClientProjectController::class, 'update']);
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);

        // proposals
        Route::get('/projects/{id}/proposals', [ProposalController::class, 'projectProposals']);
        Route::get('/applications/{id}', [ProposalController::class, 'show']);
        Route::post('/applications/{id}/view', [ProposalController::class, 'view']);
        Route::post('/applications/{id}/review', [ProposalController::class, 'review']);
        Route::post('/applications/{id}/accept', [ProposalController::class, 'accept']);
        Route::post('/applications/{id}/reject', [ProposalController::class, 'reject']);
    });

    // milestones
    Route::post('/milestones/{milestone}/confirm', [ClientMilestonesProjectController::class, 'confirmMilestone'])->middleware('role:user');
    Route::post('/freelancer-projects/{project}/reject', [ClientMilestonesProjectController::class, 'rejectProject'])->middleware('role:user');
    Route::post('/milestones/{id}/pay', [MilestonePaymentController::class, 'pay'])->middleware('role:user');

//managers

    Route::prefix('manager')->middleware('role:manager')->group(function () {
        Route::get('/dashboard', [ManagerController::class, 'dashboard']);

        // tasks
        Route::get('/tasks', [TaskController::class, 'getManagerTasks']);
        Route::post('/tasks', [TaskController::class, 'store']);
        Route::patch('/tasks/{task}', [TaskController::class, 'update']);

        // user verify
        Route::get('/verifications', [ManagerVerificationController::class, 'index']);
        Route::post('/verifications/{user}/approve', [ManagerVerificationController::class, 'approve']);
        Route::post('/verifications/{user}/reject', [ManagerVerificationController::class, 'reject']);

        // manager support
        Route::get('/tickets', [SupportController::class, 'allTickets']);
        Route::get('/tickets/latest', [SupportController::class, 'latest']);

        // Campus Hub
        Route::post('/campus-hubs', [CampusHubController::class, 'store']);
        Route::post('/campus-hubs/{campusHub}', [CampusHubController::class, 'update']);
        Route::delete('/campus-hubs/{campusHub}', [CampusHubController::class, 'destroy']);
    });

    // tickets
    Route::get('/tickets', [SupportController::class, 'index'])->middleware('role:manager');
    Route::put('/tickets/{id}', [SupportController::class, 'update'])->middleware('role:manager');

//admin routes

    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('/stats', [AdminController::class, 'adminStats']);
        Route::get('/export-report', [AdminController::class, 'exportReport']);
        Route::post('/block-user/{id}', [AdminController::class, 'blockUser']);
        Route::post('/warn-user', [AdminController::class, 'warnUser']);

        // managers
        Route::get('/managers', [ManagerController::class, 'index']);
        Route::post('/managers', [ManagerController::class, 'store']);
        Route::delete('/managers/{id}', [ManagerController::class, 'destroy']);

        // tasks
        Route::post('/tasks', [TaskController::class, 'store']);

        // news
        Route::post('/news', [NewsController::class, 'store']);

        // reports
        Route::get('/reports', [ReportController::class, 'index']);
        Route::patch('/reports/{id}', [ReportController::class, 'update']);
    });

    Route::get('/reports/{id}', [AdminController::class, 'getReport'])->middleware('role:admin');
    Route::delete('/news/{id}', [NewsController::class, 'destroy'])->middleware('role:admin');

//intern

    Route::post('/internships', [InternshipController::class, 'store'])->middleware('role:user');
    Route::get('/internships/my', [InternshipController::class, 'my'])->middleware('role:user');
    Route::get('/internships/{internship}/applications', [InternshipController::class, 'applications'])->middleware('role:user');
    Route::delete('/internships/{internship}', [InternshipController::class, 'destroy'])->middleware('role:user');
    Route::post('/internships/{internship}/apply', [InternshipController::class, 'apply'])->middleware('role:freelancer');
});
