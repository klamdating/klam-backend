<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Faq;
use DB, Config, Session, Redirect;

class FaqController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function index(Request $request)
    {
        $paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
        $DB = Faq::query();
        $searchVariable = [];
        $inputGet = $request->all();

        if (!empty($inputGet)) {
            $searchData = $request->except(['display', '_token', 'order', 'sortBy', 'page']);

            if (!empty($searchData['from']) && !empty($searchData['to'])) {
                $DB->whereBetween("updated_at", [$searchData['from'] . " 00:00:00", $searchData['to'] . " 23:59:59"]);
                $searchVariable = array_merge($searchVariable, ['from' => $searchData['from'], 'to' => $searchData['to']]);
            } elseif (!empty($searchData['from'])) {
                $DB->where("updated_at", '>=', $searchData['from'] . " 00:00:00");
                $searchVariable = array_merge($searchVariable, ['from' => $searchData['from']]);
            } elseif (!empty($searchData['to'])) {
                $DB->where("updated_at", '<=', $searchData['to'] . " 23:59:59");
                $searchVariable = array_merge($searchVariable, ['to' => $searchData['to']]);
            }

            unset($searchData['from'], $searchData['to']);

            foreach ($searchData as $fieldName => $fieldValue) {
                if (!empty($fieldValue)) {
                    $DB->where($fieldName, 'like', '%' . $fieldValue . '%');
                    $searchVariable = array_merge($searchVariable, [$fieldName => $fieldValue]);
                }
            }
        }

        $sortBy = $request->get('sortBy', 'updated_at');
        $order = $request->get('order', 'DESC');
        $result = $DB->orderBy($sortBy, $order)->paginate($paginate);

        return view('admin.faq.index', compact('result', 'searchVariable', 'sortBy', 'order'));
    }

    public function add()
    {
        return view('admin.faq.add');
    }

    public function save(Request $request)
    {
       
        DB::beginTransaction();

        try {
            Faq::create();
            DB::commit();
            Session::flash('success', __('messages.recordAddedSpecific', ['item' => 'FAQ']));
            return Redirect::route('admin.faq.index');
        } catch (\Throwable $e) {
            DB::rollback();
            return Redirect::back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function edit($id)
    {
        $data = Faq::findOrFail($id);

        if (!$data) {
            return abort(404);
        }

        $dataReArrange = [
            'recordId' => $data->id,
        ];

        return view('admin.faq.edit')->with('data', $dataReArrange);
    }

    public function update($id, Request $request)
    {
       
        DB::beginTransaction();

        try {
            $row = Faq::findOrFail($id);
            $row->update([
                'updated_at' => now(),
            ]);
            DB::commit();
            Session::flash('success', __('messages.recordUpdatedSpecific', ['item' => 'FAQ']));
            return Redirect::route('admin.faq.index');
        } catch (\Throwable $e) {
            DB::rollback();
            return Redirect::back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function delete($id)
    {
        $row = Faq::findOrFail($id);
        $row->delete();
        return redirect()->route('admin.faq.index')
            ->with('success', __('messages.recordDeletedSpecific', ['item' => 'FAQ']));
    }

    public function status($id, $value)
    {
        Faq::where('id', $id)->update(['status' => $value, 'updated_at' => now()]);
        Session::flash('success', __('messages.statusUpdatedSpecific', ['item' => 'FAQ']));
        return Redirect::back();
    }
}
