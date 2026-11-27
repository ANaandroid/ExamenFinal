<?php

namespace Tests;

use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Crea los roles antes de cada prueba que use RefreshDatabase. */
    protected bool $seed = true;

    protected string $seeder = RoleSeeder::class;
}
