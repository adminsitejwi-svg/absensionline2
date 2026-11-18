<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\URL;

abstract class TestCase extends BaseTestCase
{
    /**
     * Login pada guard sesuai role (administrator / user), seperti aplikasi aslinya.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        $guard ??= $user->role === 'administrator' ? 'administrator' : 'user';
        URL::defaults(['peran' => $guard]);

        return parent::actingAs($user, $guard);
    }
}
