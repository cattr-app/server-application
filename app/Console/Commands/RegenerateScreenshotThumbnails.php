<?php

namespace App\Console\Commands;

use App\Contracts\ScreenshotService;
use App\Jobs\GenerateScreenshotThumbnail;
use App\Models\TimeInterval;
use App\Scopes\TimeIntervalAccessScope;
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
 *
 * Soft-deleted intervals are skipped: their screenshot is being removed, a thumbnail must not be recreated for it.
 *
 * The jobs go to a separate queue, which workers read after the default one (see init/pebble/001-cattr.yaml), so a
 * large backlog never delays other jobs such as the attachment checks.
 *
 * Scale limit: the listings are streamed, but a 16-byte digest of every listed path is kept in memory for the whole
 * scan (about 100 bytes per file in PHP), i.e. memory grows linearly with the number of stored screenshots. That is
 * fine up to a few hundred thousand screenshots; a much larger storage would need a bounded strategy (a persisted
 * "thumbnail exists" marker, or a request per interval) instead.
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

        $screenshots = $this->listFiles(ScreenshotService::PARENT_FOLDER);
        $thumbnails = $this->listFiles(ScreenshotService::PARENT_FOLDER . ScreenshotService::THUMBS_FOLDER);

        $missing = 0;
        $failed = 0;
        TimeInterval::withoutGlobalScope(TimeIntervalAccessScope::class)->select('id')->lazyById()->each(
            function (TimeInterval $interval) use ($service, $screenshots, $thumbnails, $dryRun, &$missing, &$failed) {
                if (!isset($screenshots[self::key($service->getScreenshotPath($interval))])
                    || isset($thumbnails[self::key($service->getThumbPath($interval))])
                ) {
                    return;
                }

                $missing++;
                if ($dryRun) {
                    return;
                }

                // With the sync queue the thumbnail is built inline, so one broken screenshot must not stop the scan
                try {
                    GenerateScreenshotThumbnail::dispatch($interval->id)->onQueue(GenerateScreenshotThumbnail::BACKFILL_QUEUE);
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

    /**
     * Streams the files of a folder (not its subfolders) and keeps only a short digest of each path.
     *
     * @return array<string, true>
     */
    private function listFiles(string $folder): array
    {
        $keys = [];
        foreach (Storage::getDriver()->listContents($folder, false) as $item) {
            if ($item->isFile()) {
                $keys[self::key($item->path())] = true;
            }
        }

        return $keys;
    }

    private static function key(string $path): string
    {
        return hash('md5', $path, true);
    }
}
