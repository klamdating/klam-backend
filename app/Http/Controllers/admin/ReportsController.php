<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Report;

use Illuminate\Support\Facades\Request as Input;

use Illuminate\Http\Request;
use Response,Hash,DB,App,Config,Validator,Session,Redirect,URL,Auth,File;

class ReportsController extends Controller
{
	public function __construct(){

        $this->middleware('auth:admin');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
    }

    public function listReports(Request $request){
        $DB                     =   Report::query();
        $DB                     =  $DB->select('reports.*', DB::raw('(select full_name from users where from_id=users.id) as from_name'), DB::raw('(select full_name from users where to_id=users.id) as to_name'));
        $searchVariable         =   array();
        $inputGet               =   Input::all();
        $sort_by_data           =   Input::get("sortBy");
        /* seacrching on the basis of username and email */
        if ((Input::all()) ||isset($inputGet['display']) || isset($inputGet['page']) ) {
            $searchData         =   Input::all();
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

            unset($searchData['start_from']);
            unset($searchData['start_to']);
            foreach($searchData as $fieldName => $fieldValue){
                if(!empty($fieldValue)){
                   $DB->orWhereRaw("(select full_name from users where users.id=from_id) like ? ", '%'.$fieldValue.'%');
                   $DB->orWhereRaw("(select full_name from users where users.id=to_id) like ? ", '%'.$fieldValue.'%');
                    
                    }
                $searchVariable =   array_merge($searchVariable,array($fieldName => $fieldValue));
                }
        }
        $sortBy                 =   (Input::get('sortBy')) ? Input::get('sortBy') : 'updated_at';
        $order                  =   (Input::get('order')) ? Input::get('order')   : 'DESC';

        $result =   $DB->orderBy($sortBy,$order)
                        ->paginate($this->paginate);
        $complete_string        =   Input::query();
        unset($complete_string["sortBy"]);
        unset($complete_string["order"]);
        $query_string           =   http_build_query($complete_string);
        $result->appends(Input::all())->render();

            return  View('admin.reports.listReport', compact('result' ,'searchVariable','sortBy','order','query_string','sort_by_data'));
    }// end listReports

    public function delete($Id){
        DB::table('users')->where('id',$Id)->update(['is_deleted'=>1,'updated_at'=>date('Y-m-d h:i:s')]);
        return redirect()->route('admin.listUsers')
                ->with('success' , 'User has been deleted successfully.');
    }

    public function viewReport($id){
        $data = User::find($id);
        $religions = DB::table('religions')->where('id',$data->religions)->value('name');
        $body_types = DB::table('body_types')->where('id',$data->body_types)->value('name');
        $looking_for = DB::table('looking_for')->where('id',$data->looking_for)->value('name');
        $drinking = DB::table('drinking')->where('id',$data->looking_for)->value('name');
        return  View('admin.user.view',compact('data','religions','body_types','looking_for','drinking'));
    }

}
