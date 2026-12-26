<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class BackupInspectionDatabase extends Command
{
    protected $signature = 'inspection:backup-db {--keep=14 : Jumlah hari retensi file backup}';

    protected $description = 'Backup database MySQL inspection_vision secara aman ke storage privat';

    public function handle(): int
    {
        $connection = config('database.default');
        if (! in_array($connection, ['mysql', 'mariadb'], true)) {
            $this->error("Backup otomatis hanya mendukung koneksi mysql/mariadb (aktif: {$connection}).");
            return self::FAILURE;
        }

        $cfg = config("database.connections.{$connection}", []);
        $host = (string) ($cfg['host'] ?? '127.0.0.1');
        $port = (string) ($cfg['port'] ?? '3306');
        $database = (string) ($cfg['database'] ?? '');
        $username = (string) ($cfg['username'] ?? '');
        $password = (string) ($cfg['password'] ?? '');

        if ($database === '' || $username === '') {
            $this->error('Konfigurasi DB_DATABASE atau DB_USERNAME kosong.');
            return self::FAILURE;
        }

        $backupDir = storage_path('app/private/backups');
        File::ensureDirectoryExists($backupDir);

        $timestamp = now()->format('Ymd_His');
        $sqlPath = "{$backupDir}/{$database}_{$timestamp}.sql";

        $args = [
            'mysqldump',
            '--single-transaction',
            '--quick',
            '--routines=false',
            '--triggers=false',
            "--host={$host}",
            "--port={$port}",
            "--user={$username}",
            $database,
        ];

        $process = new Process($args, null, $password !== '' ? ['MYSQL_PWD' => $password] : null);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            Log::channel('security')->error('db.backup_failed', [
                'database' => $database,
                'error' => trim($process->getErrorOutput()),
            ]);
            $this->error('Backup gagal: '.trim($process->getErrorOutput()));
            return self::FAILURE;
        }

        $outputPath = $sqlPath;
        if (function_exists('gzencode')) {
            $outputPath = "{$sqlPath}.gz";
            File::put($outputPath, gzencode($process->getOutput(), 6));
        } else {
            File::put($outputPath, $process->getOutput());
        }

        $keepDays = max(1, (int) $this->option('keep'));
        $cutoff = now()->subDays($keepDays)->getTimestamp();
        $pruned = 0;

        foreach (File::files($backupDir) as $file) {
            if ($file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
                $pruned += 1;
            }
        }

        Log::channel('security')->info('db.backup_completed', [
            'database' => $database,
            'file' => basename($outputPath),
            'size_bytes' => File::size($outputPath),
            'pruned' => $pruned,
        ]);

        $this->info('Backup berhasil disimpan: '.basename($outputPath));
        return self::SUCCESS;
    }
}
