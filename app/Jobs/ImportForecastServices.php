<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\ForecastServiceCsvImporter;
use Filament\Notifications\Events\DatabaseNotificationsSent;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImportForecastServices implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected string $disk,
        protected string $path,
        protected ?int $dealerId = null,
        protected ?User $notifyUser = null,
    ) {}

    public function handle(ForecastServiceCsvImporter $importer): void
    {
        try {
            $result = $importer->import(
                Storage::disk($this->disk)->path($this->path),
                $this->dealerId,
            );

            $duplicateSummary = $result['duplicates'] > 0
                ? " Duplicates found: {$result['duplicates']}. Updated existing records: {$result['updated']}. Skipped unchanged duplicates: {$result['skipped']}."
                : '';

            $this->notify(
                $result['duplicates'] > 0 ? 'Forecast import completed with duplicates.' : 'Forecast import completed.',
                "Imported {$result['imported']} rows. Failed {$result['failed']} rows. Rows without mobile numbers were marked as No Contact Number.{$duplicateSummary}",
                'success',
            );
        } catch (Throwable $exception) {
            $this->notify(
                'Forecast import failed.',
                $exception->getMessage(),
                'danger',
            );

            throw $exception;
        } finally {
            Storage::disk($this->disk)->delete($this->path);
        }
    }

    protected function notify(string $title, string $body, string $status): void
    {
        if (! $this->notifyUser || ! Schema::hasTable('notifications')) {
            return;
        }

        $notification = Notification::make()
            ->title($title)
            ->body($body);

        match ($status) {
            'success' => $notification->success(),
            'danger' => $notification->danger(),
            default => $notification->info(),
        };

        $this->notifyUser->notifyNow($notification->toDatabase());
        DatabaseNotificationsSent::dispatch($this->notifyUser);
        $notification->broadcast($this->notifyUser);
    }
}
