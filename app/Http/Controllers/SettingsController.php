<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\DeleteAccountRequest;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Services\MediaService;
use App\Services\SafetyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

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
        $request->user()->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return back()->with('status', 'Password updated successfully.');
    }

    public function updatePrivacy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

        $profile->update([
            'is_private' => $request->boolean('is_private'),
        ]);

        return back()->with('status', 'Privacy settings updated.');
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
