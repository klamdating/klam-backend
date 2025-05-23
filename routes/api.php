<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::group(['middleware' => ['log']], function () {

	Route::middleware('auth:api')->get('/user', function (Request $request) {
		return $request->user();
	});



	Route::post('/getAccessToken', 'api\AuthController@getAccessToken')->name('getAccessToken');
	Route::post('/sendOtpForReg', 'api\AuthController@sendOtpForReg')->name('sendOtpForReg');
	Route::post('/mobileRegistration', 'api\AuthController@mobileRegistration')->name('mobileRegistration');

	Route::any('/userInit', 'api\UserController@userInit')->name('userInit');
	Route::any('/getCountryList', 'api\UserController@getCountryList')->name('getCountryList');

	Route::any('/getCmsPage/{slug}', 'api\CmsController@getCmsPage')->name('getCmsPage');

	Route::post('/sendOtpForLogin', 'api\AuthController@sendOtpForLogin')->name('sendOtpForLogin');
	Route::post('/apiLogin', 'api\AuthController@signIn')->name('apiLogin');
	Route::post('/socialLogin', 'api\AuthController@socialLogin')->name('socialLogin');

	// ======== jwt middleware ==========
	Route::group(['middleware' => ['jwt.verify']], function(){
		Route::get('/test', function() {
			echo "<h2>Test</h2>";
		});

		//User Profile

		Route::get('/coinListing', 'api\UserController@coinListing')->name('coinListing');
		Route::post('/questionListing', 'api\UserController@questionListing')->name('questionListing');
		Route::get('/receivedGiftListing', 'api\UserController@receivedGiftListing')->name('receivedGiftListing');
		Route::get('/giftListing', 'api\UserController@giftListing')->name('giftListing');
		Route::get('/getMe', 'api\UserController@getMe')->name('getMe');
        Route::get('/getIds', 'api\UserController@getIds')->name('getIds');
		Route::post('/reactUser', 'api\UserController@reactUser')->name('reactUser');
		Route::post('/sendMobileRequest', 'api\UserController@sendMobileRequest')->name('sendMobileRequest');
		Route::post('/shareMobileRequest', 'api\UserController@shareMobileRequest')->name('shareMobileRequest');
		Route::post('/shareFeedback', 'api\UserController@shareFeedback')->name('shareFeedback');
		Route::post('/personalQuestion', 'api\UserController@personalQuestion')->name('personalQuestion');
		Route::post('/verifyPhoto', 'api\UserController@verifyPhoto')->name('verifyPhoto');
		Route::post('/reportUser', 'api\UserController@reportUser')->name('reportUser');
		Route::post('/purchaseCoin', 'api\UserController@purchaseCoin')->name('purchaseCoin');

		Route::post('/completeProfile', 'api\UserController@completeProfile')->name('completeProfile');

		Route::post('/uploadPhoto', 'api\UserController@uploadPhoto')->name('uploadPhoto');
		Route::post('/uploadAudio', 'api\UserController@uploadAudio')->name('uploadAudio');
		Route::post('/photoDelete', 'api\UserController@photoDelete')->name('photoDelete');
		Route::post('/makeProfilePic', 'api\UserController@makeProfilePic')->name('makeProfilePic');

		Route::post('/apiSingOut', 'api\UserController@signOut')->name('apiSingOut');
		Route::post('/deleteUser','api\UserController@deleteUser')->name('deleteUser');

		//matches
		Route::post('/explore', 'api\UserController@explore')->name('explore');
		Route::post('/isBlock', 'api\UserController@isBlock')->name('isBlock');
		Route::post('/getInvitationId', 'api\UserController@getInvitationId')->name('getInvitationId');

		Route::post('/viewUserProfile', 'api\UserController@viewUserProfile')->name('viewUserProfile');

        Route::post('/viewUserProfileDay', 'api\UserController@viewUserProfileDay')->name('viewUserProfileDay');

		//subscription
		Route::get('/subscription', 'api\UserController@subscription')->name('subscription');
		Route::post('/buyPlan', 'api\UserController@buyPlan')->name('buyPlan');

        Route::post('/unMatch', 'api\UserController@unMatch')->name('unMatch');

        Route::get('/getStreakData', 'api\UserController@getStreakData')->name('getStreakData');
        Route::post('/collectStreakAward', 'api\UserController@collectStreakAward')->name('collectStreakAward');
        Route::get('/startNewStreak', 'api\UserController@startNewStreak')->name('startNewStreak');
        Route::get('/getRewards', 'api\UserController@getRewards')->name('getRewards');


		Route::post('/sendGift', 'api\UserController@sendGift')->name('sendGift');
		Route::post('/sendNotification', 'api\UserController@sendNotification')->name('sendNotification');
		Route::post('/updateNotificationSetting',
		 'api\UserController@updateNotificationSetting')->name('updateNotificationSetting');
		Route::post('/deleteNotification', 'api\UserController@deleteNotification')->name('deleteNotification');
		Route::get('/notificationList', 'api\UserController@notificationList')->name('notificationList');
		Route::post('/contactUs', 'api\UserController@contactUs')->name('contactUs');

	});

});

