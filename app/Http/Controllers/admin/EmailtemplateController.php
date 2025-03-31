<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\User;
use App\Models\EmailTemplate;
use App\Models\EmailType;

use Response, Hash, DB, App, Config, Validator, Session, Redirect, URL, Auth, File;


class EmailtemplateController extends Controller
{

	public function __construct()
	{
		$this->middleware('auth:admin');
	}

	public function listTemplate(Request $request)
	{
		$paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
		$DB                 =   EmailTemplate::query();
		$searchVariable     =   array();
		$inputGet           =   $request->all();
		if (isset($request->name) || isset($request->display) || isset($request->page)) {
			$searchData         =   (array) $inputGet;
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

			foreach ($searchData as $fieldName => $fieldValue) {
				if (!empty($fieldValue)) {
					$DB->where("$fieldName", 'like', '%' . $fieldValue . '%');
					$searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
				}
			}
		}
		$sortBy = ($request->sortBy) ? $request->sortBy : 'updated_at';
		$order  = ($request->order) ? $request->order  : 'DESC';
		$result = $DB->orderBy($sortBy, $order)->paginate($paginate);
		$complete_string        =   ''; //Input::query();
		// unset($complete_string["sortBy"]);
		// unset($complete_string["order"]);
		//$query_string           =   http_build_query($complete_string);
		//$result->appends(Input::all())->render();
		$query_string = '';
		return  view("admin.emailtemplates.index", compact('result', 'searchVariable', 'sortBy', 'order', 'query_string'));
	}

	public function addTemplate()
	{
		$email_type	=	EmailType::pluck('type', 'type')->all();
		return  view('admin.emailtemplates.add', compact('email_type'));
	}

	public function saveTemplate()
	{
		$validator = Validator::make(
			Input::all(),
			array(
				'name' 			=> 'required',
				'subject' 		=> 'required',
				'email_type' 	=> 'required',
				'constants' 	=> 'required',
				'email_body' 	=> 'required'
			)
		);
		if ($validator->fails()) {
			return redirect()->back()
				->withErrors($validator)->withInput();
		} else {

			$emailTemplate 		 	 	= new EmailTemplate;
			$emailTemplate->name 	 	= Input::get('name');
			$emailTemplate->subject 	= Input::get('subject');
			$emailTemplate->email_type 	= Input::get('email_type');
			$emailTemplate->email_body 	= Input::get('email_body');
			$emailTemplate->save();

			return redirect()->route('EmailTemplate.index')
				->with('success', 'Email template has been added successfully.');
		}
	}

	public function editTemplate($Id)
	{
		$Action_options	=	EmailType::pluck('type', 'type')->all();
		$emailTemplate	=	EmailTemplate::find($Id);

		if (empty($emailTemplate)) {
			return redirect()->route('EmailTemplate.index')
				->with('error', 'Invaild attempt.');
		}
		return  view('admin.emailtemplates.edit', compact('Action_options', 'emailTemplate'));
	}

	public function updateTemplate($Id, Request $request)
	{
		$validator = Validator::make(
			$request->all(),
			array(
				'name' 			=> 'required|max:30|min:2',
				'subject' 		=> 'required|max:30|min:2',
				//	'email_type' 	=> 'required|max:30|min:2',
				'email_body' 	=> 'required'
			)
		);
		if ($validator->fails()) {
			return redirect()->back()
				->withErrors($validator)->withInput();
		} else {
			$emailTemplate 		 	 	= EmailTemplate::find($Id);
			$emailTemplate->name 	 	= $request->name;
			$emailTemplate->subject 	= $request->subject;
			//	$emailTemplate->email_type 	= $request->email_type;
			$emailTemplate->email_body 	= $request->email_body;
			$emailTemplate->updated_at  = date("Y-m-d h:i:s");
			$emailTemplate->save();
			return redirect()->route('EmailTemplate.index')
				->with('success', 'Email template has been updated successfully.');
		}
	}
}
