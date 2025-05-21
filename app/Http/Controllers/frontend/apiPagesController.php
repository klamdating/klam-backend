<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class ApiPagesController extends Controller
{
    /**
     * Display CMS page content based on slug.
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

        return view('apiPage', compact('data'));
    }
}
