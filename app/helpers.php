<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\App;

/*
|--------------------------------------------------------------------------
| Debug Helper
|--------------------------------------------------------------------------
*/
if (!function_exists('pr')) {
    function pr($array)
    {
        echo "<pre>";
        print_r($array);
        echo "</pre>";
    }
}

/*
|--------------------------------------------------------------------------
| General Database Helpers
|--------------------------------------------------------------------------
*/
if (!function_exists('getname')) {
    function getname($table, $id, $column = 'name')
    {
        if (is_array($id)) {
            $ids = $id;
        } elseif (str_contains($id, ',')) {
            $ids = explode(',', $id);
        } else {
            $ids = [$id];
        }
        $names = DB::table($table)->whereIn('id', $ids)->pluck($column)->toArray();
        return implode(', ', $names);
    }
}

if (!function_exists('getSetting')) {
    function getSetting($key)
    {
        return DB::table('settings')->where('name', $key)->first();
    }
}

/*
|--------------------------------------------------------------------------
| User Photo Helpers
|--------------------------------------------------------------------------
*/
if (!function_exists('getUserPhoto')) {
    function getUserPhoto($userId, $photoType = 0, $isPrimary = 0)
    {
        $photos = DB::table('user_photos')
            ->where([
                'user_id' => $userId,
                'photo_type' => $photoType,
                'is_primary' => $isPrimary
            ])
            ->get(['id', 'image', 'thumb']);

        $data = [];
        foreach ($photos as $photo) {
            $thumbPath = public_path("uploads/users/{$userId}/{$photo->thumb}");
            if (File::exists($thumbPath)) {
                $photo->image = url("public/uploads/users/{$userId}/{$photo->image}");
                $photo->thumb = url("public/uploads/users/{$userId}/{$photo->thumb}");
                $data[] = $photo;
            }
        }

        return $data;
    }
}

/*
|--------------------------------------------------------------------------
| Age Helper
|--------------------------------------------------------------------------
*/
if (!function_exists('getAge')) {
    function getAge($dob)
    {
        $dob = date('Y-m-d', strtotime($dob));
        return class_exists('DateTime')
            ? (new DateTime($dob))->diff(new DateTime())->y
            : floor((time() - strtotime($dob)) / 31556926);
    }
}

/*
|--------------------------------------------------------------------------
| Number Format Helper
|--------------------------------------------------------------------------
*/
if (!function_exists('oneDecimal')) {
    function oneDecimal($value)
    {
        return number_format((float)$value, 1, '.', '');
    }
}

/*
|--------------------------------------------------------------------------
| OTP Generator
|--------------------------------------------------------------------------
*/
if (!function_exists('newOtp')) {
    function newOtp($digits = 4)
    {
        return str_pad(mt_rand(0, pow(10, $digits) - 1), $digits, '0', STR_PAD_LEFT);
    }
}

/*
|--------------------------------------------------------------------------
| File Upload Helper
|--------------------------------------------------------------------------
*/
if (!function_exists('fileUpload')) {
    function fileUpload($file, $oldFile = null, $path = 'uploads/', $name = '')
    {
        $name = $name ?: time();
        $filename = $name . '.' . $file->getClientOriginalExtension();

        if ($oldFile && File::exists(public_path($path . $oldFile))) {
            File::delete(public_path($path . $oldFile));
        }

        $file->move(public_path($path), $filename);
        return $filename;
    }
}

/*
|--------------------------------------------------------------------------
| Wallet Transaction Helper
|--------------------------------------------------------------------------
*/
if (!function_exists('doWalletTransaction')) {
    function doWalletTransaction($userId, $points, $type, $action, $transactionId = null)
    {
        $id = DB::table('points')->insertGetId([
            'user_id'        => $userId,
            'points'         => $points,
            'type'           => strtoupper($type),
            'action'         => $action,
            'transaction_id' => $transactionId,
        ]);

        $credit = DB::table('points')->where('user_id', $userId)->where('type', 'CREDIT')->sum('points');
        $debit = DB::table('points')->where('user_id', $userId)->where('type', 'DEBIT')->sum('points');

        DB::table('users')->where('id', $userId)->update(['points' => $credit - $debit]);

        return $id;
    }
}

