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
            $request->session()->forget('account_id');

            return redirect()->route('sign-in');
        }

        $request->attributes->set('smsAccount', $account);
        view()->share('account', $account);

        return $next($request);
    }
}
