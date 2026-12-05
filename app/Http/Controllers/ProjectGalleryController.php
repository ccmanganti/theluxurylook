<?php
namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\{ProjectGallery,PortfolioMedia};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\Rule;

final class ProjectGalleryController
{
    private function editor(Request $r): void {abort_unless($r->user()?->is_admin,403,'Administrator access required.');}
    public function index(Request $r,Project $project)
    {
        $this->editor($r);return response()->json(ProjectGallery::snapshot($project,(int)$r->query('page',1)));
    }
    public function upload(Request $r,Project $project)
    {
        $this->editor($r);
        $d=$r->validate(['photo'=>['required','file','image','mimes:jpg,jpeg,png,webp','max:30720'],'upload_id'=>['required','uuid']]);
        $path=null;
        try{
            $snapshot=DB::transaction(function()use($project,$d,&$path){
                $p=Project::whereKey($project->getKey())->lockForUpdate()->firstOrFail();$rows=ProjectGallery::rows($p);
                foreach($rows as $row)if(($row['client_upload_id']??null)===$d['upload_id'])return ProjectGallery::snapshot($p,(int)ceil(count($rows)/24));
                $path=Storage::disk('public')->putFile('projects/gallery/'.$p->getKey(),$d['photo'],['visibility'=>'public']);
                abort_unless($path,507,'The server could not write the photo. Check storage permissions or free disk space.');
                $rows[]=['upload'=>$path,'alt'=>'','caption'=>'','client_upload_id'=>$d['upload_id']];
                ProjectGallery::saveRows($p,$rows);
                return ProjectGallery::snapshot($p,(int)ceil(count($rows)/24));
            });
        }catch(\Throwable $e){
            // Preserve referenced files even if an upload response is interrupted.
            if($path&&!collect(ProjectGallery::rows($project->fresh()??$project))->contains(fn($row)=>($row['upload']??null)===$path))Storage::disk('public')->delete($path);
            throw $e;
        }
        return response()->json($snapshot);
    }
    public function change(Request $r,Project $project)
    {
        $this->editor($r);
        $d=$r->validate(['version'=>['required','string','size:64'],'action'=>['required',Rule::in(['remove','move','details','link','cover','cover-url','clear-cover'])],
            'index'=>['nullable','integer','min:0'],'position'=>['nullable','integer','min:1'],'url'=>['nullable','url:http,https','max:2048'],'alt'=>['nullable','string','max:250'],'caption'=>['nullable','string','max:250'],'page'=>['nullable','integer','min:1']]);
        return response()->json(DB::transaction(function()use($project,$d){
            $p=Project::whereKey($project->getKey())->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals(ProjectGallery::version($p),$d['version']),409,'The gallery changed in another window. Refresh and try again.');
            $rows=ProjectGallery::rows($p);$a=$d['action'];$i=$d['index']??null;
            if(in_array($a,['remove','move','details','cover'],true))abort_unless($i!==null&&isset($rows[$i]),422,'Photo not found.');
            if($a==='remove')array_splice($rows,$i,1);
            elseif($a==='move'){
                $pos=$d['position']??0;abort_unless($pos>=1&&$pos<=count($rows),422,'Enter a valid position.');
                $item=array_splice($rows,$i,1);array_splice($rows,$pos-1,0,$item);
            }elseif($a==='details'){$rows[$i]['alt']=$d['alt']??'';$rows[$i]['caption']=$d['caption']??'';}
            elseif($a==='link'){abort_unless(!empty($d['url']),422,'Enter a photo URL.');$rows[]=['url'=>$d['url'],'alt'=>$d['alt']??'','caption'=>$d['caption']??''];}
            elseif($a==='cover'){
                $row=$rows[$i];abort_unless(PortfolioMedia::url($row['upload']??null,$row['url']??null),422,'Photo unavailable.');
                $p->update(['cover_upload'=>$row['upload']??null,'cover_image'=>$row['url']??null,'seo_image_alt'=>$row['alt']??null]);
            }elseif($a==='cover-url'){
                abort_unless(!empty($d['url']),422,'Enter a cover URL.');$p->update(['cover_upload'=>null,'cover_image'=>$d['url'],'seo_image_alt'=>$d['alt']??null]);
            }elseif($a==='clear-cover')$p->update(['cover_upload'=>null,'cover_image'=>null,'seo_image_alt'=>null]);
            if(in_array($a,['remove','move','details','link'],true))ProjectGallery::saveRows($p,$rows);
            return ProjectGallery::snapshot($p,$d['page']??1);
        }));
    }
    public function thumb(Request $r,Project $project,string $photo)
    {
        $this->editor($r);
        // Stable, project-scoped IDs keep thumbnail URLs unchanged during reordering/uploads.
        $path=null;
        foreach([$project->cover_upload,...array_column(ProjectGallery::rows($project),'upload')] as $candidate){
            if(is_string($candidate)&&hash_equals(hash('sha256',$candidate),$photo)){$path=$candidate;break;}
        }
        $file=ProjectGallery::file($path);abort_unless($file,404);
        $thumb=ProjectGallery::thumbnail($file);abort_unless($thumb,404);
        return response()->file($thumb,['Content-Type'=>'image/jpeg','Cache-Control'=>'private, max-age=3600','X-Content-Type-Options'=>'nosniff']);
    }
}
