<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Workflow extends Model
{
    protected $fillable = ['name', 'steps'];

    protected $casts = ['steps' => 'array'];

    public function runs()
    {
        return $this->hasMany(WorkflowRun::class);
    }
}
