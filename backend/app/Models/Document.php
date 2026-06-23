<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model; use Illuminate\Database\Eloquent\SoftDeletes; use Illuminate\Support\Facades\Storage;
class Document extends Model{
 use SoftDeletes;
 protected $fillable=['project_id','folder_id','project_module_id','sub_module_id','title','original_name','path','mime','size','status','version_number','uploaded_by'];
 protected $appends=['view_url','download_url','size_label'];
 public function uploader(){return $this->belongsTo(User::class,'uploaded_by');}
 public function folder(){return $this->belongsTo(Folder::class);}
 public function comments(){return $this->hasMany(DocumentComment::class)->latest();}
 public function latestComment(){return $this->hasOne(DocumentComment::class)->latestOfMany();}
 public function versions(){return $this->hasMany(DocumentVersion::class)->latest('version_number');}
 public function getViewUrlAttribute(){return url('/api/documents/'.$this->id.'/view');}
 public function getDownloadUrlAttribute(){return url('/api/documents/'.$this->id.'/download');}
 public function getSizeLabelAttribute(){
   $bytes=(int)$this->size; if($bytes>=1048576) return round($bytes/1048576,2).' MB'; if($bytes>=1024) return round($bytes/1024,1).' KB'; return $bytes.' B';
 }
}
