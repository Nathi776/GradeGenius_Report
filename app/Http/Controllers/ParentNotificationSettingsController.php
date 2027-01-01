<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ParentNotificationSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('parent.notification-settings', ['parent' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'whatsapp_number' => ['nullable', 'required_with:whatsapp_opt_in', 'regex:/^\+[1-9]\d{7,14}$/'],
        ]);

        $optedIn = $request->boolean('whatsapp_opt_in') && filled($validated['whatsapp_number'] ?? null);
        $user = $request->user();

        $user->forceFill([
            'whatsapp_number' => $optedIn ? $validated['whatsapp_number'] : null,
            'whatsapp_opt_in_at' => $optedIn ? ($user->whatsapp_opt_in_at ?? now()) : null,
        ])->save();

        return back()->with('status', $optedIn ? 'WhatsApp alerts are on.' : 'WhatsApp alerts are off.');
    }
}
