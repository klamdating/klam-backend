<?php

namespace App\Http\Controllers;

use Illuminate\Support\Arr;

/**
 * Base Controller
 *
 * This is the base controller called on every request.
 */
class BaseController extends Controller
{
    public function __construct()
    {
        // Initialization logic if needed
    }

    /**
     * Recursively strip disallowed HTML tags from an array.
     *
     * @param array $array
     * @return array
     */
    public function arrayStripTags(array $array): array
    {
        $allowedTags = '<a><strong><b><p><br><i><font><img><h1><h2><h3><h4><h5><h6><span><div><em><table><ul><li><section><thead><tbody><tr><td>';

        $result = [];

        foreach ($array as $key => $value) {
            // Do not sanitize keys unless you have a specific use case
            $cleanKey = $key;

            if (is_array($value)) {
                $result[$cleanKey] = $this->arrayStripTags($value);
            } else {
                $result[$cleanKey] = trim(strip_tags($value, $allowedTags));
            }
        }

        return $result;
    }
}
