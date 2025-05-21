<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PagesController extends Controller
{
    /**
     * Display a CMS page based on slug.
     *
     * @param  string  $slug
     * @return \Illuminate\View\View|\Illuminate\Http\Response
     */
    public function index(string $slug)
    {
        $data = DB::table('cms_pages')->where('slug', $slug)->first();

        if (!$data) {
            // Return 404 if page not found
            abort(404, 'Page not found.');
        }

        $pageTitle = 'Agapi Mou : ' . $data->title;

        return view('frontend.pages.cms_pages', compact('data', 'pageTitle'));
    }
}
