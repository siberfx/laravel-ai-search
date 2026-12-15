<?php

use Siberfx\AiSearch\Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Feature tests boot a Laravel application through Testbench.
| Unit tests are plain PHP and need no application.
|--------------------------------------------------------------------------
*/

pest()->extend(TestCase::class)->in('Feature');
