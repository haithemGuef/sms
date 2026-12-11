<?php

namespace App\Http\Middleware;

use App\Models\Account;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = Account::query()
            ->with(['person', 'roles', 'profiles.student', 'profiles.teacher', 'profiles.guardian'])
            ->find($request->session()->get('account_id'));

        $generation = (int) $request->session()->get('session_generation', 0);
        $revoked = $account !== null && (int) $account->session_generation !== $generation;
        if ($account === null || $account->account_status !== 'active' || $revoked) {
            $ended = $request->session()->has('account_id');
            $request->session()->forget('account_id');
            $request->session()->forget('session_generation');
            $message = $account !== null && ($account->account_status !== 'active' || $revoked)
                ? 'This session has ended.'
                : ($ended ? 'Your session has ended. Sign in again.' : 'Sign in to continue.');

            return redirect()->route('sign-in')->with('status', $message);
        }

        $request->attributes->set('smsAccount', $account);
        view()->share('account', $account);

        return $next($request);
    }
}
