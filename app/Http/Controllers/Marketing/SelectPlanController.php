<?php

namespace App\Http\Controllers\Marketing;

use App\Actions\Payments\StartPassCheckout;
use App\Enums\Currency;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class SelectPlanController extends Controller
{
    public function __invoke(Request $request, Plan $plan, StartPassCheckout $checkout): RedirectResponse
    {
        abort_unless($plan->is_active, 404);

        $hours = $request->integer('hours');
        $hours = $hours > 0 ? $hours : null;

        $request->session()->put('pending_plan', $plan->id);
        $request->session()->put('pending_hours', $hours);

        if (! $request->user()) {
            return redirect()->route('register');
        }

        if (! config('features.pass_checkout', true)) {
            return redirect()->route('pricing')->with('status', 'Passes are available at launch.');
        }

        try {
            $order = $checkout->handle($request->user(), $plan, Currency::Ngn, $hours);

            return redirect()->route('checkout.show', $order);
        } catch (ValidationException $exception) {
            return redirect()->route('pricing')->withErrors($exception->errors());
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('pricing')->with('status', 'Checkout could not start. Please try again.');
        }
    }
}
