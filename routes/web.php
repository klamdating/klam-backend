<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\checkPermission;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/cache-clear', function () {
	$exitCode = Artisan::call('route:clear');
	$exitCode = Artisan::call('view:clear');
	//$exitCode = Artisan::call('config:cache');
	$exitCode = Artisan::call('cache:clear');
	$exitCode = Artisan::call('optimize:clear');
	return '<h1>Cleared!</h1>';
});

Route::get('/linkstorage', function () {

    Artisan::call('storage:link');

});


Route::get('/stripe/connect/{coach_id}', 'frontend\HomeController@ensureStripeAccount')->name('ensure.stripe.account');
Route::get('/stripe/form/{coach_id}', 'frontend\HomeController@showPaymentForm')->name('stripe.payment.form');
Route::post('/stripe/create-intent', 'frontend\HomeController@createPaymentIntent')->name('stripe.create.intent');

Route::get('/stripe/refresh/{coach_id}', 'frontend\HomeController@refreshOnboarding')->name('stripe.refresh');

Route::get('/stripe/create-account', 'frontend\HomeController@createOrGetAccount')->name('ensure.stripe.createOrGetAccount');
Route::get('/stripe/onboarding-return', 'frontend\HomeController@handleReturn')->name('ensure.stripe.handleReturn');
Route::get('/stripe/onboarding-refresh', 'frontend\HomeController@handleRefresh')->name('ensure.stripe.handleRefresh');


Route::get('/onboardingComplete', 'frontend\HomeController@onboardingComplete')->name('onboardingComplete');
Route::get('/retryOnboarding', 'frontend\HomeController@retryOnboarding')->name('retryOnboarding');
Route::get('/onboarding-success', 'frontend\HomeController@success')->name('success');
Route::get('/paymentComplete', 'frontend\HomeController@paymentComplete')->name('paymentComplete');
Route::get('/payment', 'frontend\HomeController@showPaymentPage')->name('showPaymentPage');
Route::post('/createPaymentIntent', 'frontend\HomeController@createPaymentIntent')->name('createPaymentIntent');
Route::get('/reauth', 'frontend\HomeController@reauth')->name('reauth');

Route::get('/liveStream', function () {

    // Check if the request is from an iOS device
    $isIOS = preg_match('/iPhone|iPad|iPod/i', Request::header('User-Agent'));
	$isAndroid = preg_match('/Android/i',Request::header('User-Agent'));
    if ($isIOS) {
		
        return response()->view('redirect-script', ['url' => 'https://apps.apple.com/us/app/agapi-mou/id6741750040']);
    }

	if ($isAndroid) {
        return response()->view('redirect-script', ['url' => 'https://play.google.com/store/apps/details?id=com.agapimauapp&hl=en']);
    }

    return "Welcome";
});

// Route::get('/generate-captcha', function () {
//     $captcha = Str::random(6);
//     Session::put('captcha', [
//         'code' => $captcha,
//         'expires_at' => now()->addMinutes(2),
//         'attempts' => 0,
//     ]);

//     return response()->json(['captcha' => $captcha]);
// });
Route::get('/generate-captcha', 'frontend\HomeController@generateCaptcha')->name('generateCaptcha');




Route::get('/referralCode', function () {

    $isIOS = preg_match('/iPhone|iPad|iPod/i', Request::header('User-Agent'));
	$isAndroid = preg_match('/Android/i', Request::header('User-Agent'));
    if ($isIOS) {

        return response()->view('redirect-script', ['url' => 'https://apps.apple.com/us/app/agapi-mou/id6741750040']);
    }
	if ($isAndroid) {
        return response()->view('redirect-script', ['url' => 'https://play.google.com/store/apps/details?id=com.agapimauapp&hl=en']);
    }

    return "Welcome";
    // Or return view('welcome');
});



