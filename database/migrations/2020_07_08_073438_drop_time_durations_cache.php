<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class DropTimeDurationsCache extends Migration
{
    public function up()
    {
        // Remove legacy triggers before dropping their target table on upgrades.
        DB::unprepared('DROP TRIGGER IF EXISTS `time_durations_cache_insert_trigger`');
        DB::unprepared('DROP TRIGGER IF EXISTS `time_durations_cache_update_trigger`');
        DB::unprepared('DROP TRIGGER IF EXISTS `time_durations_cache_delete_trigger`');

        Schema::dropIfExists('time_durations_cache');
        DB::unprepared('DROP PROCEDURE IF EXISTS time_durations_cache_refresh');
    }

    public function down()
    {
        // Do not recreate obsolete database objects.
    }
}
