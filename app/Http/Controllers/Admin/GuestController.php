<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class GuestController extends Controller
{
    public function getLogin() {
        return view('admin.guest.login', ['title' => __('admin.login')]);
    }

    public function postLogin(Request $request)
    {
        // Validate the request input
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        // Determine if username is an email or username
        $loginField = filter_var($request->username, FILTER_VALIDATE_EMAIL) ? 'email' : 'nickname';

        // Prepare credentials with 'active' status requirement
        $credentials = [
            $loginField => $request->username,
            'password' => $request->password,
            'status' => 'active',
        ];

        // Attempt authentication with the specified credentials and remember option
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (Auth::check() && Auth::user()->type === 'sub-admin') {

                if (Auth::user()->can('admin.dashboard.view')) {
                    return redirect()->route('admin.dashboard');
                }

                return redirect()->route('admin.sub-dashboard');
            }
            // return redirect()->route(get_dashboard_route_name());
            return redirect()->route('admin.dashboard');
        }

        // Set error message based on login field type
        $errorMessage = $loginField === 'email'
            ? 'Please enter a valid email or password'
            : 'Please enter a valid username or password';

        // Store the error message in session and redirect back
        flash_session('error', $errorMessage);
        return redirect()->back();
    }

    public function showLinkRequestForm() {
        return view('admin.guest.forgot-password', ['title' => __('admin.forgot_password')]);
    }

    public function sendResetLinkEmail(Request $request) {
        User::passwordReset($request->email);
        return redirect()->back();
    }

    public function showResetForm($token) {
        return view('admin.guest.reset-password', ['title' => __('admin.reset_password'), 'token' => $token]);
    }

    public function reset(Request $request) {
        $request->validate([
            'reset_token' => ['required', Rule::exists('users', 'reset_token')->whereNull('deleted_at')],
            'password' => ['required'],
        ], [
            'reset_token.exists' => 'Invalid password token',
            'password.confirmed' => 'Password confirmation does not match.',
            'password.min' => 'Password must be at least 6 characters long.',
        ]);
        $user = User::where('reset_token', $request->reset_token)->firstOrFail();
        $user->update([
            'password' => $request->password,
            'reset_token' => null,
        ]);
        flash_session('success', 'Password updated successfully');;
        return redirect()->route('admin.login');
    }
}
