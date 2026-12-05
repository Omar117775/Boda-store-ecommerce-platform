<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\EgyptianPhone;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request, CartService $carts): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', new EgyptianPhone],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'phone' => EgyptianPhone::normalise($validated['phone']),
            'password' => Hash::make($validated['password']),
            'locale' => app()->getLocale(),
            'is_active' => true,
        ]);

        $user->assignRole(User::ROLE_CUSTOMER);

        Auth::login($user);
        $request->session()->regenerate();

        $carts->mergeGuestCartInto($user->id);

        return redirect()->intended(route('account.index'));
    }
}
