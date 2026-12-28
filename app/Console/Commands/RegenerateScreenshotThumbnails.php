<?php

namespace App\Console\Commands;

use App\Contracts\ScreenshotService;
use App\Jobs\GenerateScreenshotThumbnail;
use App\Models\TimeInterval;
use Illuminate\Console\Command;
use Storage;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

/**
 * Queues the thumbnail job again for every screenshot that has no thumbnail: the job failed, or it could not be
 * dispatched at all (e.g. a queue outage after the interval was saved).
 *
 * The default disk (local or S3) is listed once per folder, so no request per interval is made. The files are named
 * after a hash of the interval id, hence the intervals are matched to the files by the paths they would have.
 */
#[AsCommand(name: 'cattr:screenshots:thumbnails')]
class RegenerateScreenshotThumbnails extends Command
{
    protected $signature = 'cattr:screenshots:thumbnails
        {--dry-run : Only report the screenshots without a thumbnail, dispatch nothing}';

    protected $description = 'Regenerate missing screenshot thumbnails';

    public function handle(ScreenshotService $service): int
    {
        $dryRun = (bool)$this->option('dry-run');

        $screenshots = array_flip(Storage::files(ScreenshotService::PARENT_FOLDER));
        $thumbnails = array_flip(Storage::files(ScreenshotService::PARENT_FOLDER . ScreenshotService::THUMBS_FOLDER));

        $missing = 0;
        $failed = 0;
        TimeInterval::withoutGlobalScopes()->withTrashed()->select('id')->lazyById()->each(
            function (TimeInterval $interval) use ($service, $screenshots, $thumbnails, $dryRun, &$missing, &$failed) {
                if (!isset($screenshots[$service->getScreenshotPath($interval)])
                    || isset($thumbnails[$service->getThumbPath($interval)])
                ) {
                    return;
                }

                $missing++;
                if ($dryRun) {
                    return;
                }

                // With the sync queue the thumbnail is built inline, so one broken screenshot must not stop the scan
                try {
                    GenerateScreenshotThumbnail::dispatch($interval->id);
                } catch (Throwable $e) {
                    // Reporting itself may fail (e.g. unwritable log); that must not end the scan either
                    rescue(static fn () => report($e), report: false);
                    $failed++;
                }
            }
        );

        $this->info(
            $dryRun
                ? "Found $missing screenshots without a thumbnail."
                : "Requested thumbnail generation for $missing screenshots."
        );
        if ($failed > 0) {
            $this->warn("Could not dispatch the job for $failed screenshots.");
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
