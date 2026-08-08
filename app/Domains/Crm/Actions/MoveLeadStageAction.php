<?php

namespace App\Domains\Crm\Actions;

use App\Domains\Crm\Models\Lead;
use App\Domains\Crm\Services\PipelineService;

final class MoveLeadStageAction
{
    public function __construct(
        private readonly PipelineService $pipelineService,
    ) {}

    public function execute(Lead $lead, int $stageId): Lead
    {
        return $this->pipelineService->moveToStage($lead, $stageId);
    }
}
