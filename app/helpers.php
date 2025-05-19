<?php

if (!function_exists('pr')) {
    function pr($array)
    {
        echo "<pre>";
        print_r($array);
    }
}


if (!function_exists('getname')) {
    function getname($table, $id, $val = 'name')
    {
        // If $id is a string with commas, convert it to an array
        if (is_string($id) && str_contains($id, ',')) {
            $ids = explode(',', $id);
        } elseif (is_array($id)) {
            $ids = $id;
        } else {
            $ids = [$id];
        }
        $names = DB::table($table)->whereIn('id', $ids)->pluck($val)->toArray();
        return implode(', ', $names);
    }
}

if (!function_exists('getUserPhoto')) {
    function getUserPhoto($userId, $photoType = 0, $is_primary = 0)
    {
        $data = array();
        $photo = DB::table('user_photos')->where(['user_id' => $userId, 'photo_type' => $photoType, 'is_primary' => $is_primary])->select('id', 'image', 'thumb')->get()->toArray();
        if (count($photo)) {
            foreach ($photo as $val) {
				if(File::exists(public_path("uploads".DIRECTORY_SEPARATOR."users".DIRECTORY_SEPARATOR.$userId.DIRECTORY_SEPARATOR.$val->thumb))){ //echo 15;die;
					$val->image = url('public/uploads/users/' . $userId . "/" . $val->image);
					$val->thumb = url('public/uploads/users/' . $userId . "/" . $val->thumb);
					$data[] = $val;
				}

            }
        }
        return $data;
    }
}

if (!function_exists('getAge')) {
    function getAge($date)
    {
        $date = date('Y-m-d', strtotime($date));
        if (version_compare(PHP_VERSION, '5.3.0') >= 0) {
            $dob = new DateTime($date);
            $now = new DateTime();
            return $now->diff($dob)->y;
        }
        $difference = time() - strtotime($date);
        return floor($difference / 31556926);
    }
}
if (!function_exists('getSetting')) {
    function getSetting($type=null)
    {
        $row = DB::table('settings')->where(['name' => $type])->first();
		return $row;
    }
}

if (!function_exists('oneDecimal')) {
    function oneDecimal($value)
    {
        return number_format((float)$value, 1, '.', '');
    }
}

if (!function_exists('newOtp')) {
    function newOtp($digits = 4)
    {

        $i = 0; //counter
        $pin = ""; //our default pin is blank.
        while ($i < $digits) {
            //generate a random number between 0 and 9.
            $pin .= mt_rand(0, 9);
            $i++;
        }
        return $pin;
    }
}

if (!function_exists('fileUpload')) {
    function fileUpload($file, $oldfile, $path, $name = '')
    {
        $name = ($name == '') ? time() : $name;
        $extension = $file->getClientOriginalExtension();
        $image = $name . '.' . $extension;
        if ($oldfile != "" && file_exists(public_path() . $path . $oldfile)) {
            unlink(public_path() . $path . $oldfile);
        }
        $file->move(public_path() . $path, $image);

        return $image;
    }
}

if (!function_exists('doWalletTransaction')) {
    function doWalletTransaction($user_id, $points, $type, $action ,$transaction_id = null)
    {
		$id = DB::table('points')->insertGetId(['user_id'=>$user_id,'points'=>$points,'type'=>$type,'action'=>$action,'transaction_id'=>$transaction_id]);
		$credit		=	DB::table('points')->where('user_id', $user_id)->where('type','CREDIT')->sum('points');
		$debit		=	DB::table('points')->where('user_id', $user_id)->where('type','DEBIT')->sum('points');
		$balance	=	$credit - $debit;
		DB::table('users')->where(['id'=>$user_id])->update(['points' => $balance]);
        return $id;
    }
}

if (!function_exists('resize_image')) {
    function resize_image($file, $w, $h, $crop = FALSE, $path_arr = null)
    {
        $file = public_path() . $file;
        list($width, $height) = getimagesize($file);
        $r = $width / $height;
        if ($crop) {
            if ($width > $height) {
                $width = ceil($width - ($width * abs($r - $w / $h)));
            } else {
                $height = ceil($height - ($height * abs($r - $w / $h)));
            }
            $newwidth = $w;
            $newheight = $h;
        } else {
            if ($w / $h > $r) {
                $newwidth = $h * $r;
                $newheight = $h;
            } else {
                $newheight = $w / $r;
                $newwidth = $w;
            }
        }

        $size = getimagesize($file);
        $ext = $size['mime'];
        switch ($ext) {
                // Image is a JPG
            case 'image/jpg':
            case 'image/jpeg':
                // create a jpeg extension
                $src = imagecreatefromjpeg($file);
                $dst = imagecreatetruecolor($newwidth, $newheight);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
                imagejpeg($dst, $path_arr['folder'] . $path_arr['type'] . $path_arr['file']);


                break;
                // Image is a GIF
            case 'image/gif':
                $src = @imagecreatefromgif($file);
                $dst = imagecreatetruecolor($newwidth, $newheight);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
                imagegif($dst,  $path_arr['folder'] . $path_arr['type'] . $path_arr['file']);


                break;
                // Image is a PNG
            case 'image/png':
                $src = @imagecreatefrompng($file);
                $dst = imagecreatetruecolor($newwidth, $newheight);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
                imagepng($dst,  $path_arr['folder'] . $path_arr['type'] . $path_arr['file']);


                break;
                // Mime type not found
            default:
                throw new Exception("File is not an image, please use another file type.", 1);
        }

        return;
    }
}

function checkLocale($lang = 'en')
{
    if (!in_array($lang, ['en', 'fr'])) {
        App::setLocale('en');
    } else {
        App::setLocale($lang);
    }
}

