<?php

use Illuminate\Database\Migrations\Migration;

class FixTimeDurationsCache extends Migration
{
    public function up()
    {
        // The obsolete duration cache is no longer created.
    }

    public function down()
    {
        // Keep this migration as a no-op for existing migration histories.
    }
}
