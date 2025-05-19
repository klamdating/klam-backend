<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\BaseController;
use App\Models\SubscriptionPlans;

// use Illuminate\Support\Facades\Input;

use Illuminate\Support\Facades\Request as Input;
use Illuminate\Http\Request;
use Response, Hash, DB, App, Config, Validator, Session, Redirect, URL, Auth, File, View;

/**
 * Cms Controller
 * Add your methods in the class below
 * This file will render views from views/Cms
 */
class SubscriptionPlanController extends BaseController
{
	/**
	 * Function for display all cms page
	 *
	 * @param null
	 *
	 * @return view page.
	 */

	public function __construct()
	{
		$this->middleware('auth:admin');
		$this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
	}

	public function listSubscriptions(Request $request)
	{
		
		if(Input::get("sortedOrder") && !empty(Input::get("sortedOrder"))){ // it will execute from ajax request when we updated sort order of plan using drag and drop
			$jsonDecode		=	 json_decode(Input::get("sortedOrder"));
			$i = 0;
			foreach($jsonDecode as $row){
				DB::table('subscription_plans')->where(['id'=>$row])->update(['sort_order' => $i]);
				$i++;
			}
			echo 200;die;
		}
			
		
		
		
		
		$DB                     =   SubscriptionPlans::query();
		$searchVariable         =   array();
		$inputGet               =   Input::all();
		$sort_by_data           =   Input::get("sortBy");
		/* seacrching on the basis of username and email */
		if ((Input::all()) || isset($inputGet['display']) || isset($inputGet['page'])) {
			$searchData         =   Input::all();
			unset($searchData['display']);
			unset($searchData['_token']);

			if (isset($searchData['order'])) {
				unset($searchData['order']);
			}
			if (isset($searchData['sortBy'])) {
				unset($searchData['sortBy']);
			}
			if (isset($searchData['page'])) {
				unset($searchData['page']);
			}


			if (isset($searchData['from']) && $searchData['from'] != '' && isset($searchData['to']) && $searchData['to'] != '') {
				$DB->where("created_at", '>=', $searchData['from'] . " 00:00:00");
				$DB->where("created_at", '<=', $searchData['to'] . " 23:59:00");
				$searchVariable =   array_merge($searchVariable, array('from' => $searchData['from']));
				$searchVariable =   array_merge($searchVariable, array('to' => $searchData['to']));
			} else if (isset($searchData['from']) && $searchData['from'] != '') {
				$DB->where("created_at", '>=', $searchData['from'] . " 00:00:00");
				$searchVariable =   array_merge($searchVariable, array('from' => $searchData['from']));
			} else if (isset($searchData['to']) && $searchData['to'] != '') {
				$DB->where("created_at", '<=', $searchData['to'] . " 23:59:59");
				$searchVariable =   array_merge($searchVariable, array('to' => $searchData['to']));
			}
			unset($searchData['from']);
			unset($searchData['to']);
			//print_r($searchData);die;
			foreach ($searchData as $fieldName => $fieldValue) {

				if ($fieldName == 'status' && $fieldValue != '') {
					$DB->where("$fieldName", '=', $fieldValue);
				} elseif (!empty($fieldValue)) {
					$DB->where("$fieldName", 'like', '%' . $fieldValue . '%');
				}
				$searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
			}
		}
		$sortBy = (Input::get('sortBy')) ? Input::get('sortBy') : 'sort_order';
		$order  = (Input::get('order')) ? Input::get('order')   : 'asc';

		$result =   $DB->select('*')
			->orderBy($sortBy, $order)
			->paginate($this->paginate);

		$complete_string        =   Input::query();
		unset($complete_string["sortBy"]);
		unset($complete_string["order"]);
		$query_string           =   http_build_query($complete_string);
		$result->appends(Input::all())->render();
		return  View('admin.SubscriptionPlans.index', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
	}

	/**
	 * Function for display user detail
	 *
	 * @param $userId 	as id of user
	 *
	 * @return view page.
	 */
	public function viewSubscription($id = null)
	{
		$plans	=	SubscriptionPlans::where('id', $id)->first();
		if (empty($plans)) {
			return Redirect::to('admin/subscripion-plans');
		}

		// $total_withdrawl = UserWalets::where('user_id', $userDetails->id)->where('transaction_type', 4)->where('status', 2)->sum('amount');

		return View::make('admin.SubscriptionPlans.view', compact('plans'));
	} // end viewUser()



	/**
	 * Function for add users
	 *
	 * @param null
	 *
	 * @return view page.
	 */
	public function addSubscription($user_role = 0)
	{

		return  View::make('admin.SubscriptionPlans.add');
	}
	/**
	 * Function for save added users
	 *
	 * @param null
	 *
	 * @return view page.
	 */
	public function saveSubscription(Request $request)
	{

		$DB        = new SubscriptionPlans();
		$validator = Validator::make(
			$request->all(),
			array(
				'plan_name' => 'required|max:30|min:2|unique:subscription_plans',
				'price' => 'required|numeric|between:0,100000',
				'validity' => 'required|numeric|digits_between:1,4',
				'description' => 'required',
				'match_profile' => 'required|max:200|min:1',
				'unmatch_profile' => 'required|max:200|min:1',
				'remove_profile' => 'required|max:200|min:1',
				'date_arrange_at_a_time' => 'required|max:200|min:1',
				'reschedule_date' => 'required|max:200|min:1',
				'question_card' => 'required|max:200|min:1',
				'change_location' => 'required|max:200|min:1',

			)

		);

		if ($validator->fails()) {
			$errors = $validator->messages();
			return redirect()->back()
				->withErrors($validator)
				->withInput();
		} else {

			$id = $DB->insertGetId([
				'plan_name'        => $request->plan_name,
				'price'        => $request->price,
				'validity'    => $request->validity,
				'description'        => $request->description,
				'match_profile' => $request->match_profile,
				'unmatch_profile' => $request->unmatch_profile,
				'remove_profile' => $request->remove_profile,
				'date_arrange_at_a_time' => $request->date_arrange_at_a_time,
				'reschedule_date'       => $request->reschedule_date,
				'question_card'       => $request->question_card,	
				'change_location'    => $request->change_location,	

			]);
			if (!$id) {
				DB::rollback();
				Session::flash('error', trans("Something went wrong."));
				return Redirect::back()->withInput();
			}
			Session::flash('success', trans("Subscription has been added successfully"));
			return Redirect::to('admin/subscription-plans/');
		}
	}


	/**
	 * Function for display page for edit user
	 *
	 * @param $userId as id of user
	 *
	 * @return view page.
	 */
	public function editSubscription($id)
	{
		$DB             = new SubscriptionPlans();
		$data = $DB->WHERE('id', $id)->first();
		return  View('admin.SubscriptionPlans.edit', compact('data'));
	}
	/**
	 * Function for update user detail
	 *
	 * @param $userId as id of user
	 *
	 * @return redirect page.
	 */
	public function updateSubscription($id, Request $request)
	{
		//dd($request->all());
		$data      = [];
		$DB        = new SubscriptionPlans();

		$validator = Validator::make(
			$request->all(),
			array(
				'plan_name' => 'required|max:30|min:2|unique:subscription_plans,plan_name,' . $id,
				'price' => 'required|numeric|between:0,100000',
				'validity' => 'required|numeric|digits_between:1,4',
				'description' => 'required',
				'match_profile' => 'required|max:200|min:1',
				'unmatch_profile' => 'required|max:200|min:1',
				'remove_profile' => 'required|max:200|min:1',
				'date_arrange_at_a_time' => 'required|max:200|min:1',
				'reschedule_date' => 'required|max:200|min:1',
				'question_card' => 'required|max:200|min:1',
				'change_location' => 'required|max:200|min:1',
				// 'pid_anrdoid' => 'required|unique:subscription_plans,pid_anrdoid,' . $id,
				// 'pid_ios' => 'required|unique:subscription_plans,pid_ios,' . $id,
				

			)

		);

		if ($validator->fails()) {
			$errors = $validator->messages();
			return redirect()->back()
				->withErrors($validator)
				->withInput();
		} else {
			$data['plan_name'] = $request->plan_name;
			$data['price'] = $request->price;
			$data['validity'] = $request->validity;
			$data['description'] = $request->description;
			$data['match_profile'] = $request->match_profile;
			$data['unmatch_profile'] = $request->unmatch_profile;
			$data['remove_profile'] = $request->remove_profile;
			$data['date_arrange_at_a_time'] = $request->date_arrange_at_a_time;
			$data['reschedule_date']       = $request->reschedule_date;
			$data['question_card']       = $request->question_card;	
			$data['change_location']       = $request->change_location;	
			$update = $DB->where('id', $id)->update($data);

			if (!$update) {
				DB::rollback();
				Session::flash('error', trans("Something went wrong."));
				return Redirect::back()->withInput();
			}
			Session::flash('success', trans("Subscription Plan has been updated successfully"));
			return Redirect::to('admin/subscription-plans/');
		}
	}

	/**
	 * Function for update user status
	 *
	 * @param $userId as id of user
	 * @param $userStatus as status of user
	 *
	 * @return redirect page.
	 */
	public function updateSubscriptionStatus($userId = 0, $userStatus = 0)
	{
		if ($userStatus == 0) {
			$statusMessage	=	trans("Subscription plan deactivated successfully");
		} else {
			$statusMessage	=	trans("Subscription plan activated successfully");
		}

		SubscriptionPlans::where('id', $userId)->update(['status' => $userStatus]);
		Session::flash('flash_notice', $statusMessage);
		return Redirect::back();
	}
}
