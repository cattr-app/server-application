<?php

use Illuminate\Database\Migrations\Migration;

class DropTimeDurationAndTriggers extends Migration
{
    public function up()
    {
        DB::unprepared('DROP TRIGGER IF EXISTS `time_durations_cache_insert_trigger`');
        DB::unprepared('DROP TRIGGER IF EXISTS `time_durations_cache_update_trigger`');
        DB::unprepared('DROP TRIGGER IF EXISTS `time_durations_cache_delete_trigger`');
        DB::unprepared('DROP VIEW IF EXISTS `time_durations`');
    }

    public function down()
    {
        // Do not recreate obsolete database objects.
    }
}
