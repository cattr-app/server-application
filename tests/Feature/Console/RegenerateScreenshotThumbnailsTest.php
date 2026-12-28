<?php

namespace Tests\Feature\Console;

use App\Contracts\ScreenshotService;
use App\Jobs\GenerateScreenshotThumbnail;
use App\Models\TimeInterval;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Facades\IntervalFactory;
use Tests\TestCase;

class RegenerateScreenshotThumbnailsTest extends TestCase
{
    public static function disks(): array
    {
        return ['local' => ['local'], 's3' => ['s3']];
    }

    private function useDisk(string $disk): ScreenshotService
    {
        config(['filesystems.default' => $disk]);
        Storage::fake($disk);

        return app(ScreenshotService::class);
    }

    private function putScreenshot(ScreenshotService $service, int $id): void
    {
        Storage::put(
            $service->getScreenshotPath($id),
            UploadedFile::fake()->image('s.jpg', 640, 360)->getContent()
        );
    }

    #[DataProvider('disks')]
    public function test_missing_thumbnail_is_regenerated(string $disk): void
    {
        $service = $this->useDisk($disk);
        $interval = IntervalFactory::create();
        $this->putScreenshot($service, $interval->id);
        Queue::fake();

        $this->artisan('cattr:screenshots:thumbnails')->assertSuccessful();

        Queue::assertPushedOn(GenerateScreenshotThumbnail::BACKFILL_QUEUE, GenerateScreenshotThumbnail::class);
        Queue::assertPushed(GenerateScreenshotThumbnail::class, 1);

        // The job the command queued (not a hand-made one) restores this interval's thumbnail
        Queue::pushed(GenerateScreenshotThumbnail::class)->first()->handle($service);
        Storage::assertExists($service->getThumbPath($interval->id));
    }

    #[DataProvider('disks')]
    public function test_existing_thumbnail_and_missing_screenshot_are_skipped(string $disk): void
    {
        $service = $this->useDisk($disk);
        $withThumb = IntervalFactory::create();
        $this->putScreenshot($service, $withThumb->id);
        $service->createThumbnail($withThumb->id);
        IntervalFactory::create(); // no screenshot at all
        Queue::fake();

        $this->artisan('cattr:screenshots:thumbnails')->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_dry_run_dispatches_nothing(): void
    {
        $service = $this->useDisk('local');
        $interval = IntervalFactory::create();
        $this->putScreenshot($service, $interval->id);
        Queue::fake();

        $this->artisan('cattr:screenshots:thumbnails --dry-run')
            ->expectsOutput('Found 1 screenshots without a thumbnail.')
            ->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_failed_dispatch_does_not_stop_the_scan(): void
    {
        $service = $this->useDisk('local');
        $first = IntervalFactory::create();
        $second = IntervalFactory::create();
        // The sync queue builds the thumbnail inline: the first screenshot is not an image
        Storage::put($service->getScreenshotPath($first->id), 'not an image');
        $this->putScreenshot($service, $second->id);
        config(['queue.default' => 'sync']);

        $this->artisan('cattr:screenshots:thumbnails')->assertFailed();

        Storage::assertMissing($service->getThumbPath($first->id));
        Storage::assertExists($service->getThumbPath($second->id));
    }

    public function test_soft_deleted_interval_is_skipped(): void
    {
        $service = $this->useDisk('local');
        $interval = IntervalFactory::create();
        $this->putScreenshot($service, $interval->id);
        // As Task::boot() does: a bulk delete, which skips the model events that remove the files
        TimeInterval::whereKey($interval->id)->delete();
        Queue::fake();

        $this->artisan('cattr:screenshots:thumbnails')->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_job_skips_an_interval_deleted_after_it_was_queued(): void
    {
        $service = $this->useDisk('local');
        $interval = IntervalFactory::create();
        $this->putScreenshot($service, $interval->id);
        TimeInterval::whereKey($interval->id)->delete();

        (new GenerateScreenshotThumbnail($interval->id))->handle($service);

        Storage::assertMissing($service->getThumbPath($interval->id));
    }
}
