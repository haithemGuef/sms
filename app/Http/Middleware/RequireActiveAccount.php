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

        if ($account === null || $account->account_status !== 'active') {
            $ended = $request->session()->has('account_id');
            $request->session()->forget('account_id');
            $message = $account !== null && $account->account_status !== 'active'
                ? 'This session has ended.'
                : ($ended ? 'Your session has ended. Sign in again.' : 'Sign in to continue.');

            return redirect()->route('sign-in')->with('status', $message);
        }

        $request->attributes->set('smsAccount', $account);
        view()->share('account', $account);

        return $next($request);
    }
}
