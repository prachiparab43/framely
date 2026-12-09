<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavedPostController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StoryController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('home');
    }

    return view('welcome');
})->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:30,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/explore', [ExploreController::class, 'index'])->name('explore.index');
    Route::get('/explore/tags/{tag}', [ExploreController::class, 'hashtag'])->name('explore.hashtag');
    Route::get('/search', [SearchController::class, 'index'])->middleware('throttle:60,1')->name('search.index');

    Route::get('/u/{user:username}', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/u/{user:username}/follow', [FollowController::class, 'toggle'])->middleware('throttle:30,1')->name('follow.toggle');
    Route::post('/follow-requests/{followRequest}/accept', [FollowController::class, 'accept'])->middleware('throttle:30,1,follow_requests')->name('follow-requests.accept');
    Route::post('/follow-requests/{followRequest}/decline', [FollowController::class, 'decline'])->middleware('throttle:30,1,follow_requests')->name('follow-requests.decline');

    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

    Route::get('/saved', [SavedPostController::class, 'index'])->name('saved.index');

    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [PostController::class, 'store'])->middleware('throttle:20,1')->name('posts.store');
    Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
    Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
    Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');

    Route::post('/posts/{post}/like', [LikeController::class, 'toggle'])->middleware('throttle:60,1')->name('posts.like');
    Route::post('/posts/{post}/save', [SavedPostController::class, 'toggle'])->middleware('throttle:60,1')->name('posts.save');
    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->middleware('throttle:30,1')->name('comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    Route::get('/stories/create', [StoryController::class, 'create'])->name('stories.create');
    Route::post('/stories', [StoryController::class, 'store'])->middleware('throttle:20,1')->name('stories.store');
    Route::get('/stories/{user:username}', [StoryController::class, 'show'])->name('stories.show');
    Route::post('/stories/{story}/view', [StoryController::class, 'recordView'])->middleware('throttle:60,1,stories_view')->name('stories.view');
    Route::delete('/stories/{story}', [StoryController::class, 'destroy'])->name('stories.destroy');

    Route::get('/media/posts/{postMedia}', [MediaController::class, 'postMedia'])->name('media.post');
    Route::get('/media/stories/{story}', [MediaController::class, 'storyMedia'])->name('media.story');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages/with/{user:username}', [MessageController::class, 'startWithUser'])->middleware('throttle:30,1,messages_start')->name('messages.start');
    Route::get('/messages/{conversation}', [MessageController::class, 'index'])->name('messages.show');
    Route::post('/messages/{conversation}', [MessageController::class, 'store'])->middleware('throttle:60,1')->name('messages.store');
    Route::get('/messages/{conversation}/poll', [MessageController::class, 'poll'])->middleware('throttle:60,1,messages_poll')->name('messages.poll');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->middleware('throttle:10,1')->name('settings.password');
    Route::put('/settings/privacy', [SettingsController::class, 'updatePrivacy'])->middleware('throttle:20,1')->name('settings.privacy');
    Route::get('/settings/export-data', [SettingsController::class, 'exportData'])->middleware('throttle:5,1')->name('settings.export');
    Route::delete('/settings/account', [SettingsController::class, 'destroyAccount'])->middleware('throttle:5,1')->name('settings.account.destroy');

    Route::post('/blocks/{user:username}', [BlockController::class, 'store'])->middleware('throttle:20,1')->name('blocks.store');
    Route::delete('/blocks/{user:username}', [BlockController::class, 'destroy'])->middleware('throttle:20,1')->name('blocks.destroy');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:15,1')->name('reports.store');
});
