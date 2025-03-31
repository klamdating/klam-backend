<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Cms;
// use App\Models\CmsDescription;

use Illuminate\Support\Facades\Request as Input;

use Response, Hash, DB, App, Config, Validator, Session, Redirect, URL, Auth, File;


class CmspagesController extends Controller
{
	public function __construct()
	{
		$this->middleware('auth:admin');
	}

	public function listCms(Request $request)
	{
		$paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
		$DB							=	Cms::query();
		$searchVariable				=	array();
		$inputGet					=	$request->all();

		if (($request->all()) || isset($inputGet['page'])) {
			$searchData				=	$request->all();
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
				$DB->where("updated_at", '>=', $searchData['from'] . " 00:00:00");
				$DB->where("updated_at", '<=', $searchData['to'] . " 23:59:00");
				$searchVariable =   array_merge($searchVariable, array('from' => $searchData['from']));
				$searchVariable =   array_merge($searchVariable, array('to' => $searchData['to']));
			} else if (isset($searchData['from']) && $searchData['from'] != '') {
				$DB->where("updated_at", '>=', $searchData['from'] . " 00:00:00");
				$searchVariable =   array_merge($searchVariable, array('from' => $searchData['from']));
			} else if (isset($searchData['to']) && $searchData['to'] != '') {
				$DB->where("updated_at", '<=', $searchData['to'] . " 23:59:59");
				$searchVariable =   array_merge($searchVariable, array('to' => $searchData['to']));
			}
			unset($searchData['from']);
			unset($searchData['to']);

			// dump($searchData); die;
			foreach ($searchData as $fieldName => $fieldValue) {
				if (!empty($fieldValue)) {
					// dump($searchData); die;
					$DB->where("$fieldName", 'like', '%' . $fieldValue . '%');
					$searchVariable	=	array_merge($searchVariable, array($fieldName => $fieldValue));
				}
			}
		}
		$sortBy = ($request->sortBy) ? $request->sortBy : 'updated_at';
		$order  = ($request->order) ? $request->order  : 'DESC';
		$result = $DB->orderBy($sortBy, $order)->paginate($paginate);

		$complete_string =   '';
		$query_string    = '';

		return  View('admin.cms.index', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string'));
	}

	public function viewPage($type)
	{
		$data = Cms::where('slug', $type)->first();
		return View('admin.cms.view', compact('data'));
	}

	/**
	 * Function for display page  for edit cms page
	 *
	 * @param $Id ad id of cms page
	 *
	 * @return view page.
	 */
	public function editCms($Id)
	{
		$result				=	Cms::find($Id);
		if (empty($result)) {
			return Redirect::to('admin/cms-manager');
		}
		return  View('admin.cms.edit', compact('result'));
	}
	/**
	 * Function for update cms page
	 *
	 * @param $Id ad id of cms page
	 *
	 * @return redirect page.
	 */
	function updateCms($Id)
	{
		//Input::replace($this->arrayStripTags(Input::all()));
		$this_data				=	Input::all();
		$validator = Validator::make(
			array(
				'name' 				=> Input::get('name'),
				'title' 			=> Input::get('title'),
				'body' 				=> Input::get('body'),
				'meta_title' 		=> Input::get('meta_title'),
				'meta_description'  => Input::get('meta_description'),
				'meta_keywords' 	=> Input::get('meta_keywords'),
			),
			array(
				'name' 				=> 'required|max:30|min:2',
				'title' 			=> 'required|max:30|min:2',
				'body' 				=> 'required',
				'meta_title' 		=> 'required|max:500|min:2',
				'meta_description' 	=> 'required|max:500|min:2',
				'meta_keywords' 	=> 'required|max:500|min:2'
			)
		);

		if ($validator->fails()) {
			return Redirect::to('admin/cms-manager/edit-cms/' . $Id)
				->withErrors($validator)->withInput();
		} else {
			$Cms_response			=	Cms::where('id', $Id)->update(array(
				'name'   	 		=>  Input::get('name'),
				'title' 			=>  Input::get('title'),
				'body' 				=>  Input::get('body'),
				'meta_title' 		=>  Input::get('meta_title'),
				'meta_description' 	=>  Input::get('meta_description'),
				'meta_keywords' 	=>  Input::get('meta_keywords'),
				'updated_at' 		=>  DB::raw('NOW()')
			));
			//Session::flash('flash_notice', trans("Cms page updated successfully"));
			Session::flash('success', trans("Cms page updated successfully"));
			return Redirect::to('admin/cms-manager');
		}
	}
}
