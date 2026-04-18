<?php

namespace App\Jobs;

use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Models\StepLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class RunWorkflowJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $workflowId;

    /**
     * Create a new job instance.
     */
    public function __construct($workflowId)
    {
        $this->workflowId = $workflowId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $workflow = Workflow::findOrFail($this->workflowId);

        $run = WorkflowRun::create([
            'workflow_id' => $workflow->id,
            'status' => 'running'
        ]);

        $steps = $workflow->steps;

        foreach ($steps as $step) {
            if (empty($step['depends_on'])) {
                ExecuteStepJob::dispatch($run->id, $step);
            }
        }
    }
}