Route::get('/apple-app-site-association', function () {
    // Path to the file
    $filePath = public_path('apple-app-site-association');

    // Check if the file exists
    if (!file_exists($filePath)) {
        abort(404, 'File not found.');
    }

    // Serve the file as a download
    return response()->download($filePath, 'apple-app-site-association', [
        'Content-Type' => 'application/json',
    ]);
});

Route::get('/send-test-email', function () {
    try {
        $email = 'bhoopendra.jogi@octalsoftware.com'; // Replace with your email

        Mail::raw('Hi, this is a test email!', function ($message) use ($email) {
            $message->to($email)
                    ->subject('Test Email');
        });

        return 'Test email sent successfully!';
    } catch (\Exception $e) {
        Log::error('Error sending test email: ' . $e->getMessage());
        return response()->json(['error' => 'Failed to send email: ' . $e->getMessage()], 500);
    }
});


// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/api-pages/{type}', 'frontend\apiPagesController@index');

Route::get('/', 'frontend\HomeController@index');
Route::get('/subExpiryNotification', 'frontend\HomeController@subExpiryNotification');
Route::get('/setSubscriptionExpire', 'frontend\HomeController@setSubscriptionExpire');
Route::get('/removeDislike', 'frontend\HomeController@removeDislike');
Route::get('/pages/{type}', 'frontend\PagesController@index');
Route::post('/contact-us', 'frontend\HomeController@contactUs')->name('contactUs');

############## Cron Routh #################
Route::get('/everyDay', 'CronController@everyDay')->name('everyDay');

