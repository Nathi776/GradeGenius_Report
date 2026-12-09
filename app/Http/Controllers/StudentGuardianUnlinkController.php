<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentGuardianUnlinkController extends Controller
{
    /**
     * A learner can end a parent connection at any time, whether the parent has confirmed it or not. Only links that
     * belong to the signed-in learner can be removed; the parent's own account is not touched.
     */
    public function __invoke(Request $request, int $parent): RedirectResponse
    {
        $removed = $request->user()->parents()->detach($parent);

        abort_if($removed === 0, 404);

        return redirect()->route('student.settings')
            ->with('status', 'That parent connection has been removed. They can no longer see your reports.');
    }
}
