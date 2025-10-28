<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Support;
use App\Models\SupportComment;
use Illuminate\Support\Facades\Request as Input;

use Illuminate\Http\Request;
use Response,Hash,DB,App,Config,Validator,Session,Redirect,URL,Auth,File;
use App\Mail\TicketReply;
use Illuminate\Support\Facades\Mail;


class SupportController extends Controller
{
	public function __construct(){

        $this->middleware('auth:admin');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
    }

    public function index(Request $request){
        $DB                     =   Support::query();
        $searchVariable         =   array();
        $inputGet               =   Input::all();
        $sort_by_data           =   Input::get("sortBy");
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


			if(isset($searchData['from']) && $searchData['from'] != '' && isset($searchData['to']) && $searchData['to'] != ''){
				$DB->where("supports.created_at",'>=',$searchData['from']." 00:00:00");
				$DB->where("supports.created_at",'<=',$searchData['to']." 23:59:00");
				$searchVariable =   array_merge($searchVariable,array('from' => $searchData['from']));
				$searchVariable =   array_merge($searchVariable,array('to' => $searchData['to']));
			}else if(isset($searchData['from']) && $searchData['from'] != '' ){
				$DB->where("supports.created_at",'>=',$searchData['from']." 00:00:00");
				$searchVariable =   array_merge($searchVariable,array('from' => $searchData['from']));
			}else if(isset($searchData['to']) && $searchData['to'] != '' ){
				$DB->where("supports.created_at",'<=',$searchData['to']." 23:59:59");
				$searchVariable =   array_merge($searchVariable,array('to' => $searchData['to']));
			}
            unset($searchData['from']);
            unset($searchData['to']);
			//print_r($searchData);die;
            foreach($searchData as $fieldName => $fieldValue){
				if($fieldName == 'status' && $fieldValue != '' ){
					$DB->where("supports.status",'=',$fieldValue);
				}elseif(!empty($fieldValue)){
                    //$DB->where("users.full_name",'like','%'.$fieldValue.'%');
                    //$DB->orwhere("users.email",'like','%'.$fieldValue.'%');
                    //$DB->orwhere("users.phone_number",'like','%'.$fieldValue.'%');

                    $phoneSq = 'REPLACE(users.phone_number, "-", "")';
					$DB->where(function ($q) use($phoneSq,$fieldValue) {
                        $fieldValue = str_replace("-","",$fieldValue);
						$q->whereRaw("{$phoneSq} LIKE '%{$fieldValue}%'")->orWhereRaw("full_name LIKE '%{$fieldValue}%'")->orWhereRaw("email LIKE '%{$fieldValue}%'");
					});




                }
                $searchVariable =   array_merge($searchVariable,array($fieldName => $fieldValue));
            }
        }
        $sortBy = (Input::get('sortBy')) ? Input::get('sortBy') : 'supports.updated_at';
        $order  = (Input::get('order')) ? Input::get('order')   : 'desc';

        $result =   $DB->select('supports.*','users.full_name','users.email','users.country','users.phone_number')->leftJoin('users', 'users.id', '=', 'supports.user_id')
                    ->orderBy($sortBy,$order)
                    ->paginate($this->paginate);

        $complete_string        =   Input::query();
        unset($complete_string["sortBy"]);
        unset($complete_string["order"]);
        $query_string           =   http_build_query($complete_string);
        $result->appends(Input::all())->render();
            return  View('admin.support.index', compact('result' ,'searchVariable','sortBy','order','query_string','sort_by_data'));
    }



  public function showHistory($id)
    {
        $ticket = Support::with(['comments.user'])->findOrFail($id);

        return view('admin.support.history', compact('ticket'));
    }


    public function get($id){
        $DB             = new Support();
        $data = $DB->WHERE('id',$id)->with(['comments','comments.user'])->first();
        if($data->status == 2){
            Session::flash('error', trans("Something went wrong."));
            return Redirect::to('admin/support-list');
        }else{
            return  View('admin.support.edit',compact('data'));
        }
    }

    public function update($id,Request $request){
			$data      = [];
			$DBS        = new Support;
			$DB        = new SupportComment();

			$validator = Validator::make(
                $request->all(),
                array(
                    'message' => 'required|max:10000',
                )
            );
            if ($validator->fails()){
                $errors = $validator->messages();
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }else{
                $data1['status'] = 2;
				$update = $DBS->where('id', $id)->update($data1);

				$ide = $DB->insertGetId([
					'support_id'        => $id,
					'user_id'        => Auth::user()->id,
                    'description'        => $request->message,
                ]);
				$data = $DBS->WHERE('id',$id)->with(['user'])->first();
				$full_name = isset($data->user)? $data->user->full_name : '';
				$datax = ['message' => $request->message,'ticket_id' => $id,'full_name'=>$full_name];
				try {

					if(isset($data->user)){
						Mail::to($data->user->email)->send(new TicketReply($datax)); //die;
					}

				}
				catch(\Exception $e) {
					echo $e->getMessage();die;
				  //  Block of code to handle errors
				}
                if(!$ide) {
                    DB::rollback();
                    Session::flash('error', trans("Something went wrong."));
                    return Redirect::back()->withInput();
                }
                Session::flash('success',trans("Ticket reply sent successfully"));
                //return Redirect::to('admin/support-list/get/'.$id);
                return Redirect::to('admin/support-list');
            }
    }

}
?>
