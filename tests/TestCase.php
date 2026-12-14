<?php

namespace Tests;

use App\Support\HakAkses;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\URL;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // cache hak akses disimpan per proses: kosongkan agar setiap tes mulai dari database barunya
        HakAkses::lupakan();
    }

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
