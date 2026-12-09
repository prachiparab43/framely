<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\DeleteAccountRequest;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Services\MediaService;
use App\Services\SafetyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingsController extends Controller
{
    public function __construct(
        private readonly SafetyService $safetyService,
        private readonly MediaService $mediaService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load([
            'profile',
            'blockedUsers.profile',
            'submittedReports' => fn ($q) => $q->latest()->limit(15),
        ]);

        return view('settings.index', [
            'user' => $user,
            'profile' => $user->profile()->firstOrCreate(['user_id' => $user->id]),
            'blockedUsers' => $user->blockedUsers,
            'reports' => $user->submittedReports,
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $newPassword = $request->validated('password');

        $user->forceFill([
            'password' => Hash::make($newPassword),
            'remember_token' => Str::random(60),
        ])->save();

        // Regenerate current session ID (AuthenticateSession updates its password hash on exit)
        // and purge any other stored sessions in the database driver.
        $request->session()->regenerate();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return back()->with('status', 'Password updated successfully.');
    }

    public function updatePrivacy(Request $request): RedirectResponse
    {
        $request->validate([
            'is_private' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

        $profile->update([
            'is_private' => $request->boolean('is_private'),
        ]);

        return back()->with('status', 'Privacy settings updated.');
    }

    public function exportData(Request $request): BinaryFileResponse
    {
        $user = $request->user()->load([
            'profile',
            'posts.media',
            'posts.hashtags',
            'comments',
        ]);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'profile' => [
                'bio' => $user->profile?->bio,
                'website' => $user->profile?->website,
                'is_private' => (bool) ($user->profile?->is_private ?? false),
                'followers_count' => (int) ($user->profile?->followers_count ?? 0),
                'following_count' => (int) ($user->profile?->following_count ?? 0),
            ],
            'posts' => $user->posts->map(fn ($post) => [
                'id' => $post->id,
                'caption' => $post->caption,
                'location' => $post->location,
                'created_at' => $post->created_at?->toIso8601String(),
                'hashtags' => $post->hashtags->pluck('name')->all(),
            ])->all(),
        ];

        $privateDisk = Storage::disk('local');
        $relativePath = 'exports/'.$user->id.'_'.Str::uuid().'.json';
        $privateDisk->put($relativePath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return response()
            ->download($privateDisk->path($relativePath), 'framely-data-export.json', [
                'Content-Type' => 'application/json',
            ])
            ->deleteFileAfterSend(true);
    }

    public function destroyAccount(DeleteAccountRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->safetyService->deleteAccount($user, $this->mediaService);

        return redirect()
            ->route('landing')
            ->with('status', 'Your account has been permanently deleted.');
    }
}
