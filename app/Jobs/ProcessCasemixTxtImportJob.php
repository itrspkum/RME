<?php

namespace App\Jobs;

use App\Models\CasemixImport;
use App\Services\Casemix\TxtParserService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessCasemixTxtImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;
    public int $tries = 2;

    public function __construct(
        public readonly int $importId,
        public readonly int $chunkSize = 250
    ) {
    }

    public function handle(TxtParserService $parserService): void
    {
        $import = CasemixImport::query()->find($this->importId);
        if (!$import) {
            return;
        }

        $parserService->processImport($import, $this->chunkSize);
    }
}
