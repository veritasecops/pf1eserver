<?php
// The Admin browser rasterizes pages. Only stored images are served to readers.
function bookDir($id){
    if(!preg_match('/^[a-f0-9]{32}$/D',$id))throw new HttpFailure(404,'Invalid book ID.');
    return __DIR__."/storage/rulebooks/$id";
}
function rulebooks__book_file($key,$name){
    $file=bookDir($key).'/'.$name;
    if(!is_file($file))throw new HttpFailure(404,'This page has not been prepared yet.');
    return $file;
}
function rulebooks__page_count($pdf){
    $file=dirname($pdf).'/pages.txt';
    if(!is_file($file))throw new HttpFailure(409,'An Admin must finish preparing this book in the rulebook library.');
    return (int)file_get_contents($file);
}
function rulebooks__read_page($key,$page,$request,$db){
    $book=rulebooks__visible_book($request,$db,$key);
    rulebooks__reader_page($book,$page);
    return pk_FileResponse(rulebooks__book_file($key,"$page.jpg"),'image/jpeg');
}
function removeBookFiles($id){
    $path=bookDir($id);
    if(!is_dir($path))return true;
    foreach(glob($path.'/*') as $file)if(!@unlink($file))return false;
    return @rmdir($path);
}
function rulebook_indexer__cleanup_one($id){
    if(!removeBookFiles($id))return false;
    connectDb()->prepare('DELETE FROM rulebook_deletions WHERE book_id=?')->execute([$id]);
    return true;
}
function rulebooks__upload_book($request,$db){
    $ctx=security__context($request,$db);$user=security__administrator($ctx);
    $form=security__read_form($ctx,8,1);
    $title=security__field($form,'title');
    $roles=pk_set(method($form,'getlist','access_role'));
    $mask=rulebooks__selected_access($roles);$category=rulebooks__selected_category($form,true);
    $upload=$form['pdf'];
    if(!$upload instanceof UploadFile||$upload->size>524288000||!preg_match('/\.pdf$/iD',$upload->filename)||!str_starts_with($upload->read(8),'%PDF-'))throw new HttpFailure(422,'Choose a PDF up to 500 MB.');
    $id=pk_secrets_token_hex(16);$dir=bookDir($id);
    if(!mkdir($dir,0700,true))throw new HttpFailure(503,'Check the rulebook storage permissions.');
    try{
        if(!move_uploaded_file($upload->file,$dir.'/book.pdf'))throw new HttpFailure(503,'Cannot store this book.');
        $db->add(recordOf('Rulebook',id:$id,title:$title,category:$category,access_mask:$mask));
        rulebook_indexer__enqueue($db,$id);
        security__audit($db,$user,'rulebook.uploaded',"Uploaded rulebook $id.");
        $destination=$form['return_to']==='library'?'/rulebooks':'/rulebooks/upload';
        $redirect=ui__redirect($ctx,$destination,'Rulebook uploaded. Leave the library open while pages are prepared.');
    }catch(Throwable $e){removeBookFiles($id);throw $e;}
    if ($request->headers['accept']==='application/json') {
        return pk_JSONResponse(['location'=>$destination]);
    }
    return $redirect;
}
function bookTasks($request,$id=null){
    $db=new Database;$ctx=security__context($request,$db);security__administrator($ctx);
    if(!$id){
        $rows=$db->run("SELECT book_id,generation,completed_pages,force_ocr FROM rulebook_indexes WHERE status IN ('queued','indexing') ORDER BY retry_at")->fetchAll(PDO::FETCH_ASSOC);
        return pk_JSONResponse(['jobs'=>$rows,'csrf'=>$ctx->session->csrf]);
    }
    $book=rulebooks__get_book($db,$id,lock:true);
    if($request->method==='GET'){
        $path=rulebooks__book_file($id,'book.pdf');
        $db->rollback();
        return pk_Response(fopen($path,'rb'),headers:new Bag(['Content-Disposition'=>'attachment; filename="source.pdf"']),media_type:'application/octet-stream');
    }
    $f=security__read_form($ctx,8,1);$job=$db->get(model('RulebookIndex'),$id,true);
    if(!$job||$job->generation!==$f['generation']||!in_array($job->status,['queued','indexing']))throw new HttpFailure(409,'Indexing changed.');
    if($f['failed']==='1'){
        $job->status='failed';$job->error='Cannot process this PDF. Check the file, then retry indexing.';
        $db->commit();return pk_JSONResponse(['ok'=>true]);
    }
    $page=security__integer($f,'page',1,20000);$total=security__integer($f,'total',$page,20000);
    if($page!==$job->completed_pages+1||($job->total_pages&&$total!==$job->total_pages))throw new HttpFailure(409,'This page has already been processed.');
    $dir=bookDir($id);$image=$f['image'];
    if(!$image instanceof UploadFile||!($size=@getimagesize($image->file))||$size[2]!==IMAGETYPE_JPEG||max($size[0],$size[1])>1800)throw new HttpFailure(422,'Invalid page image.');
    $src=imagecreatefromjpeg($image->file);
    if(!$src||!imagejpeg($src,"$dir/$page.tmp",92)||!rename("$dir/$page.tmp","$dir/$page.jpg"))throw new HttpFailure(503,'Could not write page.');
    if($page===1){
        [$w,$h]=$size;
        if($w>$h){
            $front=min(intdiv($w,2),(int)round($h*17/22));
            $src=imagecrop($src,['x'=>$w-$front,'y'=>0,'width'=>$front,'height'=>$h]);$w=$front;
        }
        $scale=min(1,420/max($w,$h));
        $thumb=imagescale($src,max(1,(int)round($w*$scale)),max(1,(int)round($h*$scale)));
        if(!imagepng($thumb,"$dir/cover.png")||!file_put_contents("$dir/pages.txt",$total))throw new HttpFailure(503,'Cannot write cover.');
    }
    $job->status='indexing';$job->completed_pages=$page;$job->total_pages=$total;
    $text=rulebook_indexer__normalize($f['text']??'');
    $method=in_array($f['method'],['ocr','native','blank','failed'])?$f['method']:'failed';
    if($method==='failed')$job->failed_pages++;
    $db->add(recordOf('RulebookPage',book_id:$id,generation:$job->generation,page:$page,body:$text,search_text:$text,method:$method));
    if($page===$total){
        $job->status=$job->failed_pages?'partial':'ready';$job->active_generation=$job->generation;$job->indexed_at=pk_utcnow();
        $db->run('DELETE FROM rulebook_pages WHERE book_id=? AND generation<>?',[$id,$job->generation]);
    }
    $db->commit();return pk_JSONResponse(['ok'=>true]);
}
