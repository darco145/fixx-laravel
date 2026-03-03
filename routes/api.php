<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HandymenController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth.token')->group(function () {
    Route::post('/auth/set-location', [AuthController::class, 'setLocation']);
    Route::post('/auth/set-profession', [AuthController::class, 'setProfession']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::get('/auth/verify', [AuthController::class, 'verify']);
    Route::post('/user/show-informations', [AuthController::class, 'setShowInformations']);

    Route::post('/set-handyman-profile', [HandymenController::class, 'setProfile']);
    Route::get('/get-user-by-username', [HandymenController::class, 'getUserByUsername']);

    Route::post('/upload-avatar', [UploadController::class, 'uploadAvatar']);
    Route::post('/images/upload-album', [UploadController::class, 'uploadAlbum']);
    Route::get('/albums', [UploadController::class, 'albums']);
    Route::post('/images/upload-single-photo', [UploadController::class, 'uploadSinglePhoto']);
    Route::get('/single-photos', [UploadController::class, 'singlePhotos']);

    Route::prefix('/message')->group(function () {
        Route::post('/send-first-message', [MessageController::class, 'sendFirstMessage']);
        Route::get('/list-conversations', [MessageController::class, 'listConversations']);
        Route::post('/send', [MessageController::class, 'sendMessage']);
        Route::get('/messages', [MessageController::class, 'fetchMessages']);
    });

    Route::post('/review/add-new-comment', [ReviewController::class, 'addNewComment']);
    Route::post('/review/add-new-reply', [ReviewController::class, 'addNewReply']);
    Route::post('/review/vote-review', [ReviewController::class, 'voteReview']);
    Route::post('/review/add-new-rating', [ReviewController::class, 'addNewRating']);
    Route::get('/review/load-ratings', [ReviewController::class, 'loadRatings']);

    Route::post('/settings/edit-info', [SettingsController::class, 'editInfo']);
    Route::post('/settings/disable-info-show', [SettingsController::class, 'disableInfoShow']);

    Route::post('/payment/confirm-sponsorship', [PaymentController::class, 'confirmSponsorship']);
});

Route::middleware('auth.optional')->group(function () {
    Route::get('/list-handymen', [HandymenController::class, 'list']);
    Route::get('/detail-search-handymen', [HandymenController::class, 'detailSearch']);
    Route::get('/list-handymen-by-category', [HandymenController::class, 'listByCategory']);
});

Route::get('/review/load-comments', [ReviewController::class, 'loadComments']);
Route::get('/review/load-replies', [ReviewController::class, 'loadReplies']);

Route::prefix('/payment')->group(function () {
    Route::post('/create-checkout-session', [PaymentController::class, 'createCheckoutSession']);
    Route::post('/webhook', [PaymentController::class, 'webhook']);
});
