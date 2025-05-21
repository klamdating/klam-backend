<?php

namespace App\Models;

use Eloquent;
use Illuminate\Support\Facades\Session;

/**
 * Cms Model
 */
class Cms extends Eloquent
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'cms_pages';

    /**
     * hasOne function for binding CmsDescription and get result according to language
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function accordingLanguage()
    {
        $currentLanguageId = Session::get('currentLanguageId');

        return $this->hasOne('CmsDescription', 'foreign_key')
            ->select('source_col_description', 'foreign_key')
            ->where('language_id', $currentLanguageId)
            ->where('source_col_name', 'body');
    }

    /**
     * Function to find result from database
     *
     * @param string $slug
     * @param array  $fields Fields which need to select
     *
     * @return array|null
     */
    public static function getResult($slug = '', $fields = [])
    {
        $result = Cms::with('accordingLanguage')
            ->select($fields)
            ->where('slug', $slug)
            ->first();

        if ($result) {
            return $result->toArray();
        }

        return null;
    }
}
