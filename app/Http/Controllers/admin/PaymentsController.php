<?php
namespace App\Http\Controllers\admin;

use App\Http\Controllers\BaseController;
use App\Models\User;
use App\Models\Payments;

use Maatwebsite\Excel\Facades\Excel;

use Illuminate\Support\Facades\Request as Input; 




use Auth,Blade,Config,Cache,Cookie,DB,File,Hash,Redirect,Request,Response,Session,URL,View,Validator;

/**
* Cms Controller
* Add your methods in the class below
* This file will render views from views/Cms
*/
class PaymentsController extends BaseController {
/**
* Function for display all cms page
*
* @param null
*
* @return view page. 
*/

	public function __construct(){
        $this->middleware('auth:admin');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
    }

	public function listPayments(){	 
		$DB							=	Payments::query();
		$searchVariable				=	array(); 
		$inputGet					=	Input::all();

		$subscriptionPlans = DB::table('subscription_plans')->where('status',1)->pluck('plan_name','id')->all();

		if((Input::all() ) || isset($inputGet['page']) ){
			$searchData				=	Input::all();
			unset($searchData['display']);
			unset($searchData['_token']);
			if(isset($searchData['order'])){
				unset($searchData['order']);
			}
			if(isset($searchData['sortBy'])){
				unset($searchData['sortBy']);
			}
			if(isset($searchData['page'])){
				unset($searchData['page']);
			}
			foreach($searchData as $fieldName => $fieldValue){
				if(!empty($fieldValue)){
					$DB->where("$fieldName",'like','%'.$fieldValue.'%');
					$searchVariable	=	array_merge($searchVariable,array($fieldName => $fieldValue));
				}
			}
		}
		$sortBy 					= 	(Input::get('sortBy')) ? Input::get('sortBy') : 'updated_at';
	    $order  					= 	(Input::get('order')) ? Input::get('order')   : 'DESC';
		$result 					= 	$DB->orderBy($sortBy, $order)->paginate($this->paginate);
		$complete_string			=	Input::query();
		unset($complete_string["sortBy"]);
		unset($complete_string["order"]);
		$query_string				=	http_build_query($complete_string);
		$result->appends(Input::all())->render();

		return  View::make('admin.Payments.index',compact('result','searchVariable','sortBy','order','query_string','subscriptionPlans'));
	}

	/**
	* Function for display user detail
	*
	* @param $userId 	as id of user
	*
	* @return view page. 
	*/
	public function viewPayments($id = null){
		$payments	=	Payments::where('id', $id)->first();
		if(empty($payments)) {
			return Redirect::to('admin/payments');
		}

		// $total_withdrawl = UserWalets::where('user_id', $userDetails->id)->where('transaction_type', 4)->where('status', 2)->sum('amount');
	  
		return View::make('admin.Payments.view', compact('payments'));
	} // end viewUser()

	public function exportCsv(){
		$request = Input::all(); 
		return Excel::download(new Payments($request),'payment.xlsx');
	}


}