<?php
declare(strict_types=1);

/** Build a compact one-page PDF using the PDF standard's built-in Helvetica font. */
function invoice_pdf_bytes(array $booking):string{
    $amount=static fn(string $key):string=>'INR '.number_format((float)($booking[$key]??0),2,'.',',');
    $start=(string)($booking['starts_at']?:$booking['pickup_date'].' 10:00:00');
    $end=(string)($booking['ends_at']?:$booking['return_date'].' 10:00:00');
    $invoice='V'.str_pad((string)$booking['id'],6,'0',STR_PAD_LEFT);
    $lines=[
        ['VELOCE',22],['DRIVE YOUR WAY  |  BOOKING INVOICE '.$invoice,10],
        ['Issued: '.gmdate('d M Y').' UTC',10],['',10],
        ['CUSTOMER',10],[(string)$booking['name'].'  |  '.(string)$booking['email'],11],
        ['BOOKING #V'.str_pad((string)$booking['id'],6,'0',STR_PAD_LEFT).'  |  STATUS: '.strtoupper((string)$booking['status']),11],
        ['VEHICLE',10],[(string)$booking['brand_name'].' '.(string)$booking['model'],13],
        ['Trip: '.date('d M Y, H:i',strtotime($start)).'  to  '.date('d M Y, H:i',strtotime($end)),11],
        ['Pickup: '.(string)$booking['pickup_location'],11],['Return: '.(string)$booking['dropoff_location'],11],
        ['Duration: '.(int)$booking['days'].' day(s)  |  Rate: '.$amount('daily_rate').' / day',11],['',10],
        ['PRICE SUMMARY',12],['Rental subtotal',10,$amount('base_amount')],['Add-ons and KM plan',10,$amount('addons_amount')],
        ['Delivery fee',10,$amount('delivery_fee')],['Promo discount',10,'- '.$amount('discount_amount')],
        ['GST / taxes',10,$amount('tax_amount')],['Refundable security deposit',10,$amount('deposit_amount')],
        ['TOTAL',14,$amount('total_amount')],['Payment status: '.strtoupper((string)($booking['payment_status']??'simulated')).' (demo payment)',10],
        ['Payment is simulated; no real payment was collected.',9],['Thank you for choosing VELOCE.',10],
    ];
    $stream="BT\n";
    $y=785;
    foreach($lines as $line){
        $text=(string)$line[0];$size=(int)$line[1];$right=$line[2]??null;
        if($text===''){$y-=9;continue;}
        $toAscii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$text);$text=$toAscii===false?$text:$toAscii;
        $parts=explode("\n",wordwrap($text,88,"\n",true));
        foreach($parts as $part){
            $escaped=str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$part);
            $stream.="/F1 $size Tf 55 $y Td ($escaped) Tj -55 -$y Td\n";
            if($right!==null){$rightAscii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',(string)$right);$rightAscii=$rightAscii===false?(string)$right:$rightAscii;$rightEscaped=str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$rightAscii);$stream.="/F1 $size Tf 390 $y Td ($rightEscaped) Tj -390 -$y Td\n";}
            $y-=$size+8;
        }
    }
    $stream.="ET\n";
    $objects=[
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream',
    ];
    $pdf="%PDF-1.4\n%VELOCE\n";$offsets=[0];
    foreach($objects as $i=>$object){$offsets[]=strlen($pdf);$pdf.=($i+1)." 0 obj\n".$object."\nendobj\n";}
    $xref=strlen($pdf);$pdf.="xref\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";
    for($i=1;$i<count($offsets);$i++)$pdf.=sprintf("%010d 00000 n \n",$offsets[$i]);
    $pdf.="trailer\n<< /Size ".(count($objects)+1)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    return $pdf;
}

function invoice_email_token(int $bookingId,int $userId,int $expires):string{
    $secret=getenv('INVOICE_TOKEN_SECRET')?:'';
    if(strlen($secret)<32)throw new RuntimeException('INVOICE_TOKEN_SECRET must contain at least 32 characters.');
    return hash_hmac('sha256',$bookingId.'.'.$userId.'.'.$expires,$secret);
}

function verify_invoice_email_token(int $bookingId,int $userId,int $expires,string $signature):bool{
    if($bookingId<1||$userId<1||$expires<time()||$expires>time()+7*86400||!preg_match('/^[a-f0-9]{64}$/',$signature))return false;
    try{return hash_equals(invoice_email_token($bookingId,$userId,$expires),$signature);}catch(Throwable){return false;}
}

function app_absolute_url(string $path):string{
    if(APP_URL!=='')return APP_URL.'/'.ltrim($path,'/');
    $host=(string)($_SERVER['HTTP_HOST']??'');
    if(!preg_match('/^[A-Za-z0-9.-]+(?::[0-9]{1,5})?$/',$host))return url($path);
    $scheme=((!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO']??''))==='https')?'https':'http';
    return $scheme.'://'.$host.url($path);
}

/** Queue an invoice and a signed, seven-day download link without blocking booking. */
function queue_booking_confirmation(int $bookingId):bool{
    try{
        $query=db()->prepare("SELECT b.*,u.id user_id,u.name,u.email,c.model,c.daily_rate,c.image_url,br.name brand_name,ca.name category_name,p.status payment_status FROM bookings b JOIN users u ON u.id=b.user_id JOIN cars c ON c.id=b.car_id JOIN brands br ON br.id=c.brand_id JOIN categories ca ON ca.id=c.category_id LEFT JOIN payments p ON p.booking_id=b.id WHERE b.id=? ORDER BY p.id DESC LIMIT 1");
        $query->execute([$bookingId]);$booking=$query->fetch();if(!$booking)return false;
        $pdf=invoice_pdf_bytes($booking);$expires=time()+7*86400;$userId=(int)$booking['user_id'];$invoiceUrl='';
        try{$token=invoice_email_token($bookingId,$userId,$expires);$invoiceUrl=app_absolute_url('api/invoice.php?id='.$bookingId.'&u='.$userId.'&exp='.$expires.'&sig='.$token);}
        catch(Throwable $error){error_log('Invoice email download link is disabled until INVOICE_TOKEN_SECRET is configured.');}
        $start=$booking['starts_at']?:$booking['pickup_date'].' 10:00:00';$end=$booking['ends_at']?:$booking['return_date'].' 10:00:00';
        $car=['id'=>$booking['car_id'],'model'=>$booking['model'],'brand_name'=>$booking['brand_name'],'category_name'=>$booking['category_name'],'image_url'=>$booking['image_url']];
        return queue_email((string)$booking['email'],'Your booking is confirmed · VELOCE','booking',[
            'heading'=>'Your booking is confirmed','message'=>'Your VELOCE drive is booked. Your invoice is attached and can also be downloaded from the secure link below.',
            'booking_id'=>$bookingId,'car_name'=>$booking['brand_name'].' '.$booking['model'],'car_image_url'=>car_image($car),
            'pickup_location'=>$booking['pickup_location'],'start_at'=>$start,'end_at'=>$end,'total'=>money($booking['total_amount']),
            'invoice_url'=>$invoiceUrl,'invoice_pdf_base64'=>base64_encode($pdf),'invoice_filename'=>'VELOCE-invoice-V'.str_pad((string)$bookingId,6,'0',STR_PAD_LEFT).'.pdf',
        ]);
    }catch(Throwable $error){error_log('Could not prepare VELOCE booking confirmation: '.$error->getMessage());return false;}
}
