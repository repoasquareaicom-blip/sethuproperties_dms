<?php
namespace App\Http\Controllers;
use App\Models\User; use Illuminate\Http\Request;
class UserController extends Controller{
 public function index(){return User::latest()->get();}
 public function store(Request $r){$this->authorizeAdmin($r); $data=$r->validate(['name'=>'required','email'=>'required|email|unique:users','password'=>'required|min:6','role'=>'required|in:super_admin,admin,member']); $data['status']=true; return User::create($data);}
 public function update(Request $r,User $user){$this->authorizeAdmin($r); $data=$r->only(['name','role','status']); $user->update($data); return $user;}
 public function destroy(Request $r,User $user){$this->authorizeAdmin($r); $user->update(['status'=>false]); return ['message'=>'User disabled'];}
 private function authorizeAdmin(Request $r){abort_unless(in_array($r->user()->role,['super_admin','admin']),403,'Admin only');}
}
