<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Livewire\Livewire;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Livewire remembers in static state that a component was rendered, and would then inject
        // its script into the next test's pages (e.g. the JavaScript-free home page).
        Livewire::flushState();
    }
}
