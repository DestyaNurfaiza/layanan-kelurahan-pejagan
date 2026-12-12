<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Unggahan pengujian tidak boleh memakai folder berkas aplikasi lokal.
        $root = sys_get_temp_dir().'/pejagan-tests-'.getmypid();
        foreach (['app/private/berkas', 'app/private/gambar', 'framework/views', 'logs'] as $folder) {
            if (!is_dir($root.'/'.$folder)) mkdir($root.'/'.$folder, 0700, true);
        }
        $this->app->useStoragePath($root);
        config(['view.compiled' => $root.'/framework/views']);
    }
}
