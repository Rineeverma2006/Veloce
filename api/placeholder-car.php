<?php
declare(strict_types=1);
// Original, locally rendered illustration used until licensed model imagery is added.
$name=trim((string)($_GET['model']??'VEHICLE IMAGE NEEDED'));
$body=trim((string)($_GET['body']??'Car'));
$name=substr($name,0,180);$body=substr($body,0,60);
$escape=static fn(string $value):string=>htmlspecialchars($value,ENT_QUOTES|ENT_XML1,'UTF-8');
$colors=['#cbd1d8','#b7bec7','#d7dbe0','#aeb8c4','#e0e3e7'];
$color=$colors[hexdec(substr(hash('sha256',$name),0,2))%count($colors)];
$suv=str_contains(strtolower($body),'suv')||str_contains(strtolower($body),'muv');
$roof=$suv?'290,280 430,235 670,240 760,320':'330,295 445,245 640,250 735,325';
$bodyText=$escape($body);$nameText=$escape($name);
header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: public, max-age=86400, stale-while-revalidate=604800');
header('X-Content-Type-Options: nosniff');
echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 650" role="img" aria-labelledby="title desc"><title id="title">'.$nameText.' photo placeholder</title><desc id="desc">Original VELOCE vehicle illustration. Exact model photograph to be added when locally licensed.</desc><defs><linearGradient id="bg" x2="1" y2="1"><stop stop-color="#171b21"/><stop offset="1" stop-color="#07090c"/></linearGradient><linearGradient id="paint" x2="0" y2="1"><stop stop-color="'.$color.'"/><stop offset=".42" stop-color="#68717b"/><stop offset="1" stop-color="#242a32"/></linearGradient><radialGradient id="glow"><stop stop-color="#dce3ec" stop-opacity=".22"/><stop offset="1" stop-color="#dce3ec" stop-opacity="0"/></radialGradient></defs><rect width="1000" height="650" fill="url(#bg)"/><ellipse cx="500" cy="366" rx="410" ry="210" fill="url(#glow)"/><path d="M80 440h840" stroke="#cbd2db" stroke-opacity=".14"/><ellipse cx="505" cy="449" rx="330" ry="33" fill="#000" opacity=".7"/><path d="M160 413l52-73 124-36 84-83 255 7 95 77 77 34 33 51-17 41H173z" fill="url(#paint)" stroke="#e5e9ef" stroke-opacity=".5" stroke-width="4"/><path d="M'.$roof.' 720,345 716,361 223,361z" fill="#10151b" stroke="#dce2e9" stroke-opacity=".42" stroke-width="4"/><path d="M475 254l-20 103h227l-70-101z" fill="#68737f" opacity=".55"/><path d="M181 400h68m523-1h74" stroke="#f4f6f8" stroke-width="9" stroke-linecap="round"/><circle cx="310" cy="445" r="62" fill="#090b0e" stroke="#cbd2db" stroke-width="8"/><circle cx="310" cy="445" r="27" fill="#727b86"/><circle cx="310" cy="445" r="9" fill="#dce1e7"/><circle cx="725" cy="445" r="62" fill="#090b0e" stroke="#cbd2db" stroke-width="8"/><circle cx="725" cy="445" r="27" fill="#727b86"/><circle cx="725" cy="445" r="9" fill="#dce1e7"/><text x="52" y="72" fill="#d5dae0" font-family="Arial,sans-serif" font-size="18" letter-spacing="5">VELOCE · '.$bodyText.'</text><text x="52" y="590" fill="#f2f4f7" font-family="Georgia,serif" font-size="32">'.$nameText.'</text><text x="948" y="589" text-anchor="end" fill="#a3abb5" font-family="Arial,sans-serif" font-size="13" letter-spacing="3">ILLUSTRATIVE PHOTO PLACEHOLDER</text></svg>';
