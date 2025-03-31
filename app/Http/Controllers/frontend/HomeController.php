<?php

namespace App\Http\Controllers\frontend;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Like;
use Exception;
use App\Mail\ContactUs;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;
use DB;
use App\Helper2\Helper2;
class HomeController extends Controller
{

    public function index(){
        // $data = DB::table('cms_pages')->where('slug',$slug)->first();
		$pageTitle = 'Agapi Mou';
		return redirect()->route('login');
        return view('frontend.pages.home',compact('pageTitle'));
    }

    public function contactUs(request $request){
		$email= "sourabh.test2018@gmail.com";
		$data = array(
			'first_name' 	=>$request->first_name,
			'last_name'		=>$request->last_name,
			'mobile'		=>$request->mobile,
			'email'			=>$request->email,
			'description'	=>$request->description
		);
		/* catch exception */
		try {
			Mail::to($email)->send(new ContactUs($data));
			return Response()->json(array('status' => 1,
            "message"=>"Thank you for reaching us, we will reply as soon as posible."));
		}catch(Exception $e) {
			echo ('Message: ' .$e->getMessage());
		  	return Response()->json(array('status' => 0, "message"=>"Some error occurred, please try again."));
		}
    }
	public function subExpiryNotification(){
		$expire_date 		= 	date('Y-m-d',strtotime("+ 3days"))." 00:00:00";
        $data =  User::select('*')->where('expiry_notification', 0)
        ->where('role_id', 1)
        ->where('expire_date',$expire_date)->get();

		if(!empty($data)){
		   foreach($data as $row){
				$notification_data = ["user_id" => $row->id, "type" =>"SubscriptionExpireNotification",
                "title" => "Subscription Expire Intimation.",
                "description" => "Your subscription will expire in next 3 days",
                "link_id"=>$row['id']];
				$profileData = User::where('id', $row->id)->first();
				 Helper2::sendPushNotification($profileData, $notification_data);
				
				$affected = DB::table('users')->where(['id'=>$row->id])->update(['expiry_notification' => 1]);
		   }
		}
		echo 200;die;
    }
	public function setSubscriptionExpire(){
		$today		=	date('Y-m-d');
		User::WhereRaw('DATE_FORMAT(expire_date, "%Y-%m-%d") = "'.$today.'"' )->update(['is_verified'=>0,'subscription_plan'=>0,'subscription_plan_name'=>null,'subscription_plan_desc'=>null,'expire_date'=>null]);
		echo 200;die;
    }
    public function removeDislike(){
        $yesterday		=	date('Y-m-d', strtotime(' -1 day'));
		Like::WhereRaw('DATE_FORMAT(updated_at, "%Y-%m-%d") = "'.$yesterday.'"' )->where('action','dislike')->delete();
        echo 200;die;
    }

}
