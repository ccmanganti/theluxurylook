<?php
namespace App\Support;

use App\Models\Project;
use Illuminate\Support\Facades\Storage;

final class ProjectGallery
{
    public static function rows(Project $p): array
    {
        $rows=array_values(array_filter($p->gallery??[],'is_array'));
        foreach($p->gallery_uploads??[] as $path)if(is_string($path)&&$path!=='')$rows[]=['upload'=>$path];
        return $rows;
    }
    public static function version(Project $p): string
    {
        return hash('sha256',json_encode([$p->gallery,$p->gallery_uploads,$p->cover_upload,$p->cover_image,$p->seo_image_alt,$p->before_gallery],JSON_THROW_ON_ERROR));
    }
    public static function file(?string $path): ?string
    {
        if(!$path||!preg_match('~^projects/(covers|gallery|comparisons)/[a-zA-Z0-9._/-]+$~D',$path)||str_contains($path,'..'))return null;
        $disk=Storage::disk('public');$root=realpath($disk->path(''));$file=realpath($disk->path($path));
        return $root&&$file&&str_starts_with($file,$root.DIRECTORY_SEPARATOR)&&is_file($file)?$file:null;
    }
    public static function photo(Project $p,array $row,string $id,string $version): array
    {
        $path=$row['upload']??null;
        $url=PortfolioMedia::url($path,$row['url']??null);
        $file=self::file($path);
        return ['id'=>$id,'url'=>$url,'local'=>(bool)$path,'available'=>$path?(bool)$file:(bool)$url,
            'thumb'=>$file?self::thumbnailUrl($p,$path,$file):null,
            'alt'=>(string)($row['alt']??''),'caption'=>(string)($row['caption']??'')];
    }
    public static function thumbnailUrl(Project $p,string $path,string $file): string
    {
        return route('cms.gallery.thumb',['project'=>$p,'photo'=>hash('sha256',$path),'v'=>filemtime($file).'-'.filesize($file)],false);
    }

    public static function adminCover(Project $p): ?string
    {
        $file=self::file($p->cover_upload);
        return $file?self::thumbnailUrl($p,$p->cover_upload,$file):null;
    }

    public static function snapshot(Project $p,int $page=1): array
    {
        $rows=self::rows($p);$v=self::version($p);$pages=max(1,(int)ceil(count($rows)/24));$page=max(1,min($pages,$page));
        $items=[];foreach(array_slice($rows,($page-1)*24,24,true) as $i=>$row)$items[]=self::photo($p,$row,(string)$i,$v);
        return ['items'=>$items,'cover'=>self::photo($p,['upload'=>$p->cover_upload,'url'=>$p->cover_image,'alt'=>$p->seo_image_alt],'cover',$v),
            'page'=>$page,'pages'=>$pages,'total'=>count($rows),'version'=>$v,'max_bytes'=>self::uploadLimit()];
    }
    /** No application byte cap: report only the effective web PHP request ceiling. Null means no reported ceiling. */
    public static function uploadLimit(): ?int
    {
        $bytes=static function(string $v):int{
            $v=trim($v);return (int)((float)$v*match(strtolower(substr($v,-1))){'g'=>1073741824,'m'=>1048576,'k'=>1024,default=>1});
        };
        if (!filter_var(ini_get('file_uploads'),FILTER_VALIDATE_BOOLEAN)) return 0;
        $upload=$bytes((string)ini_get('upload_max_filesize'));$post=$bytes((string)ini_get('post_max_size'));
        $limit=min($upload>0?$upload:PHP_INT_MAX,$post>0?max(0,$post-65536):PHP_INT_MAX);
        return $limit===PHP_INT_MAX?null:$limit;
    }
    public static function saveRows(Project $p,array $rows): void
    {
        // Preserve old positional comparison pairs before moving/removing photos.
        $before=$p->before_gallery??[];$old=$p->approved_gallery_items;$original=self::rows($p);
        foreach($before as $i=>&$pair){
            if(!is_array($pair)||!empty($pair['after_upload'])||!empty($pair['after_url'])||!empty($pair['after_unassigned']))continue;
            $after=$old[$i]['url']??null;
            if(!$after){$pair['after_unassigned']=true;continue;}
            foreach($original as $row){
                if(PortfolioMedia::url($row['upload']??null,$row['url']??null)!==$after)continue;
                if(!empty($row['upload']))$pair['after_upload']=$row['upload'];else $pair['after_url']=$after;
                break;
            }
        }
        unset($pair);
        $p->forceFill(['gallery'=>array_values($rows),'gallery_uploads'=>[],'before_gallery'=>$before]);
        // An intentionally empty gallery must not silently bring back old review photos.
        if(!$rows)$p->hide_preview_gallery=true;
        $p->save();
    }
    public static function thumbnail(string $file): ?string
    {
        $size=@getimagesize($file);
        if(!$size||$size[0]<1||$size[1]<1||$size[0]*$size[1]>25000000||filesize($file)>32*1024*1024||!extension_loaded('gd'))return null;
        $dir=storage_path('app/private/gallery-thumbs');
        if(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))return null;
        $target=$dir.'/'.hash('sha256',$file.'|'.filemtime($file).'|'.filesize($file).'|360-v1').'.jpg';
        if(is_file($target))return $target;
        $src=match($size[2]){IMAGETYPE_JPEG=>@imagecreatefromjpeg($file),IMAGETYPE_PNG=>@imagecreatefrompng($file),IMAGETYPE_WEBP=>function_exists('imagecreatefromwebp')?@imagecreatefromwebp($file):false,default=>false};
        if(!$src)return null;
        $scale=min(1,360/max($size[0],$size[1]));$w=max(1,(int)round($size[0]*$scale));$h=max(1,(int)round($size[1]*$scale));
        $dest=imagecreatetruecolor($w,$h);imagefill($dest,0,0,imagecolorallocate($dest,246,245,241));
        imagecopyresampled($dest,$src,0,0,0,0,$w,$h,$size[0],$size[1]);
        $tmp=tempnam($dir,'thumb-');if(!$tmp)return null;
        $ok=imagejpeg($dest,$tmp,76);imagedestroy($dest);imagedestroy($src);
        if(!$ok||!@rename($tmp,$target)){@unlink($tmp);return null;}return $target;
    }
}
