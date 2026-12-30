<?php

declare(strict_types=1);

namespace Itineris\GfGiftaidField\Tests;

use GFCache;
use GFCommon;
use GFFormDisplay;
use Mantle\Testing\Concerns\Refresh_Database;
use Mantle\Testkit\TestCase as MantleTestCase;

/**
 * Wraps every test in a database transaction and clears the state Gravity Forms keeps between submissions.
 */
abstract class TestCase extends MantleTestCase
{
    use Refresh_Database;

    protected function setUp(): void
    {
        parent::setUp();

        $basePath = GFCommon::get_base_path();
        require_once "{$basePath}/form_display.php";
        require_once "{$basePath}/form_detail.php";
        require_once "{$basePath}/entry_detail.php";
        require_once "{$basePath}/entry_list.php";
        require_once "{$basePath}/export.php";
        require_once "{$basePath}/includes/locking/locking.php";

        GFCache::flush();
    }

    protected function tearDown(): void
    {
        $_GET = [];
        $_POST = [];
        GFFormDisplay::$submission = [];

        parent::tearDown();
    }
}
