<?php
namespace App\Http\Controllers;
use App\Models\{Project,ProjectModule,ProjectAction,SubModule}; use Illuminate\Http\Request;
class ProjectController extends Controller{
 public function index(){return Project::withCount(['modules','documents'])->latest()->get();}
 public function show(Project $project){return $project->load('modules.subModules','actions.assignee','documents.latestComment');}
 public function store(Request $r){$data=$r->validate(['name'=>'required','description'=>'nullable']); $data['status']='active'; $data['created_by']=$r->user()->id; return Project::create($data);}
 public function update(Request $r,Project $project){$project->update($r->only(['name','description','status'])); return $project;}
 public function destroy(Project $project){$project->delete(); return ['message'=>'Project archived'];}
 public function modules(Project $project){return $project->modules()->with('subModules')->orderBy('sort_order')->get();}
 public function storeModule(Request $r,Project $project){$data=$r->validate(['name'=>'required','description'=>'nullable']); $data['project_id']=$project->id; return ProjectModule::create($data)->load('subModules');}
 public function storeSubModule(Request $r,Project $project,ProjectModule $module){abort_unless($module->project_id===$project->id,404); $data=$r->validate(['name'=>'required','description'=>'nullable']); $data['project_module_id']=$module->id; return SubModule::create($data);}
 public function actions(Project $project){return $project->actions()->with(['assignee','module','subModule'])->latest()->get();}
 public function storeAction(Request $r,Project $project){$data=$r->validate(['title'=>'required','description'=>'nullable','status'=>'nullable','project_module_id'=>'required|exists:project_modules,id','sub_module_id'=>'required|exists:sub_modules,id','assigned_to'=>'nullable','due_date'=>'nullable|date']); $module=ProjectModule::findOrFail($data['project_module_id']); $sub=SubModule::findOrFail($data['sub_module_id']); abort_unless($module->project_id===$project->id && $sub->project_module_id===$module->id,422); $data['project_id']=$project->id; $data['status']=$data['status']??'New'; return ProjectAction::create($data)->load(['assignee','module','subModule']);}
 public function updateAction(Request $r,ProjectAction $action){$data=$r->validate(['title'=>'sometimes','description'=>'nullable','status'=>'sometimes','project_module_id'=>'sometimes|exists:project_modules,id','sub_module_id'=>'sometimes|exists:sub_modules,id','assigned_to'=>'nullable','due_date'=>'nullable|date']); if(isset($data['sub_module_id'])){$sub=SubModule::findOrFail($data['sub_module_id']); if(isset($data['project_module_id'])) abort_unless($sub->project_module_id==(int)$data['project_module_id'],422); } $action->update($data); return $action->load(['assignee','module','subModule']);}
}
