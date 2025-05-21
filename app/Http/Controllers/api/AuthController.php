<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UsersOtp;
use Illuminate\Http\Request;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use stdClass;
use Twilio\Rest\Client;
use App\Helper2\Helper2;

class AuthController extends Controller
{
    protected $data;
    protected $msg;
    protected $status;
    protected $currentDatetime;
    protected $countryFlagUrl;

    public function __construct(Request $request)
    {
        $this->data            = new stdClass();
        $this->msg             = __("messages.errorRequest");
        $this->status          = 405;
        $this->currentDatetime = now();
        $this->countryFlagUrl  = "https://country-code-au6g.vercel.app/";
    }

    private function sendSms(string $phoneNumber, string $otp): bool
    {
        $sms = $otp . " is your Secret One Time Password (OTP). Do not share it with anyone.";
        $to = "+" . preg_replace('/[^0-9+]/', '', $phoneNumber);
        $client = new Client(env('TWILIO_SID'), env('TWILIO_AUTH_TOKEN'));

        try {
            $client->messages->create($to, [
                'from' => env('TWILIO_PHONE_NUMBER'),
                'body' => $sms
            ]);
        } catch (\Exception $e) {
            if ($e->getCode() === 21211) {
                $this->status = 422;
                $this->msg = 'Mobile Number is not valid.';
                return false;
            }
        }

        return true;
    }

    public function sendOtpForLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone_number' => 'required|numeric',
            'country_code' => 'required'
        ]);

        if ($validator->fails()) {
            $this->msg = $validator->errors()->first();
            $this->status = 201;
            return response()->json(['status' => $this->status, 'msg' => $this->msg, 'data' => $this->data]);
        }

        $phone = $request->country_code . "-" . $request->phone_number;
        $user = User::where('phone_number', $phone)->first();

        if (!$user) {
            return response()->json(['status' => 201, 'msg' => __('Please register your account.'), 'data' => $this->data]);
        }

        if (in_array($user->status, [0, 3])) {
            return response()->json(['status' => 201, 'msg' => __('messages.deactiveAccount'), 'data' => $this->data]);
        }

        $otp = 1234; // replace with newOtp(); in production

        $phoneNumberKey = $request->country_code . $request->phone_number;
        $otpRecord = UsersOtp::updateOrCreate(
            ['phone_number' => $phoneNumberKey],
            ['otp' => $otp, 'expired_at' => time() + 300]
        );

        $this->sendSms($phoneNumberKey, $otp);

        $this->status = 200;
        $this->msg = __('messages.otp_send');
        $this->data->otp = $otp;

        return response()->json(['status' => $this->status, 'msg' => $this->msg, 'data' => $this->data]);
    }

    public function sendOtpForReg(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone_number' => 'required|numeric',
            'country_code' => 'required'
        ]);

        if ($validator->fails()) {
            $this->msg = $validator->errors()->first();
            $this->status = 201;
            return response()->json(['status' => $this->status, 'msg' => $this->msg, 'data' => $this->data]);
        }

        $phone = $request->country_code . "-" . $request->phone_number;
        $user = User::where('phone_number', $phone)->first();

        if ($user) {
            return response()->json(['status' => 201, 'msg' => __('Your Number is already registered.'), 'data' => $this->data]);
        }

        $otp = 1234; // replace with newOtp(); in production

        $phoneNumberKey = $request->country_code . $request->phone_number;
        $otpRecord = UsersOtp::updateOrCreate(
            ['phone_number' => $phoneNumberKey],
            ['otp' => $otp, 'expired_at' => time() + 300]
        );

        $this->sendSms($phoneNumberKey, $otp);

        $this->status = 200;
        $this->msg = __('messages.otp_send');
        $this->data->otp = $otp;

        return response()->json(['status' => $this->status, 'msg' => $this->msg, 'data' => $this->data]);
    }

    public function getAccessToken(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'token' => 'required'
            ]);

            if ($validator->fails()) {
                $this->msg = $validator->errors()->first();
                $this->status = 201;
                return response()->json(['status' => $this->status, 'msg' => $this->msg, 'data' => $this->data]);
            }

            $key = env("JWT_SECRET");
            $decoded = JWT::decode($request->token, new Key($key, 'HS256'));

            $payload = [
                "iss" => env("APP_URL"),
                "iat" => time(),
                "exp" => time() + 7200,
                "nbf" => time() - 3600,
                "jti" => time(),
                "sub" => $decoded->sub,
                "prv" => ""
            ];

            $token = JWT::encode($payload, $key, 'HS256');

            User::where('id', $decoded->sub)->update(['auth_token' => $token]);

            $this->status = 200;
            $this->msg = 'success';
            $this->data = ['token' => $token];

            return response()->json(['status' => $this->status, 'msg' => $this->msg, 'data' => $this->data]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 201, 'msg' => $e->getMessage(), 'data' => $this->data]);
        }
    }

    public function signIn(Request $request)
    {
        checkLocale($request->lang ?? 'en');

        $validator = Validator::make($request->all(), [
            'otp'          => 'required|digits:4',
            'phone_number' => 'required|numeric',
            'country_code' => 'required'
        ], [
            'phone_number.required' => __('messages.mobileRequired'),
            'phone_number.numeric'  => __('messages.mobileNumeric'),
            'phone_number.unique'   => __('messages.mobileUnique')
        ]);

        if ($validator->fails()) {
            $this->msg = $validator->errors()->first();
            $this->status = 201;
            return response()->json(['status' => $this->status, 'msg' => $this->msg, 'data' => $this->data]);
        }

        $phoneNumberKey = $request->country_code . $request->phone_number;
        $checkOtp = UsersOtp::where('phone_number', $phoneNumberKey)
            ->where('otp', $request->otp)
            ->where('expired_at', '>=', time())
            ->first();

        if ($checkOtp) {
            $user = User::where('phone_number', $request->country_code . '-' . $request->phone_number)->first();

            if (!$user) {
                $this->msg = __('User not found.');
                $this->status = 201;
            } else {
                $this->status = 200;
                $this->msg = __('Login successful');
                $this->data = $user;
            }
        } else {
            $this->status = 201;
            $this->msg = __('Invalid OTP. Please try again.');
        }

        return response()->json(['status' => $this->status, 'msg' => $this->msg, 'data' => $this->data]);
    }
}
