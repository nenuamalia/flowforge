<?php

namespace App\Http\Controllers;

use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Models\StepLog;
use App\Jobs\RunWorkflowJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class WorkflowController extends Controller
{
    public function index()
    {
        return Workflow::all();
    }

    public function store(Request $request)
    {
        $workflow = Workflow::create([
            'name' => $request->name,
            'steps' => $request->steps
        ]);

        return response()->json($workflow);
    }

    public function run($id)
    {
        RunWorkflowJob::dispatch($id);

        return response()->json([
            'message' => "Workflow execution started"
        ]);
    }

    public function runs(Request $request, $id)
    {
        $query = WorkflowRun::with('logs')->where('workflow_id', $id);

        // filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // pagination
        $limit = $request->get('limit', 10);

        $runs = $query->latest()->paginate($limit);

        return response()->json($runs);
    }
}
