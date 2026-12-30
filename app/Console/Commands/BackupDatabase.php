<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'tm:backup';

    protected $description = 'Dump the database to storage/backups (schedule daily; sync off-site separately)';

    public function handle(): int
    {
        $dir = storage_path('backups');
        @mkdir($dir, 0750, true);
        $db = config('database.connections.mysql.database');
        $file = "$dir/tastemafia-".now()->format('Ymd-His').'.sql.gz';
        $sock = env('DB_SOCKET');
        $host = $sock ? "--socket=$sock" : '--host='.env('DB_HOST', '127.0.0.1').' --port='.env('DB_PORT', '3306');
        $cmd = 'mysqldump --user='.escapeshellarg(env('DB_USERNAME', 'root'))." $host ".escapeshellarg($db).' | gzip > '.escapeshellarg($file);
        exec($cmd, $o, $rc);
        if ($rc !== 0) {
            $this->error('mysqldump failed');

            return 1;
        }
        // prune older than 14 days
        foreach (glob("$dir/*.sql.gz") as $f) {
            if (filemtime($f) < now()->subDays(14)->timestamp) {
                unlink($f);
            }
        }
        $this->info("Backup: $file");

        return 0;
    }
}