/*
|--------------------------------------------------------------------------
| Image Resize Helper
|--------------------------------------------------------------------------
*/
class UnsupportedImageTypeException extends \Exception {
    
}

if (!function_exists('resizeImage')) {
    function resizeImage($filePath, $width, $height, $crop = false, $outputPath = null)
    {
        $fullPath = public_path($filePath);
        [$originalWidth, $originalHeight] = getimagesize($fullPath);
        $ratio = $originalWidth / $originalHeight;

        $newWidth = $width;
        $newHeight = $height;

        if (!$crop) {
            if ($width / $height > $ratio) {
                $newWidth = $height * $ratio;
                $newHeight = $height;
            } else {
                $newHeight = $width / $ratio;
                $newWidth = $width;
            }
        }

        $dst = imagecreatetruecolor($newWidth, $newHeight);
        $mime = getimagesize($fullPath)['mime'];

        switch ($mime) {
            case 'image/jpeg':
                $src = imagecreatefromjpeg($fullPath);
                break;
            case 'image/png':
                $src = imagecreatefrompng($fullPath);
                break;
            case 'image/gif':
                $src = imagecreatefromgif($fullPath);
                break;
            default:
                throw new UnsupportedImageTypeException('Unsupported image type: ' . $mime);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);

        if ($outputPath) {
            switch ($mime) {
                case 'image/jpeg':
                    imagejpeg($dst, $outputPath);
                    break;
                case 'image/png':
                    imagepng($dst, $outputPath);
                    break;
                case 'image/gif':
                    imagegif($dst, $outputPath);
                    break;
                default:
                    // This default is precautionary and should not be reached
                    throw new UnsupportedImageTypeException('Cannot save unsupported image type.');
            }
        }

        return true;
    }
}

/*
|--------------------------------------------------------------------------
| Locale Helper
|--------------------------------------------------------------------------
*/
if (!function_exists('checkLocale')) {
    function checkLocale($lang = 'en')
    {
        App::setLocale(in_array($lang, ['en', 'fr']) ? $lang : 'en');
    }
}

/*
|--------------------------------------------------------------------------
| External API Call Helper
|--------------------------------------------------------------------------
*/
if (!function_exists('callAPI')) {
    function callAPI($method, $url, $data = [], $jwtToken = '')
    {
        $curl = curl_init();

        if (strtoupper($method) === 'POST') {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
        } else {
            if (!empty($data)) {
                $url .= '?' . http_build_query($data);
            }
        }

        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $jwtToken],
            CURLOPT_HTTPAUTH       => CURLAUTH_BASIC
        ]);

        $result = curl_exec($curl);
        curl_close($curl);

        return $result ? json_decode($result) : null;
    }
}

/*
|--------------------------------------------------------------------------
| User Preferences Helpers
|--------------------------------------------------------------------------
*/
if (!function_exists('userWorkouts')) {
    function userWorkouts($ids)
    {
        $ids = explode(',', $ids);
        $names = DB::table('workouts')->whereIn('id', $ids)->pluck('name')->toArray();
        return implode(', ', $names);
    }
}

if (!function_exists('userStandouts')) {
    function userStandouts($ids)
    {
        $ids = explode(',', $ids);
        $names = DB::table('standouts')->whereIn('id', $ids)->pluck('name')->toArray();
        return implode(', ', $names);
    }
}

if (!function_exists('userInterests')) {
    function userInterests($ids)
    {
        $ids = explode(',', $ids);
        $names = DB::table('interests')->whereIn('id', $ids)->pluck('name')->toArray();
        return implode(', ', $names);
    }
}
