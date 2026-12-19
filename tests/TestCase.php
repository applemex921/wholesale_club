<?php

namespace Tests;

use App\Support\Features;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Features::flush(); // আগের টেস্টের ফিচার পারমিশন যেন পরের টেস্টে না থাকে
    }
}
