<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use App\EmailType;
use App\EmailTemplate;
use Illuminate\Support\Facades\Mail;
use App\Mail\ResetPassword;

use Response, Hash, DB, App, Config, Validator, Session, Redirect, URL, Auth;

use App\Models\User;
use App\Rules\GoogleRecaptcha;

class AdminLoginController extends Controller
{
	// use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

	public function showLoginForm()
	{

		/*echo Hash::make("Octal@123");*/

		if (Auth::guard('admin')->check()) {
			return Redirect::to('admin/dashboard');
		}
		return view('admin.login.admin-login');
	}

	public function adminLoginfff(Request $request)
{
    $messages = [
        'password.regex' => trans('Your password must be more than 8 characters long, should contain at least 1 Uppercase, 1 Lowercase, 1 Numeric, and 1 special character.'),
    ];

    $validator = Validator::make(
        $request->all(),
        [
            'username' => 'required|email|max:50',
            'password' => [
                'required',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*(_|[^\w])).+$/',
                'max:20',
                'min:8'
            ],
            'captcha' => 'required'
        ],
        $messages,
        ['username' => 'Email']
    );

    if ($validator->fails()) {
        return redirect()->route('login')->withErrors($validator)->withInput();
    }
    $captchaSession = Session::get('captcha');

    if (!$captchaSession || now()->greaterThan($captchaSession['expires_at'])) {
        return back()->withErrors(['captcha' => 'CAPTCHA expired. Please refresh and try again.'])->withInput();
    }

    if (strcasecmp($request->captcha, $captchaSession['code']) !== 0) {
        // Increment CAPTCHA attempt count
        $attempts = $captchaSession['attempts'] + 1;
        Session::put('captcha.attempts', $attempts);

        if ($attempts >= 5) {
            Session::forget('captcha'); 
            return back()->withErrors(['captcha' => 'Maximum CAPTCHA attempts reached, please try again later.'])->withInput();
        }

        return back()->withErrors(['captcha' => 'Invalid CAPTCHA code, please try again.'])->withInput();
    }
		Session::forget('captcha');
		$userDetail = User::where('email', $request->username)->where('status', 0)->count();
		$remember_me = $request->has('remember') ? true : false;
		$roleIds = [2, 3];

    if (
        Auth::guard('admin')->attempt(['email' => $request->username, 'password' => $request->password, 'status' => 1], $remember_me) &&
        in_array(Auth::guard('admin')->user()->role_id, $roleIds)
    ) {
        if ($remember_me) {
			
            setcookie("admin_email", $request->username, time() + (86400 * 30), "/");
            setcookie("admin_password", $request->password, time() + (86400 * 30), "/");
        } else {
            setcookie("admin_email", "", time() - 3600, "/");
            setcookie("admin_password", "", time() - 3600, "/");
        }

        return redirect()->to('admin/dashboard')->with('info', 'You are now logged in!');
    } elseif ($userDetail) {
        return back()->withErrors(['error' => 'Your account is deactivated by admin.'])->withInput();
    } else {
        return back()->withErrors(['error' => 'Wrong credentials.'])->withInput();
    }
}




