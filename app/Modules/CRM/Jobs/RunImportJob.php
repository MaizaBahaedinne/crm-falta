<?php

declare(strict_types=1);

namespace App\Modules\CRM\Jobs;

use App\Core\Shared\Jobs\TenantAwareJob;
use App\Modules\CRM\Import\ImportProcessor;
use App\Modules\CRM\Models\Import;

/** Import CSV volumineux, traité par la file « database ». */
class RunImportJob extends TenantAwareJob
{
    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(public readonly int $importId)
    {
        parent::__construct();
    }

    protected function handleForTenant(): void
    {
        $import = Import::query()->find($this->importId);

        if ($import === null || $import->status !== Import::STATUS_QUEUED) {
            return;
        }

        app(ImportProcessor::class)->run($import);
    }
}
