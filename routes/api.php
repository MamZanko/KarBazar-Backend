<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\DiscountController;
use App\Http\Controllers\Api\V1\ExperienceController;
use App\Http\Controllers\Api\V1\GigController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\NewsController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\RoleRequestController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — /api/v1/
|--------------------------------------------------------------------------
|
| All routes here are prefixed with /api/v1/ via bootstrap/app.php
|
*/

// Health check
Route::get('/health', fn () => response()->json(['success' => true, 'message' => 'KarBazar API v1']));

// ── Authentication ─────────────────────────────────────────
Route::prefix('auth')->middleware('throttle:auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    Route::get('/check-username/{username}', [AuthController::class, 'checkUsername']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

// ── Public Routes (with cache headers) ─────────────────────
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1');

Route::middleware('cache.public:120')->group(function () {
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{username}', [UserController::class, 'show']);
    Route::get('/categories', [GigController::class, 'categories']);
    Route::get('/gigs', [GigController::class, 'index']);
    Route::get('/gigs/{id}', [GigController::class, 'show'])->whereNumber('id');
    Route::get('/gigs/{gigId}/reviews', [ReviewController::class, 'index']);
    Route::get('/news', [NewsController::class, 'index']);
    Route::get('/news/{slug}', [NewsController::class, 'show']);
});

// ── Authenticated Routes ───────────────────────────────────
Route::middleware(['auth:sanctum', 'check.banned'])->group(function () {

    // Profile management
    Route::prefix('profile')->group(function () {
        Route::put('/', [ProfileController::class, 'update']);
        Route::put('/username', [ProfileController::class, 'updateUsername']);
        Route::post('/avatar', [ProfileController::class, 'updateAvatar']);
        Route::post('/cover', [ProfileController::class, 'updateCover']);
        Route::put('/skills', [ProfileController::class, 'updateSkills']);
        Route::put('/languages', [ProfileController::class, 'updateLanguages']);
        Route::put('/password', [ProfileController::class, 'updatePassword']);
    });

    // Saved businesses
    Route::get('/users/me/saved', [UserController::class, 'savedBusinesses']);
    Route::post('/users/{userId}/save', [UserController::class, 'toggleSave']);

    // Gigs (business CRUD)
    Route::get('/gigs/my', [GigController::class, 'myGigs']);
    Route::post('/gigs', [GigController::class, 'store']);
    Route::put('/gigs/{id}', [GigController::class, 'update']);
    Route::delete('/gigs/{id}', [GigController::class, 'destroy']);

    // Discounts
    Route::get('/gigs/{gigId}/discounts', [DiscountController::class, 'index']);
    Route::post('/packages/{packageId}/discounts', [DiscountController::class, 'store']);
    Route::put('/discounts/{id}', [DiscountController::class, 'update']);
    Route::delete('/discounts/{id}', [DiscountController::class, 'destroy']);

    // Reviews
    Route::post('/gigs/{gigId}/reviews', [ReviewController::class, 'store']);
    Route::put('/reviews/{id}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);
    Route::post('/reviews/{id}/report', [ReviewController::class, 'report']);

    // Experience (business)
    Route::apiResource('experience', ExperienceController::class)->except(['show']);

    // Projects (business)
    Route::apiResource('projects', ProjectController::class)->except(['show']);
    Route::post('/projects/{id}/media', [ProjectController::class, 'addMedia']);
    Route::delete('/projects/{id}/media/{mediaId}', [ProjectController::class, 'removeMedia']);

    // Orders
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/stats', [OrderController::class, 'stats']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::put('/orders/{id}/status', [OrderController::class, 'updateStatus']);
    Route::post('/orders/{id}/deliver', [OrderController::class, 'deliver']);

    // Messaging
    Route::get('/conversations', [MessageController::class, 'conversations']);
    Route::get('/conversations/unread-count', [MessageController::class, 'unreadCount']);
    Route::post('/conversations', [MessageController::class, 'startConversation']);
    Route::get('/conversations/{id}/messages', [MessageController::class, 'messages']);
    Route::post('/conversations/{id}/messages', [MessageController::class, 'sendMessage']);
    Route::put('/messages/{id}/read', [MessageController::class, 'markRead']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);

    // Role requests (any authenticated user)
    Route::post('/role-requests', [RoleRequestController::class, 'store']);
    Route::get('/role-requests/mine', [RoleRequestController::class, 'mine']);
});

// ── Admin Routes ───────────────────────────────────────────
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    // Dashboard
    Route::get('/dashboard', [AdminController::class, 'dashboard']);

    // User management
    Route::get('/users', [AdminController::class, 'users']);
    Route::put('/users/{id}/ban', [AdminController::class, 'banUser']);
    Route::put('/users/{id}/unban', [AdminController::class, 'unbanUser']);
    Route::put('/users/{id}/top-rated', [AdminController::class, 'toggleTopRated']);
    Route::put('/users/{id}/role', [AdminController::class, 'changeRole']);

    // Role requests
    Route::get('/role-requests', [AdminController::class, 'roleRequests']);
    Route::put('/role-requests/{id}/approve', [AdminController::class, 'approveRoleRequest']);
    Route::put('/role-requests/{id}/reject', [AdminController::class, 'rejectRoleRequest']);

    // Gig management
    Route::get('/gigs', [AdminController::class, 'gigs']);
    Route::put('/gigs/{id}/status', [AdminController::class, 'updateGigStatus']);

    // Sponsorships
    Route::get('/sponsorships', [AdminController::class, 'sponsorships']);
    Route::post('/sponsorships', [AdminController::class, 'createSponsorship']);
    Route::delete('/sponsorships/{id}', [AdminController::class, 'deleteSponsorship']);

    // Reviews
    Route::get('/reviews/reported', [AdminController::class, 'reportedReviews']);
    Route::delete('/reviews/{id}', [AdminController::class, 'deleteReview']);
    Route::put('/reviews/{id}/dismiss', [AdminController::class, 'dismissReport']);

    // Categories
    Route::post('/categories', [AdminController::class, 'createCategory']);
    Route::put('/categories/{id}', [AdminController::class, 'updateCategory']);
    Route::delete('/categories/{id}', [AdminController::class, 'deleteCategory']);

    // Platform settings
    Route::get('/settings', [AdminController::class, 'settings']);
    Route::put('/settings', [AdminController::class, 'updateSettings']);

    // News
    Route::get('/news', [AdminController::class, 'news']);
    Route::post('/news', [AdminController::class, 'createNews']);
    Route::put('/news/{id}', [AdminController::class, 'updateNews']);
    Route::delete('/news/{id}', [AdminController::class, 'deleteNews']);

    // Orders
    Route::get('/orders', [AdminController::class, 'orders']);
});
