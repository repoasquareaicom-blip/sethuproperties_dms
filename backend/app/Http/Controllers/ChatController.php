<?php
namespace App\Http\Controllers;
use App\Models\{ChatMessage,ChatTopic}; use Illuminate\Http\Request;
use App\Services\AiInsightService;
class ChatController extends Controller{
 public function topics(Request $r){return ChatTopic::with('creator')->when($r->project_id,fn($q)=>$q->where('project_id',$r->project_id))->when($r->status&&$r->status!=='all',fn($q)=>$q->where('status',$r->status))->latest()->get();}
 public function createTopic(Request $r){$data=$r->validate(['title'=>'required|string|max:120','project_id'=>'nullable|exists:projects,id']); $title=trim($data['title']); $projectId=$data['project_id']??null; $existing=ChatTopic::where('title',$title)->where(function($q)use($projectId){$projectId?$q->where('project_id',$projectId):$q->whereNull('project_id');})->first(); abort_if($existing,422,'Topic already exists.'); return ChatTopic::create(['project_id'=>$projectId,'title'=>$title,'status'=>'active','created_by'=>$r->user()->id]);}
 public function closeTopic(ChatTopic $topic){$topic->update(['status'=>'closed','closed_at'=>now()]); return $topic;}
 public function reopenTopic(ChatTopic $topic){$topic->update(['status'=>'active','closed_at'=>null]); return $topic;}
 public function aiSummary(ChatTopic $topic, AiInsightService $ai){try{return $ai->summarizeChatTopic($topic);}catch(\Throwable $error){return response()->json(['message'=>$error->getMessage()],422);}}
 public function index(Request $r){return ChatMessage::with('user')->when($r->project_id,fn($q)=>$q->where('project_id',$r->project_id))->where('topic',$r->topic ?: 'general')->latest()->take(100)->get()->values();}
 public function store(Request $r){$data=$r->validate(['body'=>'required','topic'=>'required','project_id'=>'nullable']); $title=trim($data['topic']); $projectId=$data['project_id']??null; $topic=ChatTopic::where('title',$title)->where(function($q)use($projectId){$projectId?$q->where('project_id',$projectId):$q->whereNull('project_id');})->first(); if(!$topic){$topic=ChatTopic::create(['project_id'=>$projectId,'title'=>$title,'status'=>'active','created_by'=>$r->user()->id]);} abort_if($topic->status==='closed',422,'This topic is closed.'); return ChatMessage::create(['body'=>$data['body'],'topic'=>$title,'project_id'=>$projectId,'user_id'=>$r->user()->id])->load('user');}
}
