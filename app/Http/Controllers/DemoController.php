<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The one-click sign-in of the public demo: an ordinary sample user, never an
 * administrator. Outside the demo the address does not exist.
 */
class DemoController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        abort_unless(config('demo.enabled'), 404);

        $user = User::where('email', config('demo.account'))->where('role_id', '!=', 1)->firstOrFail();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }
}
