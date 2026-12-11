<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View
    {
        return view('auth.sign-in');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'login_name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $account = Account::query()
            ->where('login_name', strtolower($data['login_name']))
            ->first();

        $passwordMatches = $account !== null && Hash::check($data['password'], $account->credential_reference);

        if ($account === null || ! $passwordMatches || $account->account_status !== 'active') {
            return back()
                ->withInput($request->only('login_name'))
                ->withErrors(['login_name' => 'Those credentials do not match an active account.']);
        }

        $request->session()->regenerate();
        $request->session()->put('account_id', $account->account_id);
        $request->session()->put('session_generation', (int) $account->session_generation);

        return redirect()->route('home');
    }

    public function destroy(Request $request)
    {
        $request->session()->forget('account_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('sign-in')->with('status', 'You are signed out.');
    }

    public function recover(): View
    {
        return view('auth.recover');
    }

    public function sendRecovery(Request $request)
    {
        $request->validate([
            'login_name' => ['required', 'string', 'max:255'],
        ]);

        return back()->with('status', 'If that account can be recovered, instructions will be sent. The password is not shown.');
    }
}