############## Admin Routh #################
Route::prefix('admin')->group(function () {
	Route::group(array('middleware' => 'App\Http\Middleware\GuestAdmin', 'namespace' => 'admin'), function () {
	Route::get('/', 'AdminLoginController@showLoginForm')->name('login');

	
		Route::get('/login', 'AdminLoginController@showLoginForm')->name('login');
		Route::post('/admin-login', 'AdminLoginController@adminLogin')->name('admin-login');
		Route::get('/forgot-password', 'AdminLoginController@forgetPassword')->name('forgotpassword');
		Route::post('/send-password', 'AdminLoginController@sendPassword')->name('sendPassword');
		Route::get('/reset-new-password/{validate_string}', 'AdminLoginController@resetPassword')->name('resetPassword');
		Route::post('/reset-new-password', 'AdminLoginController@saveResetPassword')->name('saveResetPassword');
	});

	Route::group(array('middleware' => ['App\Http\Middleware\AuthAdmin'], 'namespace' => 'admin'), function () {

		Route::get('/dashboard', 'DashboardController@index')->name('admin.dashboard');


		Route::get('/logout-admin', 'UserController@logout')->name('admin.logout');
		Route::get('/edit-profile', 'UserController@showEditProfile')->name('edit-profile');
		Route::post('/update-profile', 'UserController@UpdateProfile')->name('update-profile');
		Route::get('/change-password', 'UserController@changePassword')->name('change-password');
		Route::post('/update-password', 'UserController@updatePassword')->name('update-password');

		## Country Routes

		Route::any('/country-list', 'CountryController@index')->name('admin.Countrylist')->middleware('App\Http\Middleware\checkPermission:COUNTRY_LIST');
		Route::get('/country-list/status/{id}/{value}', 'CountryController@status')->middleware('App\Http\Middleware\checkPermission:COUNTRY_CHANGE_STATUS');
		Route::get('/country-list/delete/{id}', 'CountryController@delete');
		Route::get('/country-list/add', 'CountryController@add')->name('admin.country.add')->middleware('App\Http\Middleware\checkPermission:COUNTRY_ADD');
		Route::post('/country-list/save', 'CountryController@save')->name('admin.country.save')->middleware('App\Http\Middleware\checkPermission:COUNTRY_ADD');
		Route::get('/country-list/edit/{id}', 'CountryController@edit')->middleware('App\Http\Middleware\checkPermission:COUNTRY_EDIT');
		Route::post('/country-list/update/{id}', 'CountryController@update')->name('admin.country.update')->middleware('App\Http\Middleware\checkPermission:COUNTRY_EDIT');


		## nationality Routes
		Route::any('/nationality-list', 'NationalityController@index')->name('admin.Nationalitylist')->middleware('App\Http\Middleware\checkPermission:NATIONALITY_LIST');
		Route::get('/nationality-list/status/{id}/{value}', 'NationalityController@status')->middleware('App\Http\Middleware\checkPermission:NATIONALITY_CHANGE_STATUS');
		Route::get('/nationality-list/delete/{id}', 'NationalityController@delete');
		Route::get('/nationality-list/add', 'NationalityController@add')->name('admin.nationality.add')->middleware('App\Http\Middleware\checkPermission:NATIONALITY_ADD');
		Route::post('/nationality-list/save', 'NationalityController@save')->name('admin.nationality.save')->middleware('App\Http\Middleware\checkPermission:NATIONALITY_ADD');
		Route::get('/nationality-list/edit/{id}', 'NationalityController@edit')->middleware('App\Http\Middleware\checkPermission:NATIONALITY_EDIT');
		Route::post('/nationality-list/update/{id}', 'NationalityController@update')->name('admin.nationality.update')->middleware('App\Http\Middleware\checkPermission:NATIONALITY_EDIT');
		Route::get('/nationality-list/export-excel', 'NationalityController@exportExcel')->name('admin.nationality.exportExcel')->middleware('App\\Http\\Middleware\\checkPermission:NATIONALITY_LIST');
		## standout Routes
		Route::any('/standout-list', 'StandoutController@index')->name('admin.Standoutlist')->middleware('App\Http\Middleware\checkPermission:STANDOUT_FEATURE_LIST');
		Route::get('/standout-list/status/{id}/{value}', 'StandoutController@status')->middleware('App\Http\Middleware\checkPermission:STANDOUT_FEATURE_CHANGE_STATUS');
		Route::get('/standout-list/delete/{id}', 'StandoutController@delete');
		Route::get('/standout-list/add', 'StandoutController@add')->name('admin.standout.add')->middleware('App\Http\Middleware\checkPermission:STANDOUT_FEATURE_ADD');
		Route::post('/standout-list/save', 'StandoutController@save')->name('admin.standout.save')->middleware('App\Http\Middleware\checkPermission:STANDOUT_FEATURE_ADD');
		Route::get('/standout-list/edit/{id}', 'StandoutController@edit')->middleware('App\Http\Middleware\checkPermission:STANDOUT_FEATURE_EDIT');
		Route::post('/standout-list/update/{id}', 'StandoutController@update')->name('admin.standout.update')->middleware('App\Http\Middleware\checkPermission:STANDOUT_FEATURE_EDIT');


		# Gift manager Routes
		Route::any('/gift-manager-list', 'GiftManagerController@index')->name('admin.GiftManagerlist')->middleware('App\Http\Middleware\checkPermission:GIFT_MANAGEMENT_LIST');
		Route::get('/gift-manager-list/status/{id}/{value}', 'GiftManagerController@status')->middleware('App\Http\Middleware\checkPermission:GIFT_MANAGEMENT_CHANGE_STATUS');
		Route::get('/gift-manager-list/delete/{id}', 'GiftManagerController@delete')->middleware('App\Http\Middleware\checkPermission:GIFT_MANAGEMENT_DELETE');
		Route::get('/gift-manager-list/add', 'GiftManagerController@add')->name('admin.GiftManager.add')->middleware('App\Http\Middleware\checkPermission:GIFT_MANAGEMENT_ADD');
		Route::post('/gift-manager-list/save', 'GiftManagerController@save')->name('admin.GiftManager.save')->middleware('App\Http\Middleware\checkPermission:GIFT_MANAGEMENT_ADD');
		Route::get('/gift-manager-list/edit/{id}', 'GiftManagerController@edit')->middleware('App\Http\Middleware\checkPermission:GIFT_MANAGEMENT_EDIT');
		Route::post('/gift-manager-list/update/{id}', 'GiftManagerController@update')->name('admin.GiftManager.update')->middleware('App\Http\Middleware\checkPermission:GIFT_MANAGEMENT_EDIT');
		Route::get('/gift-manager-list/{id}', 'GiftManagerController@view')->name('admin.GiftManager.view')->middleware('App\Http\Middleware\checkPermission:GIFT_MANAGEMENT_VIEW');
		Route::get('/gift-purchase-list', 'GiftManagerController@purchase_list')->name('admin.GiftManager.purchaselist')->middleware('App\Http\Middleware\checkPermission:GIFT_MANAGEMENT_PURCHASE_LIST');

		#Coin manager Routes
		Route::any('/coin-manager-list', 'CoinManagerController@index')->name('admin.CoinManagerlist')->middleware('App\Http\Middleware\checkPermission:COIN_MANAGEMENT_LIST');
		Route::get('/coin-manager-list/status/{id}/{value}', 'CoinManagerController@status')->middleware('App\Http\Middleware\checkPermission:COIN_MANAGEMENT_CHANGE_STATUS');
		Route::get('/coin-manager-list/delete/{id}', 'CoinManagerController@delete')->middleware('App\Http\Middleware\checkPermission:COIN_MANAGEMENT_DELETE');
		Route::get('/coin-manager-list/add', 'CoinManagerController@add')->name('admin.CoinManager.add')->middleware('App\Http\Middleware\checkPermission:COIN_MANAGEMENT_ADD');
		Route::post('/coin-manager-list/save', 'CoinManagerController@save')->name('admin.CoinManager.save')->middleware('App\Http\Middleware\checkPermission:COIN_MANAGEMENT_ADD');
		Route::get('/coin-manager-list/edit/{id}', 'CoinManagerController@edit')->middleware('App\Http\Middleware\checkPermission:COIN_MANAGEMENT_EDIT');
		Route::post('/coin-manager-list/update/{id}', 'CoinManagerController@update')->name('admin.CoinManager.update')->middleware('App\Http\Middleware\checkPermission:COIN_MANAGEMENT_EDIT');
		Route::get('/coin-purchase-list', 'CoinManagerController@purchase_list')->name('admin.CoinManager.purchaselist')->middleware('App\Http\Middleware\checkPermission:COIN_MANAGEMENT_PURCHASE_LIST');
		Route::get('/coin-manager-list/{id}', 'CoinManagerController@view')->name('admin.CoinManager.view')->middleware('App\Http\Middleware\checkPermission:COIN_MANAGEMENT_VIEW');


		#Report manager Routes
		Route::any('/report-manager-list', 'ReportManagerController@index')->name('admin.ReportManagerlist')->middleware('App\Http\Middleware\checkPermission:REPORT_MANAGEMENT_LIST');
		Route::get('/report-manager-view/{id}', 'ReportManagerController@view')->name('admin.ReportManager.view')->middleware('App\Http\Middleware\checkPermission:REPORT_MANAGEMENT_VIEW');
		Route::get('/report-manager-list/status/{id}/{value}', 'ReportManagerController@status')->middleware('App\Http\Middleware\checkPermission:REPORT_MANAGEMENT_CHANGE_STATUS');



		## Country Routes
		Route::any('/support-list', 'SupportController@index')->name('admin.Supportlist')->middleware('App\Http\Middleware\checkPermission:SUPPORT_MANAGEMENT_LIST');
		Route::any('/support-list/get/{id}', 'SupportController@get')->name('admin.Supportget')->middleware('App\Http\Middleware\checkPermission:SUPPORT_MANAGEMENT_LIST');
		Route::post('/support-list/update/{id}', 'SupportController@update')->name('admin.support.update')->middleware('App\Http\Middleware\checkPermission:SUPPORT_MANAGEMENT_REPLY');
		Route::get('/support-list/{id}/history', 'SupportController@showHistory')->name('admin.support.history');
		## User Routes
		Route::any('/user-list', 'UserController@listUsers')->name('admin.listUsers')->middleware('App\Http\Middleware\checkPermission:USER_LIST');
		Route::post('/users/keyword_search', 'UserController@keyword_search')->name('admin.keyword_search')->middleware('App\Http\Middleware\checkPermission:USER_LIST');
		Route::get('/users/status/{id}/{value}', 'UserController@status')->middleware('App\Http\Middleware\checkPermission:USER_CHANGE_STATUS');
		Route::get('/users/delete/{id}', 'UserController@delete');
		Route::get('/users/add', 'UserController@addUser')->name('admin.user_add');
		Route::post('/users/saveUser', 'UserController@saveUser')->name('admin.saveUser');
		Route::get('/users/edit/{id}', 'UserController@editUser');
		Route::post('/users/updateUser/{id}', 'UserController@updateUser')->name('admin.updateUser');
		Route::get('/users/view-user/{id}', 'UserController@viewUser');
       Route::get('/users/export-excel', 'UserController@exportExcel')->name('admin.users.exportExcel')->middleware('App\\Http\\Middleware\\checkPermission:USER_LIST');
		Route::any('/coach-list', 'UserController@listcoaches')->name('admin.listcoaches');
		Route::get('/coaches/view-coach/{id}', 'UserController@viewCoach');
		// Route::get('/coaches/status/{id}/{value}', 'UserController@coachstatus');
		// Change to accept reason for rejection
		Route::match(['get', 'post'], '/coaches/status/{id}/{value}', 'UserController@coachstatus')->name('admin.coachstatus');


		## Sub-Admin Routes
		Route::any('/sub-admin-list', 'UserController@listSubadmin')->name('admin.listSubadmin')->middleware('App\Http\Middleware\checkPermission:SUB_ADMIN_LIST');
		Route::get('/sub-admin/delete/{id}', 'UserController@delete');
		Route::get('/sub-admin-list/add', 'UserController@addSubadmin')->name('admin.Subadmin_add')->middleware('App\Http\Middleware\checkPermission:SUB_ADMIN_ADD');
		Route::post('/sub-admin/saveUser', 'UserController@saveSubadmin')->name('admin.saveSubadmin')->middleware('App\Http\Middleware\checkPermission:SUB_ADMIN_ADD');
		Route::get('/sub-admin-list/edit/{id}', 'UserController@editSubadmin')->middleware('App\Http\Middleware\checkPermission:SUB_ADMIN_EDIT');
		Route::post('/sub-admin/updateUser/{id}', 'UserController@updateSubadmin')->name('admin.updateSubadmin')->middleware('App\Http\Middleware\checkPermission:SUB_ADMIN_EDIT');
		Route::get('/sub-admin/view-user/{id}', 'UserController@viewSubadmin')->middleware('App\Http\Middleware\checkPermission:SUB_ADMIN_CHANGE_STATUS');




		##Notification
		Route::get('/push-notification', 'UserController@pushNotification')->name('admin.PushNotification')->middleware('App\Http\Middleware\checkPermission:NOTIFICATION_SEND');
		Route::get('/list-notification', 'UserController@ListNotification')->name('admin.ListNotification')->middleware('App\Http\Middleware\checkPermission:NOTIFICATION_LIST');
		Route::get('/list-notification/delete/{id}', 'UserController@NotificationDelete')->middleware('App\Http\Middleware\checkPermission:NOTIFICATION_DELETE');
		Route::post('/send-notification', 'UserController@SendNotification')->name('admin.SendNotification')->middleware('App\Http\Middleware\checkPermission:NOTIFICATION_SEND');
		Route::post('/list-notification/bulk-delete', 'UserController@bulkDelete')->name('admin.bulkDeleteNotification');

		##dropdown Routes
		Route::any('/dropdown/add/{name}', 'DropdownController@add');
		Route::any('/dropdown/index/{name}', 'DropdownController@index')->name('dropdown_index');
		Route::any('/dropdown/edit/{id}/{name}', 'DropdownController@edit');
		Route::any('/dropdown/status/{id}/{name}/{value}', 'DropdownController@status');
		Route::any('/dropdown/delete/{id}/{name}', 'DropdownController@delete');
		Route::get('/dropdown/export/{name}', 'DropdownController@exportExcel')->name('dropdown_exportExcel');

		Route::any('/dropdown/interestList', 'DropdownController@interestList')->name('interestList')->middleware('App\Http\Middleware\checkPermission:INTEREST_LIST');
		Route::any('/dropdown/interestAdd/', 'DropdownController@interestAdd')->middleware('App\Http\Middleware\checkPermission:INTEREST_ADD');
		Route::any('/dropdown/interestEdit/{id}', 'DropdownController@interestEdit')->middleware('App\Http\Middleware\checkPermission:INTEREST_EDIT');
		Route::any('/dropdown/interestStatus/{id}/{value}', 'DropdownController@interestStatus')->middleware('App\Http\Middleware\checkPermission:INTEREST_CHANGE_STATUS');
		Route::any('/dropdown/interestDelete/{id}', 'DropdownController@interestDelete');

		##payments Routes
		Route::any('/payments', 'PaymentsController@listPayments')->name('Payments.index')->middleware('App\Http\Middleware\checkPermission:PAYMENT_MANAGEMENT_LIST');
		Route::get('/payments/view/{id}', 'PaymentsController@viewPayments')->middleware('App\Http\Middleware\checkPermission:PAYMENT_MANAGEMENT_VIEW');
		Route::any('/payments/csv', 'PaymentsController@exportCsv')->name('exportCsv')->middleware('App\Http\Middleware\checkPermission:PAYMENT_MANAGEMENT_DOWNLOAD_CSV');

		##reports Routes
		Route::any('/reports', 'ReportsController@listReports')->name('Reports.index');
		Route::get('/reports/view/{id}', 'ReportsController@viewReport');
		Route::get('/reports/delete/{id}', 'ReportsController@deleteReport');

		##subscription Routes
		Route::any('/subscription-plans', array('as' => 'SubscriptionPlan.index', 'uses' => 'SubscriptionPlanController@listSubscriptions'))->middleware('App\Http\Middleware\checkPermission:SUBSCRIPTION_MANAGEMENT_LIST');
		Route::get('/subscription-plans/view/{id}', 'SubscriptionPlanController@viewSubscription')->middleware('App\Http\Middleware\checkPermission:SUBSCRIPTION_MANAGEMENT_VIEW');
		Route::get('subscription-plans/add-subscription', 'SubscriptionPlanController@addSubscription')->name('admin.SubscriptionPlan.add')->middleware('App\Http\Middleware\checkPermission:SUBSCRIPTION_MANAGEMENT_ADD');
		Route::post('subscription-plans/add-subscription', 'SubscriptionPlanController@saveSubscription')->name('admin.SubscriptionPlan.save')->middleware('App\Http\Middleware\checkPermission:SUBSCRIPTION_MANAGEMENT_ADD');
		Route::get('subscription-plans/edit-subscription/{id}', 'SubscriptionPlanController@editSubscription')->middleware('App\Http\Middleware\checkPermission:SUBSCRIPTION_MANAGEMENT_EDIT');
		Route::post('/subscription-plans/update-subscription/{id}', 'SubscriptionPlanController@updateSubscription')->name('admin.SubscriptionPlan.updateSubscription')->middleware('App\Http\Middleware\checkPermission:SUBSCRIPTION_MANAGEMENT_EDIT');
		Route::get('subscription-plans/update-status/{id}/{status}', 'SubscriptionPlanController@updateSubscriptionStatus')->middleware('App\Http\Middleware\checkPermission:SUBSCRIPTION_MANAGEMENT_CHANGE_STATUS');

		##EmailtemplateController Routes
		Route::get('/email-manager', 'EmailtemplateController@listTemplate')->name('EmailTemplate.index')->middleware('App\Http\Middleware\checkPermission:EMAIL_TEMPLATE_MANGER_LIST');
		Route::get('/email-manager/add-template', 'EmailtemplateController@addTemplate')->name('EmailTemplate.add');
		Route::post('/email-manager/add-template', 'EmailtemplateController@saveTemplate')->name('EmailTemplate.add');
		Route::get('/email-manager/edit-template/{id}', 'EmailtemplateController@editTemplate')->name('EmailTemplate.edit')->middleware('App\Http\Middleware\checkPermission:EMAIL_TEMPLATE_MANGER_EDIT');
		Route::post('/email-manager/edit-template/{id}', 'EmailtemplateController@updateTemplate')->name('EmailTemplate.edit')->middleware('App\Http\Middleware\checkPermission:EMAIL_TEMPLATE_MANGER_EDIT');
		Route::post('/email-manager/get-constant', 'EmailtemplateController@getConstant');

		## CMS Manager Routes
		Route::get('/cms-manager', 'CmspagesController@listCms')->name('Cms.index')->middleware('App\Http\Middleware\checkPermission:CMS_MANGER_LIST');
		Route::get('cms-manager/edit-cms/{id}', 'CmspagesController@editCms')->middleware('App\Http\Middleware\checkPermission:CMS_MANGER_EDIT');
		Route::post('cms-manager/edit-cms/{id}', 'CmspagesController@updateCms')->middleware('App\Http\Middleware\checkPermission:CMS_MANGER_EDIT');
		Route::get('cms-manager/update-status/{id}/{status}', 'CmspagesController@updateCmsStatus')->middleware('App\Http\Middleware\checkPermission:CMS_MANGER_EDIT');

		## global settings
		Route::get('/settings', 'SettingController@index')->name('Settings.index')->middleware('App\Http\Middleware\checkPermission:SETTING_MANAGEMENT_LIST');
		Route::post('/settings/save', 'SettingController@save')->name('Settings.save')->middleware('App\Http\Middleware\checkPermission:SETTING_MANAGEMENT_EDIT');

        ## Faq Manager Routes
		Route::any('/faq-list',  'FaqController@index')->name('admin.faq.index')->middleware('App\Http\Middleware\checkPermission:FAQ_LIST');
		Route::get('/faq-list/status/{id}/{value}',  'FaqController@status')->middleware('App\Http\Middleware\checkPermission:FAQ_CHANGE_STATUS');
		Route::get('/faq-list/add',  'FaqController@add')->name('admin.faq.add')->middleware('App\Http\Middleware\checkPermission:FAQ_ADD');
		Route::post('/faq-list/save',  'FaqController@save')->name('admin.faq.save')->middleware('App\Http\Middleware\checkPermission:FAQ_ADD');
		Route::get('/faq-list/edit/{id}',  'FaqController@edit')->name('admin.faq.edit')->middleware('App\Http\Middleware\checkPermission:FAQ_EDIT');
		Route::post('/faq-list/update/{id}',  'FaqController@update')->name('admin.faq.update')->middleware('App\Http\Middleware\checkPermission:FAQ_EDIT');

		// Coach Subscriptions List
        Route::get('/coach-subscriptions', 'UserController@coachSubscriptions')->name('admin.coachSubscriptions')->middleware('App\\Http\\Middleware\\checkPermission:COACH_SUBSCRIPTION_LIST');

	});
});
