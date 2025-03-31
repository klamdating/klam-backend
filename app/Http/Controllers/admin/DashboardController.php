<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Point;
use App\Rules\DateGreaterThan;


use Illuminate\Http\Request;
use Response, Hash, DB, App, Config, Validator, Session, Redirect, URL, Auth;


class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function index(Request $request)
    {

        /* $request->validate([
            'from' => 'date',
            'to' => ['date', new DateGreaterThan('from')],
        ], [
            'to.date_greater_than' => 'The "to Date" date must be greater than or equal to the "from" date.',
        ]); */


        $searchData = $request->all();
        if (isset($searchData['from']) && $searchData['from'] != '' && isset($searchData['to']) && $searchData['to'] != '') {
            $conditions = array(["created_at", '>=', $searchData['from'] . " 00:00:00"], ["created_at", '<=', $searchData['to'] . " 23:59:00"]);
        }elseif (isset($searchData['from']) && $searchData['from'] != '') {
            $conditions = array(["created_at", '>=', $searchData['from'] . " 00:00:00"]);
        }elseif (isset($searchData['to']) && $searchData['to'] != '') {
            $conditions = array( ["created_at", '<=', $searchData['to'] . " 23:59:00"]);
        } else {
            $conditions = array();
        }

        //pr($conditions);die;
        $totalUser    = User::where(['role_id' => 1, 'is_deleted' => 0,...$conditions])->count();
        $paidUser     = User::where(['role_id' => 1, ['is_verified', '>', 0], 'is_deleted' => 0,...$conditions])->count();
        $unPaidUser   = User::where(['role_id' => 1, ['is_verified', '<=', 0], 'is_deleted' => 0,...$conditions])->count();
        $totalPayment = Point::where($conditions)->sum('points');
        $subAdmin     = User::where(['role_id' => 3, 'is_deleted' => 0,...$conditions])->count();
        $activeUser   = User::where(['role_id' => 1, 'status' => 1, 'is_deleted' => 0,...$conditions])->count();
        $inActiveUser = User::where(['role_id' => 1, 'status' => 0, 'is_deleted' => 0,...$conditions])->count();


        return View('admin.dashboard', compact('totalUser', 'paidUser', 'unPaidUser', 'totalPayment', 'subAdmin', 'activeUser', 'inActiveUser', 'searchData'));
    }
}
