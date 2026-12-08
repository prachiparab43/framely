<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SafetyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BlockController extends Controller
{
    public function __construct(private readonly SafetyService $safetyService) {}

    public function store(Request $request, User $user): RedirectResponse
    {
        $this->safetyService->blockUser($request->user(), $user);

        return redirect()
            ->route('settings.index')
            ->with('status', "@{$user->username} has been blocked.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->safetyService->unblockUser($request->user(), $user);

        return back()->with('status', "@{$user->username} has been unblocked.");
    }
}
