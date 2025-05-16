<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\VibeAnswer;
use App\Models\VibeQuestion;
use App\Models\UserNotification;

use App\Models\UserVerification;
use Illuminate\Support\Facades\Request as Input;
use Illuminate\Validation\Rule;

use Illuminate\Http\Request;
use  Hash, DB,  Config, Validator, Session, Redirect, Auth, File;
use App\Helper2\Helper2;

class AnswerController extends Controller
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
     * Answer list
     */
    public function listAnswer(Request $request)
    {
        $DB = VibeAnswer::with('question');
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

            if ($request->filled('answer_text')) {
                $answer_text = $request->input('answer_text');

                $DB->orWhere(function ($query) use ($answer_text) {

                    $query->where('answer_text', 'like', '%' . $answer_text . '%')

                        ->orWhereHas('question', function ($q) use ($answer_text) {
                            $q->where('question_text', 'like', '%' . $answer_text . '%');
                        });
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
        return  View('admin.answer.list', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
    }

    /**
     * Add Answer
     */
    public function addAnswer()
    {
        $questions = VibeQuestion::all();
        return  View('admin.answer.add', compact('questions'));
    }

    /**
     * Save Answer
     */
    public function saveAnswer(Request $request)
    {


        $validator = Validator::make(
            $request->all(),
            array(
                'answer_text'       => 'required|max:250|min:2',
                'vibe_question_id'  => 'required|integer',
            ),
            array(
                'answer_text.required'       => trans('Answer is required'),
                'answer_text.min'            => trans('Please enter answer (minimum 2 characters and maximum 250 characters).'),
                'answer_text.max'            => trans('Please enter answer (minimum 2 characters and maximum 250 characters).'),
                'vibe_question_id.required'  => trans('Question is required'),
                'vibe_question_id.integer'   => trans('Question must be a valid number'),
            )
        );
        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            //pr($_POST); die("Working");

            $obj               = new VibeAnswer();
            $obj->answer_text   = $request->answer_text;
            $obj->vibe_question_id   = $request->vibe_question_id;
            $obj->save();
            $userId             =   $obj->id;
            if (!$userId) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }

            Session::flash('success', trans("Answer has been added successfully"));
            return Redirect::to('admin/answer-list');
        }
    }

    /**
     * Edit Answer
     */
    public function editAnswer($id)
    {
        $questions = VibeQuestion::all();
        $data = VibeAnswer::where('id', $id)->first();
        if (! $data) {
            return redirect()->route('admin.listAnswer')
                ->with('error', 'No data found');
        }

        return  View('admin.answer.edit', compact('data', 'id', 'questions'));
    }

    /**
     * Update Answer
     */
    public function updateAnswer($id, Request $request)
    {

        $validator                  =   Validator::make(
            $request->all(),
            array(
                'answer_text'       => 'required|max:250|min:2',
                'vibe_question_id'  => 'required|integer',

            ),
            array(
                'answer_text.required'       => trans('Answer is required'),
                'answer_text.min'            => trans('Please enter answer (minimum 2 characters and maximum 250 characters).'),
                'answer_text.max'            => trans('Please enter answer (minimum 2 characters and maximum 250 characters).'),
                'vibe_question_id.required'  => trans('Question is required'),
                'vibe_question_id.integer'   => trans('Question must be a valid number'),
            )
        );
        if ($validator->fails()) {

            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {


            $obj                = VibeAnswer::find($id);
            $obj->answer_text   = $request->answer_text;
            $obj->vibe_question_id   = $request->vibe_question_id;

            $obj->save();
            $userId             =   $obj->id;

            if (!$userId) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }

            Session::flash('success', trans("Answer has been updated successfully"));
            return Redirect::to('admin/answer-list');
        }
    }

    /**
     * View Answer
     */
    public function viewAnswer($id)
    {
        $data = VibeAnswer::with('question')->where('id', $id)->first();
        if (! $data) {
            return redirect()->route('admin.listAnswer')
                ->with('error', 'No data found');
        }

        return  View('admin.answer.view', compact('data', 'id'));
    }
    /**
     * Delete Answer
     */
    public function deleteAnswer($id)
    {
        $answer = VibeAnswer::find($id);

        if (! $answer) {
            return redirect()->route('admin.listAnswer')
                ->with('error', 'No answer found.');
        }

        $answer->delete();

        return redirect()->route('admin.listAnswer')
            ->with('success', 'Answer has been deleted successfully.');
    }
}
