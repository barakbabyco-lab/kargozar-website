<?php
declare(strict_types=1);
ignore_user_abort(true);
set_time_limit(120);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$expectedHash='__TOKEN_HASH__';
$provided=(string)($_SERVER['HTTP_X_KARGOZAR_AUDIT_KEY']??'');
if($provided===''||!hash_equals($expectedHash,hash('sha256',$provided))){http_response_code(404);exit;}
$app=__DIR__.'/app';
$out=['ok'=>false];
try {
 require $app.'/vendor/autoload.php';
 $laravel=require $app.'/bootstrap/app.php';
 $kernel=$laravel->make(Illuminate\Contracts\Console\Kernel::class);
 $kernel->bootstrap();
 $db=Illuminate\Support\Facades\DB::connection();
 $tables=$db->select("SELECT TABLE_NAME, ENGINE, TABLE_ROWS, ROUND((DATA_LENGTH+INDEX_LENGTH)/1024) AS SIZE_KB FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME");
 $migrations=$db->table('migrations')->orderBy('migration')->pluck('migration')->all();
 $routes=[];
 foreach(Illuminate\Support\Facades\Route::getRoutes() as $r){
   $uri=$r->uri(); $action=$r->getActionName();
   if(str_contains(strtolower($uri),'accounting')||str_contains(strtolower($action),'accounting')){
     $routes[]=['methods'=>$r->methods(),'uri'=>$uri,'name'=>$r->getName(),'action'=>$action];
   }
 }
 $dirs=['app/Http/Controllers/Api/V1/AccountingV2','app/Models','app/Services','resources/views/accounting','database/migrations','storage/app/backups'];
 $files=[];
 foreach($dirs as $rel){
   $base=$app.'/'.$rel;
   if(!is_dir($base))continue;
   $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base,FilesystemIterator::SKIP_DOTS));
   foreach($it as $f)if($f->isFile()){
     $name=substr($f->getPathname(),strlen($app)+1);
     if(str_contains($rel,'migrations') && !preg_match('/accounting|business|customer/i',$name))continue;
     if(str_contains($rel,'Models') && !preg_match('/account|business|customer|item|party|invoice|journal|warehouse|cash|cheque/i',$name))continue;
     $files[]=['path'=>$name,'size'=>$f->getSize()];
   }
 }
 $out=['ok'=>true,'database'=>config('database.connections.'.config('database.default').'.database'),'tables'=>$tables,'migrations'=>$migrations,'accounting_routes'=>$routes,'scoped_files'=>$files];
} catch(Throwable $e){http_response_code(500);$out=['ok'=>false,'error'=>get_class($e).': '.$e->getMessage()];}
@unlink(__FILE__);
echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
