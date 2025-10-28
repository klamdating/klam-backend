<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\VibeQuestion;
use App\Models\UserNotification;

use App\Models\UserVerification;
use Illuminate\Support\Facades\Request as Input;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\QuestionExport;
use Illuminate\Http\Request;
use  Hash, DB,  Config, Validator, Session, Redirect, Auth, File;
use App\Helper2\Helper2;

class QuestionController extends Controller
{
    public function __construct()
    {

        $this->middleware('auth:admin');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
    }

    /**
     * Function is used to logout admin user
     *
     * @param null
     *
     * @return view page.
     */
     /**
     * Question list
     */
    public function exportExcel()
    {
        return Excel::download(new QuestionExport, 'Question.xlsx');
    }
    public function listQuestion(Request $request)
    {
        $DB                     =   VibeQuestion::query();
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
            unset($searchData['start_from']);
            unset($searchData['start_to']);

            foreach ($searchData as $fieldName => $fieldValue) {
                // if (!empty($fieldValue)) {
                //     $DB->where("users.$fieldName", 'like', '%' . $fieldValue . '%');
                // }
                $searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
            }

            if ($request->filled('question_text')) {
                $question_text = $request->input('question_text');
               
                $DB->orWhere(function ($query) use ($question_text) {
                    $query->orWhere('question_text', 'like', '%' . $question_text . '%');
                       
                });
            }

            if ($request->filled('status')) {
                $DB->where('status', $request->input('status'));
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
        }

        $sortBy                 =   (Input::get('sortBy')) ? Input::get('sortBy') : 'updated_at';
        $order                  =   (Input::get('order')) ? Input::get('order')   : 'DESC';

        $result =   $DB->orderBy($sortBy, $order)
            ->paginate($this->paginate);

        $complete_string        =   Input::query();
        unset($complete_string["sortBy"]);
        unset($complete_string["order"]);
        $query_string           =   http_build_query($complete_string);
        $result->appends(Input::all())->render();
        return  View('admin.question.list', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
    }

    /**
     * Add Question
     */
     public function addQuestion()
    {
        return  View('admin.question.add');
    }

     /**
     * Save Question
     */
    public function saveQuestion(Request $request)
    {
       

        $validator                  =   Validator::make(
            $request->all(),
            array(
                'question_text' => 'required|max:250|min:2',
               
            ),
            array(
                'question_text.required'                 => trans('Question is required'),
                'question_text.min'         => trans('Please enter question (minimum 2 characters and maximum 250 characters).'),
                'question_text.max'         => trans('Please enter question (minimum 2 characters and maximum 250 characters).'),
            )
        );
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            //pr($_POST); die("Working");

            $obj               = new VibeQuestion();
            $obj->question_text   = $request->question_text;
            $obj->save();
            $userId             =   $obj->id;
            if (!$userId) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }
            
            Session::flash('success', trans("Question has been added successfully"));
            return Redirect::to('admin/question-list');
        }
    }

    /**
     * Edit Question
     */
    public function editQuestion($id)
    {
        $data = VibeQuestion::where('id', $id)->first();
		if(! $data){
			return redirect()->route('admin.listQuestion')
                ->with('error', 'No data found');
		}

        return  View('admin.question.edit', compact('data','id'));
    }

     /**
     * Update Question
     */
    public function updateQuestion($id, Request $request)
    {

        $validator                  =   Validator::make(
            $request->all(),
            array(
                'question_text' => 'required|max:250|min:2',
               
            ),
            array(
                'question_text.required'                 => trans('Question is required'),
                'question_text.min'         => trans('Please enter question (minimum 2 characters and maximum 250 characters).'),
                'question_text.max'         => trans('Please enter question (minimum 2 characters and maximum 250 characters).'),
            )
        );
        if ($validator->fails()) {

            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {


            $obj                = VibeQuestion::find($id);
            $obj->question_text   = $request->question_text;
           
            $obj->save();
            $userId             =   $obj->id;

            if (!$userId) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }
			
            Session::flash('success', trans("Question has been updated successfully"));
            return Redirect::to('admin/question-list');
        }
    }

     /**
     * View Question
     */
    public function viewQuestion($id)
    {
        $data = VibeQuestion::where('id', $id)->first();
		if(! $data){
			return redirect()->route('admin.listQuestion')
                ->with('error', 'No data found');
		}

        return  View('admin.question.view', compact('data','id'));
    }
}
