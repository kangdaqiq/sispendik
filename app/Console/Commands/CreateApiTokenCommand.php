<?php

namespace App\Console\Commands;

use App\Models\ApiToken;
use Illuminate\Console\Command;

class CreateApiTokenCommand extends Command
{
    protected $signature = 'api:token {name : Nama aplikasi klien} {--days= : Masa berlaku token dalam hari (opsional)}';

    protected $description = 'Buat API token baru untuk aplikasi eksternal';

    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));
        $days = $this->option('days');
        $expiresAt = ($days !== null && is_numeric($days) && (int) $days > 0)
            ? now()->addDays((int) $days)
            : null;

        [$token, $plainText] = ApiToken::issue($name, $expiresAt);

        $this->info("API Token berhasil dibuat untuk '{$token->name}' (ID: {$token->id}).");
        $this->line("Token: {$plainText}");
        $this->warn('Simpan token ini sekarang. Token tidak akan ditampilkan lagi.');

        return self::SUCCESS;
    }
}
