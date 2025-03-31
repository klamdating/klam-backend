<?php
namespace App\Http\Controllers;
use Auth,Blade,Config,Cache,Cookie,DB,File,Hash,Input,Mail,mongoDate,Redirect,Request,Response,Session,URL,View,Validator,Str,App,Log;

/**
* Base Controller
*
* Add your methods in the class below
*
* This is the base controller called everytime on every request
*/
class BaseController extends Controller {

	public function __construct() {
	
	}// end function __construct()

	
	public  function arrayStripTags($array){
		$result			=	array();
		foreach ($array as $key => $value) {
			// Don't allow tags on key either, maybe useful for dynamic forms.
			$key = strip_tags($key,'<a><strong><b><p><br><i><font><img><h1><h2><h3><h4><h5><h6><span><div></div><em><table><ul><li><section><thead><tbody><tr><td><meta><style><title>');
	 
			// If the value is an array, we will just recurse back into the
			// function to keep stripping the tags out of the array,
			// otherwise we will set the stripped value.
			if (is_array($value)) {
				$result[$key] = $this->arrayStripTags($value);
			} else {
				// I am using strip_tags(), you may use htmlentities(),
				// also I am doing trim() here, you may remove it, if you wish.
				$result[$key] = trim(strip_tags($value,'<a><strong><b><p><br><i><font><img><h1><h2><h3><h4><h5><h6><span><div></div><em><table><ul><li><section><thead><tbody><tr><td><meta><style><title>'));
			}
		}
		
		return $result;
		
	}
}// end BaseController class