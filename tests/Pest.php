<?php

use Rishadblack\WireModals\Tests\BrowserTestCase;
use Rishadblack\WireModals\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');
pest()->extend(BrowserTestCase::class)->in('Browser');
