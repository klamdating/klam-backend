<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Mail\ResetPassword;

class AdminLoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('admin')->check()) {
            return redirect('admin/dashboard');
        }
        return view('admin.login.admin-login');
    }

    public function adminLogin(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'username' => 'required|email|max:50',
                'password' => [
                    'required',
                    'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*(_|[^\w])).+$/',
                    'min:8',
                    'max:20',
                ],
                'captcha' => 'required'
            ],
            [
                'password.regex' => 'Your password must be more than 8 characters long, should contain at least 1 Uppercase, 1 Lowercase, 1 Numeric, and 1 special character.'
            ]
        );

        if ($validator->fails()) {
            return redirect()->route('login')->withErrors($validator)->withInput();
        }

        $captchaSession = Session::get('captcha');
        if (!$captchaSession || now()->greaterThan($captchaSession['expires_at'])) {
            return back()->withErrors(['captcha' => 'CAPTCHA expired. Please refresh and try again.'])->withInput();
        }

        if (strcasecmp($request->captcha, $captchaSession['code']) !== 0) {
            $attempts = $captchaSession['attempts'] + 1;
            Session::put('captcha.attempts', $attempts);

            if ($attempts >= 5) {
                Session::forget('captcha');
                return back()->withErrors(['captcha' => 'Maximum CAPTCHA attempts reached, please try again later.'])->withInput();
            }

            return back()->withErrors(['captcha' => 'Invalid CAPTCHA code, please try again.'])->withInput();
        }

        Session::forget('captcha');

        $rememberMe = $request->has('remember');
        $user = User::where('email', $request->username)->first();

        if ($user && $user->status == 0) {
            return back()->withErrors(['error' => 'Your account is deactivated by admin.'])->withInput();
        }

        $credentials = [
            'email' => $request->username,
            'password' => $request->password,
            'status' => 1
        ];

        $allowedRoles = [2, 3];

        if (Auth::guard('admin')->attempt($credentials, $rememberMe) && in_array(Auth::guard('admin')->user()->role_id, $allowedRoles)) {
            if ($rememberMe) {
                setcookie("admin_email", $request->username, time() + (86400 * 30), "/");
                setcookie("admin_password", $request->password, time() + (86400 * 30), "/");
            } else {
                setcookie("admin_email", "", time() - 3600, "/");
                setcookie("admin_password", "", time() - 3600, "/");
            }

            return redirect('admin/dashboard')->with('info', 'You are now logged in!');
        }

        return back()->withErrors(['error' => 'Wrong credentials.'])->withInput();
    }

    public function forgetPassword()
    {
        return view('admin.login.forget_password');
    }

    public function sendPassword(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            ['email' => 'required|email']
        );

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $user = User::where('email', $request->email)->whereIn('role_id', [2, 3])->first();

        if (!$user) {
            return redirect()->route('forgotpassword')->with('error', 'Your email is not registered!');
        }

        if ($user->status != 1) {
            return redirect()->route('forgotpassword')->with('error', 'Your account has been temporarily disabled. Please contact administrator to unlock.');
        }

        $validateString = base64_encode($user->email);
        $link = URL::to('admin/reset-new-password/' . $validateString);

        $data = [
            'username' => $user->full_name,
            'link' => $link
        ];

        try {
            Mail::to($user->email)->send(new ResetPassword($data));
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to send reset email. Please try again later.');
        }

        return redirect()->route('forgotpassword')->with('success', 'An email has been sent to your inbox. Please follow the instructions to reset your password.');
    }

    public function resetPassword($validateString = null)
    {
        if (!$validateString) {
            return redirect('/')->with('error', 'Invalid reset password link.');
        }

        $email = base64_decode($validateString);
        $user = User::where('email', $email)->where('status', 1)->whereIn('role_id', [2, 3])->first();

        if (!$user) {
            return redirect('/')->with('error', 'Invalid reset password link.');
        }

        return view('admin.login.reset_password', compact('validateString'));
    }

    public function saveResetPassword(Request $request)
{
    // Validate the request data
    $request->validate([
        'token' => 'required',
        'email' => 'required|email',
        'password' => 'required|min:8|confirmed',
    ]);

    // Attempt to find the password reset record
    $reset = DB::table('password_resets')
        ->where('email', $request->email)
        ->where('token', $request->token)
        ->first();

    // If the token is invalid or expired
    if (!$reset) {
        return back()->withErrors(['email' => 'Invalid or expired password reset token.']);
    }

    // Find the user by email
    $user = User::where('email', $request->email)->first();

    if (!$user) {
        return back()->withErrors(['email' => 'We can\'t find a user with that email address.']);
    }

    // Update the user's password
    $user->password = Hash::make($request->password);
    $user->save();

    // Delete the used reset token
    DB::table('password_resets')->where('email', $request->email)->delete();

    // Redirect to login with success message
    return redirect()->route('admin.login')->with('status', 'Your password has been reset successfully.');
}

}
