<?php
namespace App\Support;

use Illuminate\Support\Facades\{Storage,URL};

/** Responsive web copies of public portfolio photographs. Never fetch arbitrary remote URLs. */
final class PortfolioImage
{
    public const WIDTHS=[480,960,1600];
    private static ?array $manifest=null;
    public static function path(string $key): ?string
    {
        if(!preg_match('~^(projects/(covers|gallery|comparisons)|portfolio/categories)/[a-zA-Z0-9._/-]+$~D',$key)||str_contains($key,'..'))return null;
        $disk=Storage::disk('public');$root=realpath($disk->path(''));$file=realpath($disk->path($key));
        return $root&&$file&&str_starts_with($file,$root.DIRECTORY_SEPARATOR)&&is_file($file)?$file:null;
    }
    public static function version(string $file): string {return filemtime($file).'-'.filesize($file);}
    private static function dimensions(string $file): ?array
    {
        $size=@getimagesize($file);if(!$size||!$size[0]||!$size[1])return null;
        $w=$size[0];$h=$size[1];
        if($size[2]===IMAGETYPE_JPEG&&function_exists('exif_read_data')&&in_array((int)(@exif_read_data($file)['Orientation']??1),[5,6,7,8],true))[$w,$h]=[$h,$w];
        return [$w,$h];
    }
    public static function sources(?string $source,int $preferred=960): array
    {
        if(!$source)return ['src'=>null,'srcset'=>null,'original'=>null];
        $variants=[];$actual=[];$base=rtrim(Storage::disk('public')->url(''),'/').'/';
        if(str_starts_with($source,$base)){
            $key=substr($source,strlen($base));$file=self::path($key);
            if($file){
                $token=rtrim(strtr(base64_encode($key),'+/','-_'),'=');
                $dimensions=self::dimensions($file);
                if($dimensions){
                    [$sw,$sh]=$dimensions;
                    foreach(self::WIDTHS as $w){
                        $variants[$w]=URL::signedRoute('portfolio.image',['key'=>$token,'width'=>$w,'v'=>self::version($file)],absolute:false);
                        $actual[$w]=max(1,(int)round($sw*min(1,$w/$sw,3200/$sh)));
                    }
                }
            }
        }
        if(!$variants){
            if(self::$manifest===null){
                $file=public_path('media/portfolio/manifest.json');
                self::$manifest=is_file($file)?(json_decode(file_get_contents($file),true)?:[]):[];
            }
            foreach((self::$manifest[$source]['variants']??[]) as $w=>$relative){
                if(in_array((int)$w,self::WIDTHS,true)&&is_string($relative)&&preg_match('~^media/portfolio/[a-f0-9-]+\.webp$~D',$relative)&&is_file(public_path($relative))){$variants[(int)$w]=asset($relative);$actual[(int)$w]=(int)(self::$manifest[$source]['widths'][$w]??$w);}
            }
        }
        if(!$variants&&parse_url($source,PHP_URL_HOST)==='images.unsplash.com'&&parse_url($source,PHP_URL_SCHEME)==='https'){
            $parts=parse_url($source);parse_str($parts['query']??'',$query);
            foreach(self::WIDTHS as $w){
                $params=array_merge($query,['w'=>$w,'q'=>78,'auto'=>'format','fit'=>'max']);unset($params['h'],$params['crop'],$params['dpr']);
                $variants[$w]='https://images.unsplash.com'.$parts['path'].'?'.http_build_query($params);
            }
        }
        if(!$variants)return ['src'=>$source,'srcset'=>null,'original'=>$source];
        ksort($variants);$entries=[];foreach($variants as $w=>$url){$aw=$actual[$w]??$w;$entries[$aw]??=$url.' '.$aw.'w';}
        ksort($entries);
        return ['src'=>$variants[$preferred]??end($variants),'srcset'=>implode(', ',$entries),'original'=>$source];
    }
    public static function derivative(string $file,int $width): ?string
    {
        if(!in_array($width,self::WIDTHS,true)||!extension_loaded('gd')||!function_exists('imagewebp'))return null;
        $dir=storage_path('app/private/portfolio-variants');
        if(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))return null;
        $target=$dir.'/'.hash('sha256',$file.'|'.self::version($file).'|'.$width.'|v2').'.webp';
        if(is_file($target))return $target;
        $size=@getimagesize($file);
        if(!$size||$size[0]<1||$size[1]<1||$size[0]*$size[1]>25000000||filesize($file)>32*1024*1024)return null;
        $mem=trim((string)ini_get('memory_limit'));$bytes=(int)((float)$mem*match(strtolower(substr($mem,-1))){'g'=>1073741824,'m'=>1048576,'k'=>1024,default=>1});
        if($bytes>0&&memory_get_usage(true)+$size[0]*$size[1]*8+32*1024*1024>$bytes)return null;
        $src=match($size[2]){IMAGETYPE_JPEG=>@imagecreatefromjpeg($file),IMAGETYPE_PNG=>@imagecreatefrompng($file),
            IMAGETYPE_WEBP=>function_exists('imagecreatefromwebp')?@imagecreatefromwebp($file):false,default=>false};
        if(!$src)return null;
        if($size[2]===IMAGETYPE_JPEG&&function_exists('exif_read_data')){
            $orientation=(int)(@exif_read_data($file)['Orientation']??1);
            if(in_array($orientation,[2,4,5,7],true))imageflip($src,IMG_FLIP_HORIZONTAL);
            $angle=match($orientation){3,4=>180,5,8=>90,6,7=>-90,default=>0};
            if($angle){$rotated=imagerotate($src,$angle,0);if($rotated){imagedestroy($src);$src=$rotated;}}
        }
        $sw=imagesx($src);$sh=imagesy($src);$scale=min(1,$width/$sw,3200/$sh);$w=max(1,(int)round($sw*$scale));$h=max(1,(int)round($sh*$scale));
        $dest=imagecreatetruecolor($w,$h);imagefill($dest,0,0,imagecolorallocate($dest,244,240,232));imagecopyresampled($dest,$src,0,0,0,0,$w,$h,$sw,$sh);
        $tmp=tempnam($dir,'variant-');if(!$tmp){imagedestroy($src);imagedestroy($dest);return null;}
        $ok=imagewebp($dest,$tmp,82);imagedestroy($src);imagedestroy($dest);
        if(!$ok||!is_file($tmp)||filesize($tmp)===0||!@rename($tmp,$target)){@unlink($tmp);return null;}return $target;
    }
}
