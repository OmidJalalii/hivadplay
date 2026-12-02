<?php

namespace App\Http\Controllers;

use App\Models\InvestorProfile;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        if (! Auth::attempt([$field => $data['login'], 'password' => $data['password'], 'is_active' => true], (bool) ($data['remember'] ?? false))) {
            throw ValidationException::withMessages(['login' => __('ui.invalid_credentials')]);
        }

        $request->session()->regenerate();
        return redirect()->intended(route('dashboard', ['locale' => app()->getLocale()]));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:24', 'unique:users,phone'],
            'role' => ['required', 'in:owner,brand,investor'],
            'password' => ['required', 'confirmed', 'min:8'],
            'studio_name' => ['nullable', 'required_if:role,owner', 'string', 'max:160'],
            'investor_type' => ['nullable', 'required_if:role,investor', 'in:individual,company,fund'],
            'ticket_max' => ['nullable', 'required_if:role,investor', 'numeric', 'min:1'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'],
                'password' => $data['password'], 'role' => $data['role'], 'locale' => app()->getLocale(),
            ]);
            if ($data['role'] === 'owner') {
                Studio::create(['user_id' => $user->id, 'name' => $data['studio_name'], 'verification_status' => 'pending']);
            }
            if ($data['role'] === 'investor') {
                InvestorProfile::create(['user_id' => $user->id, 'investor_type' => $data['investor_type'], 'ticket_max' => $data['ticket_max'], 'currency' => 'IRR']);
            }
            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('dashboard', ['locale' => app()->getLocale()])->with('success', __('ui.welcome_account'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home', ['locale' => app()->getLocale()]);
    }
}
