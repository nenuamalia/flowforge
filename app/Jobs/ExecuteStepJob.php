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

class ExecuteStepJob implements ShouldQueue
{
    use Dispatchable, Queueable, InteractsWithQueue, SerializesModels;

    protected $runId;
    protected $step;

    /**
     * Create a new job instance.
     */
    public function __construct($runId, $step)
    {
        $this->runId = $runId;
        $this->step = $step;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        \Log::info('EXECUTING STEP', $this->step);

        // prevent duplicate execution
        $alreadyExecuted = StepLog::where('workflow_run_id', $this->runId)
            ->where('step_id', $this->step['id'])
            ->exists();

        if ($alreadyExecuted) {
            return;
        }

        $maxRetries = $this->step['retry'] ?? 1;
        $attempt = 0;
        $success = false;

        while ($attempt < $maxRetries && !$success) {
            try {
                $attempt++;

                // execute step
                if ($this->step['type'] === 'http') {
                    Http::get($this->step['url'])->throw();
                }

                if ($this->step['type'] === 'delay') {
                    sleep($this->step['duration'] / 1000);
                }

                // create success log
                StepLog::create([
                    'workflow_run_id' => $this->runId,
                    'step_id' => $this->step['id'],
                    'step_type' => $this->step['type'],
                    'status' => 'success',
                    'message' => 'Step executed successfully',
                ]);

                $success = true;

                // trigger next step
                $this->dispatchNextSteps();

                $this->checkIfWorkflowCompleted();
            } catch (\Exception $e) {
                if ($attempt >= $maxRetries) {
                    // create failed log
                    StepLog::create([
                        'workflow_run_id' => $this->runId,
                        'step_id' => $this->step['id'],
                        'step_type' => $this->step['type'],
                        'status' => 'failed',
                        'message' => "Failed after {$attempt} attempts: " . $e->getMessage(),
                    ]);

                    $this->checkIfWorkflowCompleted();
                }

                // exponential backoff
                if ($attempt < $maxRetries) {
                    sleep(pow(2, $attempt));
                }
            }
        }
    }

    protected function dispatchNextSteps()
    {
        \Log::info('DISPATCHING NEXT STEPS');

        $run = WorkflowRun::with('workflow')->find($this->runId);
        $workflow = $run->workflow;

        \Log::info('WORKFLOW RAW', [$workflow->getAttributes()['steps']]);
        \Log::info('WORKFLOW PARSED', $workflow->steps);

        foreach ($workflow->steps as $step) {
            \Log::info('LOGGING STEP', ['current_step_id' => $this->step['id'], 'checking_step_id' => $step['id']]);

            $dependencies = $step['depends_on'] ?? [];

            if (empty($dependencies)) {
                continue;
            }

            if (!in_array($this->step['id'], $dependencies)) {
                continue;
            }

            $completed = StepLog::where('workflow_run_id', $this->runId)
                ->whereIn('step_id', $dependencies)
                ->where('status', 'success')
                ->count();

            if ($completed === count($dependencies)) {
                $alreadyQueued = StepLog::where('workflow_run_id', $this->runId)
                    ->where('step_id', $step['id'])
                    ->exists();

                if (!$alreadyQueued) {
                    ExecuteStepJob::dispatch($this->runId, $step);
                }
            }
        }
    }

    protected function checkIfWorkflowCompleted()
    {
        $run = WorkflowRun::with('workflow')->find($this->runId);
        $totalSteps = count($run->workflow->steps);

        $completed = StepLog::where('workflow_run_id', $this->runId)
            ->where('status', 'success')
            ->count();

        if ($completed === $totalSteps) {
            $run->update([
                'status' => 'completed'
            ]);
        }
    }
}
