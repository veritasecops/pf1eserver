<?php
function portraits__normalize_portrait($content,$maximum_side=768){
    $info=@getimagesizefromstring($content);
    if(!$info||!in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP])||$info[0]*$info[1]>16000000||!($src=@imagecreatefromstring($content)))throw new HttpFailure(422,'Choose a valid JPG, PNG, or WebP image under 16 million pixels.');
    if($info[2]===IMAGETYPE_JPEG&&function_exists('exif_read_data')){
        $file=fopen('php://temp','w+b');fwrite($file,$content);rewind($file);
        $orientation=@exif_read_data($file)['Orientation']??1;fclose($file);
        if(in_array($orientation,[2,4,5,7]))imageflip($src,IMG_FLIP_HORIZONTAL);
        $angle=match($orientation){3,4=>180,5,8=>90,6,7=>-90,default=>0};
        if($angle)$src=imagerotate($src,$angle,0);
    }
    $w=imagesx($src);$h=imagesy($src);$scale=min(1,$maximum_side/max($w,$h));
    $width=max(1,(int)round($w*$scale));$height=max(1,(int)round($h*$scale));
    $out=imagecreatetruecolor($width,$height);
    imagefill($out,0,0,imagecolorallocate($out,255,248,233));
    imagecopyresampled($out,$src,0,0,0,0,$width,$height,$w,$h);
    foreach([88,75,60,45,35,25] as $quality){
        ob_start();imagejpeg($out,null,$quality);$bytes=ob_get_clean();
        if(strlen($bytes)<=225280)return $bytes;
    }
    throw new HttpFailure(422,'The image could not be resized. Try another image.');
}
function pk_DeliverySettings_from_record($record){return clone $record;}
function pk_send_email($cfg,$recipient,$subject,$body){
    $message_id='';$status='failed';$detail='The mail provider rejected this message. Check the saved settings.';
    try{
        if($cfg->provider==='brevo'){
            $payload=['sender'=>['name'=>$cfg->sender_name,'email'=>$cfg->sender_email],'to'=>[['email'=>$recipient]],'subject'=>$subject,'textContent'=>$body];
            if($cfg->reply_to)$payload['replyTo']=['email'=>$cfg->reply_to];
            $curl=curl_init('https://api.brevo.com/v3/smtp/email');
            curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Content-Type: application/json','api-key: '.security__decrypt($cfg->brevo_key)],CURLOPT_POSTFIELDS=>pk_json_dumps($payload)]);
            $reply=curl_exec($curl);$code=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
            if(!$code||$code>=500)throw new RuntimeException();
            if($code<200||$code>=300)return (object)compact('status','detail','message_id');
            $message_id=mb_substr(json_decode($reply)->messageId??'',0,255);
        }else{
            $mail=new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();$mail->CharSet='UTF-8';$mail->Timeout=10;
            $mail->Host=str_contains($cfg->smtp_host,':')?'['.$cfg->smtp_host.']':$cfg->smtp_host;
            $mail->Port=$cfg->smtp_port;$mail->SMTPAutoTLS=false;
            $mail->SMTPSecure=match($cfg->smtp_security){'ssl'=>'ssl','starttls'=>'tls',default=>''};
            if($cfg->smtp_username!==''){
                if(!$mail->SMTPSecure)throw new RuntimeException();
                $mail->SMTPAuth=true;$mail->Username=$cfg->smtp_username;$mail->Password=security__decrypt($cfg->smtp_password);
            }
            $mail->setFrom($cfg->sender_email,$cfg->sender_name);
            if($cfg->reply_to)$mail->addReplyTo($cfg->reply_to);
            $mail->addAddress($recipient);$mail->Subject=$subject;$mail->Body=$body;$mail->send();
            $message_id=mb_substr($mail->getLastMessageID(),0,255);
        }
        $status='accepted';$detail='The provider accepted the message for delivery.';
    }catch(Throwable){$status='unknown';$detail='Delivery could not be confirmed. Check the provider before resending.';}
    return (object)compact('status','detail','message_id');
}
function processMail(){
    $db=new Database;
    $id=$db->run("SELECT id FROM email_deliveries WHERE status='queued' ORDER BY id LIMIT 1 FOR UPDATE")->fetchColumn();
    if(!$id)return false;
    $delivery=$db->get(model('EmailDelivery'),$id);
    $item=$db->get(model('EmailOutbox'),$id);
    $cfg=$db->get(model('EmailConfiguration'),1);
    $reason=$item?mail_worker__discard_reason($db,$delivery,$item):'Missing message.';
    if(!$cfg->enabled)$reason='Email delivery was disabled.';
    try{$body=$reason?'':security__decrypt($item->encrypted_body);}catch(Throwable){$reason='Check the instance encryption key.';}
    if($item)$item->encrypted_body=null;
    if($reason){$delivery->status='failed';$delivery->detail=$reason;$delivery->completed_at=pk_utcnow();$db->commit();return true;}
    $delivery->provider=$cfg->provider;$delivery->configuration_version=$cfg->version;
    $delivery->status='pending';$delivery->detail='Sending once. Verify provider activity before resending.';$db->commit();
    $result=pk_send_email($cfg,$delivery->recipient,$item->subject,$body);
    foreach($result as $k=>$v)$delivery->$k=$v;
    $delivery->completed_at=pk_utcnow();$db->commit();return true;
}
function rulebook_indexer__normalize($s){
    return preg_replace('/(\w)-[ \t]*\n[ \t]*(\w)/u','$1$2',str_replace(["\0","\u{00ad}"],'',Normalizer::normalize($s,Normalizer::FORM_KC)));
}
