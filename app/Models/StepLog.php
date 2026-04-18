<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StepLog extends Model
{
    protected $fillable = [
        'workflow_run_id',
        'step_id',
        'step_type',
        'status',
        'message'
    ];
}
