<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\UserController;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'DMS API running'
    ]);
});

Route::post('/login',[AuthController::class,'login']);
Route::middleware('auth:sanctum')->group(function(){
    Route::get('/me',[AuthController::class,'me']);
    Route::post('/logout',[AuthController::class,'logout']);
    Route::apiResource('/users',UserController::class)->only(['index','store','update','destroy']);
    Route::apiResource('/projects',ProjectController::class)->only(['index','store','show','update','destroy']);
    Route::get('/projects/{project}/modules',[ProjectController::class,'modules']);
    Route::post('/projects/{project}/modules',[ProjectController::class,'storeModule']);
    Route::post('/projects/{project}/modules/{module}/sub-modules',[ProjectController::class,'storeSubModule']);
    Route::get('/projects/{project}/actions',[ProjectController::class,'actions']);
    Route::post('/projects/{project}/actions',[ProjectController::class,'storeAction']);
    Route::patch('/actions/{action}',[ProjectController::class,'updateAction']);
    Route::get('/folders',[DocumentController::class,'folders']);
    Route::post('/folders',[DocumentController::class,'createFolder']);
    Route::get('/documents',[DocumentController::class,'index']);
    Route::post('/documents',[DocumentController::class,'store']);
    Route::get('/documents/{document}',[DocumentController::class,'show']);
    Route::post('/documents/{document}/ai-summary',[DocumentController::class,'aiSummary']);
    Route::get('/documents/{document}/view',[DocumentController::class,'view']);
    Route::get('/documents/{document}/download',[DocumentController::class,'download']);
    Route::post('/documents/{document}/replace',[DocumentController::class,'replace']);
    Route::post('/documents/{document}/comments',[DocumentController::class,'comment']);
    Route::post('/documents/{document}/archive',[DocumentController::class,'archive']);
    Route::post('/documents/{document}/restore',[DocumentController::class,'restore']);
    Route::post('/documents/{document}/delete',[DocumentController::class,'delete']);
    Route::get('/chat/topics',[ChatController::class,'topics']);
    Route::post('/chat/topics',[ChatController::class,'createTopic']);
    Route::post('/chat/topics/{topic}/close',[ChatController::class,'closeTopic']);
    Route::post('/chat/topics/{topic}/reopen',[ChatController::class,'reopenTopic']);
    Route::post('/chat/topics/{topic}/ai-summary',[ChatController::class,'aiSummary']);
    Route::get('/chat',[ChatController::class,'index']);
    Route::post('/chat',[ChatController::class,'store']);
    
});
