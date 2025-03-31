<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\User;

use Illuminate\Support\Facades\Request as Input;

use Illuminate\Http\Request;
use Response,Hash,DB,App,Config,Validator,Session,Redirect,URL,Auth,File;

class PagesController extends Controller
{
	public function __construct(){

    }

    public function index($slug){
        $data = DB::table('cms_pages')->where('slug',$slug)->first();
		$pageTitle = 'Agapi Mou : '.$data->title;
		// pr($data);die();
        return view('frontend.pages.cms_pages',compact('data', 'pageTitle'));
    }

}
