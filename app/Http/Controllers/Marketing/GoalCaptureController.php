<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Support\Auth\LoginDestination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class GoalCaptureController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $goal = trim((string) preg_replace(
            '/\s+/u',
            ' ',
            strip_tags((string) $request->input('goal', '')),
        ));

        $validator = Validator::make(
            ['goal' => $goal],
            ['goal' => ['required', 'string', 'min:3', 'max:160']],
            [
                'goal.required' => 'Tell us what you want to learn.',
                'goal.min' => 'Tell us a little more about what you want to learn.',
                'goal.max' => 'Keep it to 160 characters or fewer.',
            ],
        );

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $request->session()->put('pending_goal', $goal);

        if ($request->user()) {
            return redirect(app(LoginDestination::class)->for($request->user()));
        }

        return redirect()->route('register');
    }
}
