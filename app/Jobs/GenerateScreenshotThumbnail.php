<?php

namespace App\Jobs;

use App\Contracts\ScreenshotService;
use App\Models\TimeInterval;
use App\Scopes\TimeIntervalAccessScope;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateScreenshotThumbnail implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Queue of the jobs dispatched by the repair command: workers must listen to it after the default one */
    public const BACKFILL_QUEUE = 'thumbnails';

    public int $uniqueFor = 3600;

    public int $tries = 3;

    /** Seconds before the next attempt */
    public int $backoff = 60;

    public function __construct(private readonly TimeInterval|int $interval)
    {
    }

    public function handle(ScreenshotService $screenshotService): void
    {
        // The interval may have been deleted since the job was queued (e.g. with its task, which keeps the files):
        // a thumbnail must not be created for it. Intervals are saved before the job is dispatched.
        $id = $this->uniqueId();
        if (!TimeInterval::withoutGlobalScope(TimeIntervalAccessScope::class)->whereKey($id)->exists()) {
            return;
        }

        $screenshotService->createThumbnail($this->interval);
    }

    public function uniqueId(): string
    {
        return optional($this->interval)->id ?: $this->interval;
    }
}
