<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Cms;
use App\Models\Faq;
use Illuminate\Http\Request;

use DB, Config, Validator, File, stdClass;

class CmsController extends Controller
{
    protected $data;
    protected $msg;
    protected $status;
    protected $currentDatetime;
    protected $paginate;

    public function __construct(Request $request)
    {
        $this->data            = new stdClass();
        $this->msg             = __("messages.errorRequest");
        $this->status          = 405;
        $this->currentDatetime = date('Y-m-d H:i:s');
        $this->paginate        = Config::get('constants.ADMIN_PAGINATION_LIMIT');

        $lang = (isset($request->lang) ? $request->lang : "en");
        checkLocale($lang);

        $url = $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
    }

    public function getCmsPage($slug)
    {
        $cmsPage = Cms::where('slug', $slug)->where('is_active', 1)->first();
        $faqs = Faq::where('category', $slug)->where('status', 1)->get();

        if (!$cmsPage && $slug != 'privacy-policy' && $slug != 'faq') {
            return response()->json([
                'status' => 404,
                'error' => 'No CMS page found for the slug.',
            ], 404);
        }

        if ($slug === 'privacy-policy' || $slug === 'faq') {
            $data = [];
            foreach ($faqs as $faq) {
                $data[] = [
                    'id' => $faq->id,
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                    'is_active' => $faq->status,
                    'created_at' => $faq->created_at,
                    'updated_at' => $faq->updated_at,
                ];
            }
        } else {
            $data = [
                [
                    'id' => $cmsPage->id,
                    'name' => $cmsPage->name,
                    'title' => $cmsPage->title,
                    'body' => $cmsPage->body,
                    'meta_title' => $cmsPage->meta_title,
                    'meta_description' => $cmsPage->meta_description,
                    'meta_keywords' => $cmsPage->meta_keywords,
                    'slug' => $cmsPage->slug,
                    'is_active' => $cmsPage->is_active,
                    'created_at' => $cmsPage->created_at,
                    'updated_at' => $cmsPage->updated_at,
                ]
            ];
        }

        return response()->json([
            'status' => 200,
            'msg' => 'Success',
            'data' => $data,
        ]);
    }
}