if (!function_exists('callAPI')) {
    function callAPI($method, $url, $data, $jwtToken = "")
    {
        $curl = curl_init();
        switch ($method) {
            case "POST":
                curl_setopt($curl, CURLOPT_POST, 1);
                if ($data)
                    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
                break;
            default:
                if ($data)
                    $url = sprintf("%s?%s", $url, http_build_query($data));
        }

        curl_setopt($curl, CURLOPT_URL, $url);

        curl_setopt($curl, CURLOPT_HTTPHEADER, array(
            'Authorization: Bearer ' . $jwtToken
        ));

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($curl, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        $result = curl_exec($curl);
        if (!$result) {
            die("Connection Failure");
        }
        curl_close($curl);
        return json_decode($result);
    }
}

if (!function_exists('userWorkouts')) {
    function userWorkouts($workouts_id)
    {
        $data = '';
        // $workout_ids = DB::table('user_workouts')->where('user_id', $userId)->selectRaw('GROUP_CONCAT(workout_id) as workout_ids')->value('workout_ids');
        $workout_ids = explode(',', $workouts_id);
        //pr($workout_ids); die;
        $interests = DB::table('workouts')->whereIn('id', $workout_ids)->select('id', 'name')->get()->toArray();
        if (count($interests)) {
            foreach ($interests as $val) {
                $data .= $val->name . ', ';
            }
        }
        return rtrim($data, ', ');
    }
}

if (!function_exists('userStandouts')) {
    function userStandouts($standouts_id)
    {
        $data = '';
        //$interest_ids = DB::table('user_standouts')->where('user_id', $userId)->selectRaw('GROUP_CONCAT(standout_id) as interest_ids')->value('interest_ids');
        $interest_ids = explode(',', $standouts_id);
        $interests = DB::table('standouts')->whereIn('id', $interest_ids)->select('id', 'name', 'flag')->get()->toArray();
        if (count($interests)) {
            foreach ($interests as $val) {
                // $val->image = url('public/uploads/interests/' . $val->flag);
                // $val->thumb = url('public/uploads/interests/' . $val->flag);
                $data  .= $val->name . ', ';
            }
        }
        return rtrim($data, ', ');
    }
}

if (!function_exists('userInterests')) {
    function userInterests($interests_id)
    {
        $data = '';
        //$interest_ids = DB::table('user_interests')->where('user_id', $userId)->selectRaw('GROUP_CONCAT(interest_id) as interest_ids')->value('interest_ids');
        $interest_ids = explode(',', $interests_id);
        $interests = DB::table('interests')->whereIn('id', $interest_ids)->select('id', 'name', 'image', 'thumb')->get()->toArray();
        if (count($interests)) {
            foreach ($interests as $val) {
                // $val->image = url('public/uploads/interests/' . $val->image);
                // $val->thumb = url('public/uploads/interests/' . $val->thumb);
                $data .= $val->name . ', ';
            }
        }
        return rtrim($data, ', ');
    }
}

if (!function_exists('userNationality_with_interest')) {
    function userNationality_with_interest($nationality_with_interest)
    {
        $data = '';
        //$nationality_ids = DB::table('user_nationality_interested')->where('user_id', $userId)->selectRaw('GROUP_CONCAT(nationality_id) as nationality_ids')->value('nationality_ids');
        $nationality_ids = explode(',', $nationality_with_interest);
        $interests = DB::table('nationalities')->whereIn('id', $nationality_ids)->select('id', 'name')->get()->toArray();
        if (count($interests)) {
            foreach ($interests as $val) {
                //$val->image = url('public/uploads/interests/'.$val->flag);
                //$val->thumb = url('public/uploads/interests/'.$val->flag);
                $data .= $val->name . ', ';
            }
        }
        return rtrim($data, ', ');
    }
}

/**
 * Function is used to Active user role type 1 (User)
 *
 */
if (!function_exists('user_list')) {
    function user_list($type=null)
    {
        $data = DB::table('users')
        ->where('notification_status', 1)
        ->where('status', 1)
        ->where('role_id', 1)
		->where('full_name', "!=", '')
		->selectRaw('CONCAT(UPPER(SUBSTRING(full_name,1,1)),UPPER(SUBSTRING(full_name,2))) as full_name,id')
		->orderBy('full_name','asc')
        //->select('id', 'full_name')
        ->pluck('full_name', 'id')->toArray();
        //->get();
        return $data;

    }
}


if (!function_exists('permissions_list')) {
    function permissions_list($type=null)
    {
        $res = [];
        $data = DB::table('permissions')
                 ->select('group_name', DB::raw('count(*) as total'))
                 ->groupBy('group_name')
                 ->get();
        foreach($data as $value){
            if($value->total > 1){
                $data1 = DB::table('permissions')
                ->where('group_name',$value->group_name)
                ->pluck('name', 'id')->toArray();
                $val = $data1;
            }else{
                $data1 = DB::table('permissions')
                ->where('group_name',$value->group_name)
                ->pluck('name', 'id')->toArray();
                $val = $data1;
            }
            $res[$value->group_name] = $val;
        }
        return $res;

    }
}



if (!function_exists('get_notification_count')) {
    function get_notification_count($userId=0)
    {
        $res = [];
        $data = DB::table('user_notifications')
                 ->select(DB::raw('count(*) as total'))
				 ->where('status',0)
				 ->where('user_id',$userId)
                 ->groupBy('user_id')
                 ->first();
       if(isset($data->total)){
		   return $data->total;
	   }else{
		   return 0;
	   }


    }
}



