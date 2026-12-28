<?php

namespace App\Console\Commands;

use App\Contracts\ScreenshotService;
use App\Jobs\GenerateScreenshotThumbnail;
use App\Models\TimeInterval;
use Illuminate\Console\Command;
use Storage;
use Symfony\Component\Console\Attribute\AsCommand;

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
        TimeInterval::withoutGlobalScopes()->withTrashed()->select('id')->lazyById()->each(
            function (TimeInterval $interval) use ($service, $screenshots, $thumbnails, $dryRun, &$missing) {
                if (!isset($screenshots[$service->getScreenshotPath($interval)])
                    || isset($thumbnails[$service->getThumbPath($interval)])
                ) {
                    return;
                }

                $missing++;
                if (!$dryRun) {
                    GenerateScreenshotThumbnail::dispatch($interval->id);
                }
            }
        );

        $this->info(
            $dryRun
                ? "Found $missing screenshots without a thumbnail."
                : "Queued thumbnail generation for $missing screenshots."
        );

        return self::SUCCESS;
    }
}
