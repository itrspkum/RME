<?php

namespace App\Jobs;

use App\Models\Encounter;
use App\Models\User;
use App\Services\Satusehat\SatusehatDispatcherService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncEncounterToSatusehatJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $encounterId,
        public readonly ?int $triggeredByUserId = null,
    ) {
    }

    public function handle(SatusehatDispatcherService $dispatcher): void
    {
        $encounter = Encounter::query()->find($this->encounterId);
        if (! $encounter) {
            return;
        }

        $actor = $this->triggeredByUserId ? User::query()->find($this->triggeredByUserId) : null;
        $dispatcher->syncEncounterBundle($encounter, $actor);
    }
}
