<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PdfCleanupCommand extends Command
{
    protected $signature = 'pdf:cleanup';

    protected $description = 'Limpar PDFs com mais de 7 dias';

    public function handle(): int
    {
        $directory = 'pdfs/relatorios';
        $files = Storage::files($directory);
        $deleted = 0;

        foreach ($files as $file) {
            if (Storage::lastModified($file) < now()->subDays(7)->timestamp) {
                Storage::delete($file);
                $deleted++;
            }
        }

        $this->info("Eliminados {$deleted} PDFs antigos.");

        return self::SUCCESS;
    }
}
