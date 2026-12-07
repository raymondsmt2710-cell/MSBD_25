<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use ReflectionMethod;

abstract class TestCase extends BaseTestCase
{
    /**
     * `DatabaseTruncation` hanya mengosongkan tabel di awal setiap uji. Tanpa
     * pembersihan setelah uji terakhir sebuah kelas, datanya tertinggal dan
     * bentrok dengan kelas uji berikutnya yang memakai `RefreshDatabase`.
     */
    protected function tearDown(): void
    {
        if (in_array(DatabaseTruncation::class, class_uses_recursive(static::class), true)) {
            (new ReflectionMethod($this, 'truncateDatabaseTables'))->invoke($this);
        }

        parent::tearDown();
    }
}
