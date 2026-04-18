<?php

use App\Http\Controllers\WorkflowController;

Route::get('/workflows', function () {
    return 'Workflows';
});
Route::post('/workflows', [WorkflowController::class, 'store']);
Route::post('/workflows/{id}/run', [WorkflowController::class, 'run']);
Route::get('/workflows/{id}/runs', [WorkflowController::class, 'runs']);


