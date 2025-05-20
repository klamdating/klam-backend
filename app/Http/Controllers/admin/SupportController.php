<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Support;
use App\Models\SupportComment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Auth;
use App\Mail\TicketReply;

class SupportController extends Controller
{
    protected $paginate;

    public function __construct()
    {
        $this->middleware('auth:admin');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
    }

    public function index(Request $request)
    {
        $DB = Support::query();
        $searchVariable = [];
        $searchData = $request->except(['display', '_token', 'page', 'sortBy', 'order']);
        $sortBy = $request->get('sortBy', 'supports.updated_at');
        $order = $request->get('order', 'desc');

        // Handle date filters
        if ($request->filled('from')) {
            $DB->where('supports.created_at', '>=', $request->input('from') . ' 00:00:00');
            $searchVariable['from'] = $request->input('from');
        }

        if ($request->filled('to')) {
            $DB->where('supports.created_at', '<=', $request->input('to') . ' 23:59:59');
            $searchVariable['to'] = $request->input('to');
        }

        // Other search filters
        foreach ($searchData as $field => $value) {
            if (!empty($value)) {
                if ($field === 'status') {
                    $DB->where('supports.status', $value);
                } else {
                    $searchValue = str_replace('-', '', $value);
                    $DB->where(function ($query) use ($searchValue) {
                        $query->whereRaw('REPLACE(users.phone_number, "-", "") LIKE ?', ["%{$searchValue}%"])
                              ->orWhere('full_name', 'LIKE', "%{$searchValue}%")
                              ->orWhere('email', 'LIKE', "%{$searchValue}%");
                    });
                }
                $searchVariable[$field] = $value;
            }
        }

        $result = $DB->select('supports.*', 'users.full_name', 'users.email', 'users.country', 'users.phone_number')
            ->leftJoin('users', 'users.id', '=', 'supports.user_id')
            ->orderBy($sortBy, $order)
            ->paginate($this->paginate)
            ->appends($request->all());

        $queryString = http_build_query($request->except(['sortBy', 'order']));

        return view('admin.support.index', compact('result', 'searchVariable', 'sortBy', 'order', 'queryString'));
    }

    public function get($id)
    {
        $data = Support::with(['comments', 'comments.user'])->findOrFail($id);

        if ($data->status === 2) {
            Session::flash('error', __("Something went wrong."));
            return redirect()->route('admin.support.index'); // Use named route if possible
        }

        return view('admin.support.edit', compact('data'));
    }

    public function update($id, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'message' => 'required|max:10000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();
        try {
            // Update support ticket status
            Support::where('id', $id)->update(['status' => 2]);

            // Add comment
            SupportComment::create([
                    'support_id' => $id,
                    'user_id' => Auth::id(),
                    'description' => $request->message,
                ]);

            $support = Support::with('user')->findOrFail($id);
            $user = $support->user;

            if ($user) {
                $mailData = [
                    'message' => $request->message,
                    'ticket_id' => $id,
                    'full_name' => $user->full_name,
                ];
                Mail::to($user->email)->send(new TicketReply($mailData));
            }

            DB::commit();
            Session::flash('success', __("Ticket reply sent successfully"));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e); // Send to error logging system
            Session::flash('error', __("Something went wrong."));
            return redirect()->back()->withInput();
        }

        return redirect()->route('admin.support.index'); // Use named route if available
    }
}
