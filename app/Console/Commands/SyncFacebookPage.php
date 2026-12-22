<?php

namespace App\Console\Commands;

use App\Services\FacebookPageSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SyncFacebookPage extends Command
{
    protected $signature = 'facebook:sync';
    protected $description = 'Retrieve recent publications from the parish Facebook Page.';

    public function handle(FacebookPageSyncService $service): int
    {
        try {
            $result = $service->sync();
            Cache::forget('facebook_page_sync_last_error');
            Cache::put('facebook_page_sync_last_at', now()->toIso8601String());
            Cache::put('facebook_page_sync_last_result', $result);
            $this->info(sprintf('Facebook checked: %d; new: %d; updated: %d.', $result['checked'], $result['created'], $result['updated']));
            return self::SUCCESS;
        } catch (Throwable $exception) {
            Cache::put('facebook_page_sync_last_error', $exception->getMessage());
            report($exception);
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
