<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanExportFiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'exports:clean';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete export files older than 24 hours';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $disk = Storage::disk('exports');
        $files = $disk->files();
        $now = time();
        $count = 0;

        foreach ($files as $file) {
            $lastModified = $disk->lastModified($file);
            // 24 hours = 86400 seconds
            if (($now - $lastModified) > 86400) {
                $disk->delete($file);
                $count++;
            }
        }

        $this->info("Successfully deleted {$count} expired export files.");
        return 0;
    }
}
