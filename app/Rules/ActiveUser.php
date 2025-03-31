<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use App\Models\User;

class ActiveUser implements Rule
{
    public function passes($attribute, $value)
    {

        $user = User::find($value);
        return $user && ($user->status === 1);
    }

    public function message()
    {
        return 'The :attribute  is Inactive.';
    }
}