public function adminLogin(Request $request)
{
    // Custom error messages
    $messages = [
        'password.regex' => trans('Your password must be more than 8 characters long, should contain at least 1 uppercase, 1 lowercase, 1 numeric, and 1 special character.'),
		'username' => trans('Username field is required.'),
    ];

    // Validation rules
    $validator = Validator::make($request->all(), [
        'username' => 'required|email|max:50',
        'password' => ['required', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*(_|[^\w])).+$/', 'min:8', 'max:20'],
        'captcha'  => 'required|string'
    ], $messages, [
        'username' => 'Email'
    ]);

    // Validate form inputs
    if ($validator->fails()) {
        return redirect()->route('login')->withErrors($validator)->withInput();
    }

    // Get CAPTCHA session data
    $captchaSession = Session::get('captcha');

    // Check if CAPTCHA expired
    if (!$captchaSession || now()->greaterThan($captchaSession['expires_at'])) {
        return back()->withErrors(['captcha' => 'CAPTCHA expired. Please refresh and try again.'])->withInput();
    }

    // Compare user-entered CAPTCHA
    if (strcasecmp($request->captcha, $captchaSession['code']) !== 0) {
        $attempts = ($captchaSession['attempts'] ?? 0) + 1;

        // Update attempts
        Session::put('captcha.attempts', $attempts);

        // Lockout if too many attempts
        if ($attempts >= 5) {
            Session::forget('captcha');
            return back()->withErrors(['captcha' => 'Maximum CAPTCHA attempts reached. Please try again later.'])->withInput();
        }

        return back()->withErrors(['captcha' => 'Invalid CAPTCHA code. Please try again.'])->withInput();
    }

    // CAPTCHA passed – clear it
    Session::forget('captcha');

    // Check if user exists but is deactivated
    $deactivated = User::where('email', $request->username)->where('status', 0)->exists();
    if ($deactivated) {
        Session::flash('error', 'Your account is deactivated by admin.');
        return redirect()->back()->withInput();
    }

    // Handle remember me
    $remember = $request->has('remember');

    // Allowed roles: Admin (2), Sub-admin (3)
    $roleIds = [2, 3];

    // Attempt login
    if (
        Auth::guard('admin')->attempt([
            'email' => $request->username,
            'password' => $request->password,
            'status' => 1
        ], $remember)
        && in_array(Auth::guard('admin')->user()->role_id, $roleIds)
    ) {
        // Set or clear cookies
        if ($remember) {
            setcookie("admin_email", $request->username, time() + (86400 * 30));
            setcookie("admin_password", $request->password, time() + (86400 * 30));
        } else {
            setcookie("admin_email", "", time() - 3600);
            setcookie("admin_password", "", time() - 3600);
        }

        return redirect()->to('admin/dashboard')->with('info', 'You are now logged in!');
    }

    // Login failed
    Session::flash('error', 'Wrong credentials.');
    return redirect()->back()->withInput();
}



	public function adminLogintest2june2025(Request $request)
	{
		$messages = array(
			'password.regex' 			=> trans('Your password must be more than 8 characters long, should contain at-least 1 Uppercase, 1 Lowercase, 1 Numeric and 1 special character.'),
		);
		$validator = Validator::make(
			$request->all(),
			array(
				'username' 			=> 'required|email|max:50',
				'password' 			=> ['required', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*(_|[^\w])).+$/', 'max:20', 'min:8'],
			),
			$messages,
			['username' => 'Email']
		);

		$captchaSession = Session::get('captcha');

		if (!$captchaSession || now()->greaterThan($captchaSession['expires_at'])) {
			return back()->withErrors(['captcha' => 'CAPTCHA expired. Please refresh and try again.'])->withInput();
		}
	
		if (strcasecmp($request->captcha, $captchaSession['code']) !== 0) {
			// Increment CAPTCHA attempt count
			$attempts = $captchaSession['attempts'] + 1;
			Session::put('captcha.attempts', $attempts);
	
			if ($attempts >= 5) {
				Session::forget('captcha'); 
				return back()->withErrors(['captcha' => 'Maximum CAPTCHA attempts reached, please try again later.'])->withInput();
			}
	
			return back()->withErrors(['captcha' => 'Invalid CAPTCHA code, please try again.'])->withInput();
		}
			Session::forget('captcha');
		if ($validator->fails()) {
			return redirect()->route('login')->withErrors($validator)->withInput();
		} else {
			$userDetail	=	User::where('email',$request->username)->where('status',0)->count();
			$remember_me  = !empty($request->has('remember')) ? true : false;
			$roleIds = [2, 3]; // Allow Admin && Sub admin
			if (
				Auth::guard('admin')->attempt(['email' => $request->username, 'password' => $request->password,'status'=>1], $remember_me) &&
				in_array(Auth::guard('admin')->user()->role_id, $roleIds)
			) {
				if ($remember_me == true) {
					setcookie("admin_email", $request->username, time() + (86400 * 30));
					setcookie("admin_password", $request->password, time() + (86400 * 30));
				}else{

					setcookie('admin_email', "",time() - 36000);
					setcookie('admin_password',"", time() - 36000);
					unset($_COOKIE["admin_email"]);
					unset($_COOKIE["admin_password"]);
				}
				return Redirect::to('admin/dashboard')->with('info', 'You are now logged in!');
			}elseif($userDetail){
				Session::flash('error', 'Your account is deactivated by admin.');
				return Redirect::back()->withInput();
			} else {
				Session::flash('error', 'Wrong credentials.');
				return Redirect::back()->withInput();
			}
		}
	} 

	public function forgetPassword()
	{
		return View('admin.login.forget_password');
	} // end forgetPassword()

	/**
	 * Function is used to send email for forgot password process
	 *
	 * @param null
	 * @return url.
	 */
	public function sendPassword(Request $request)
	{

		$validator = Validator::make(
			$request->all(),
			array(
				'email' 			=> ['required', 'email'],
			)
		);
		if ($validator->fails()) {
			return back()
				->withErrors($validator)->withInput()->with(compact([]));
		} else {
			$email		=	$request->email;
			$userDetail	=	User::where('email', $email)->whereIn('role_id', [2,3])->first();
			// prd($userDetail);
			if (!empty($userDetail)) {
				if ($userDetail->status == 1) {
					$forgot_password_validate_string	= 	base64_encode($userDetail->email);
					// User::where('email',$email)->update(array('forgot_password_validate_string'=>$forgot_password_validate_string));
					$email 				=  $userDetail->email;
					$full_name			=  $userDetail->full_name;
					$route_url      	=  URL::to('admin/reset-new-password/' . $forgot_password_validate_string);
					//echo $route_url;die;
					$data = ['username' => $full_name, 'link' => $route_url];
					
					try {
						Mail::to($email)->send(new ResetPassword($data));
					} catch (\Exception $e) { echo $e->getMessage();die;
						//  Block of code to handle errors
					}

					return redirect()->route('forgotpassword')->with('success', 'An email has been sent to your inbox. To reset your password please follow the steps mentioned in the email.');
				} else {
					return redirect()->route('forgotpassword')->with('error', 'Your account has been temporarily disabled. Please contact administrator to unlock.');
				}
			} else {
				return redirect()->route('forgotpassword')->with('error', 'Your email is not registered!');
			}
		}
	} // sendPassword()

	/**
	 * Function is used for reset password
	 *
	 * @param $validate_string as validator string
	 *
	 * @return view page.
	 */
	public function resetPassword($validate_string = null)
	{
		if ($validate_string != "" && $validate_string != null) {
			$userDetail	=	User::where('status', '1')
				->where([
					'email' 	=> base64_decode($validate_string),

				])->whereIn('role_id',[2,3])
				->first();
			if (!empty($userDetail)) {
				return view('admin.login.reset_password', compact('validate_string'));
			} else {
				return redirect('/')
					->with('error', 'Sorry, you are using wrong link.');
			}
		} else {
			return redirect('/')->with('error', 'Sorry, you are using wrong link.');
		}
	} // end resetPassword()


	/**
	 * Function is used for save reset password
	 *
	 * @param $validate_string as validator string
	 *
	 * @return view page.
	 */
	public function saveResetPassword(Request $request, $validate_string = null)
	{
		$thisData			=	$request->all();
		$newPassword		=	$request->new_password;
		$validate_string	=	$request->validate_string;

		$messages = array(
			'new_password.required' 				=> trans('The New Password field is required.'),
			'new_password_confirmation.required' 	=> trans('The confirm password field is required.'),
			'new_password.confirmed' 				=> trans('The confirm password must be match to new password.'),
			'new_password.min' 						=> trans('The password must be at least 8 characters.'),
			'new_password_confirmation.min' 		=> trans('The confirm password must be at least 8 characters.'),
			'new_password_confirmation.same' 		=> trans('New password and confirm password doesn\'t match '),
			"new_password.regex"					=>	"Your password must be more than 8 characters long, should contain at-least 1 Uppercase, 1 Lowercase, 1 Numeric and 1 special character.",
			"new_password_confirmation.regex"					=>	"Your password must be more than 8 characters long, should contain at-least 1 Uppercase, 1 Lowercase, 1 Numeric and 1 special character.",
		);

		$validator = Validator::make(
			$request->all(),
			array(
				'new_password'				=> ['required', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*(_|[^\w])).+$/', 'max:20', 'min:8'],
				'new_password_confirmation' => ['required', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*(_|[^\w])).+$/', 'max:20', 'min:8', 'same:new_password'],

			),
			$messages
		);
		$user_data = User::where('email', base64_decode($validate_string))->first();

		if (!empty($user_data)) {
			// Check if the new password is the same as the old password
			if (Hash::check($request->new_password, $user_data->password)) {
				//return redirect()->back()	->withErrors(['new_password' => 'New password must be different from current password'])->withInput();
				 $request->session()
                        ->flash('error', 'New password must be different from current password.');
                    return back()->withInput();
			}
		}


		if ($validator->fails()) {
			$data =  [];
			return redirect('admin/reset-new-password/' . $validate_string)
				->withErrors($validator)->withInput()->with(compact('data'));
		} else {
			//$userInfo = User::where('forgot_password_validate_string',$validate_string)->first();
			User::where('email', base64_decode($validate_string))
				->update(array(
					'password' => Hash::make($newPassword),
				));
			return redirect()->route('login')->with('success', 'Thank you for resetting your password. Please login to access your account.')->withInput();
		}
	} // end saveResetPassword()

}
