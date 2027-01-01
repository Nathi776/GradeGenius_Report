<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\GuardianLinkRequestNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentGuardianLinkController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_email' => [
                'required',
                'email',
                Rule::exists('users', 'email')
                    ->where('role', 'parent')
                    ->whereNotNull('email_verified_at'),
            ],
        ]);

        $parent = User::where('email', $validated['parent_email'])
            ->where('role', 'parent')
            ->whereNotNull('email_verified_at')
            ->firstOrFail();

        if ($request->user()->parents()->where('users.id', $parent->id)->exists()) {
            return back()->with('status', 'That parent account is already linked to you.');
        }

        $request->user()->parents()->syncWithoutDetaching([
            $parent->id => [
                'linked_at' => now(),
                'status' => 'pending',
            ],
        ]);

        $parent->notify(new GuardianLinkRequestNotification($request->user()));

        return back()->with('status', 'Your guardian link request has been submitted and is awaiting parent confirmation.');
    }
}
