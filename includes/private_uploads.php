<?php
declare(strict_types=1);

/** Stores identity media beside the web root and returns a private relative key. */
function store_private_image(array $file,string $bucket,int $ownerId):string {
    if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new RuntimeException('Choose all requested document photos.');
    if((int)($file['size']??0)<1||(int)$file['size']>UPLOAD_MAX_BYTES)throw new RuntimeException('Each photo must be smaller than 5 MB.');
    $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file((string)$file['tmp_name']);
    $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if(!isset($extensions[$mime])||!is_uploaded_file((string)$file['tmp_name']))throw new RuntimeException('Use a clear JPG, PNG or WEBP photo for each document.');
    $folder=PRIVATE_UPLOAD_DIR.DIRECTORY_SEPARATOR.$bucket.DIRECTORY_SEPARATOR.$ownerId;
    if(!is_dir($folder)&&!mkdir($folder,0700,true)&&!is_dir($folder))throw new RuntimeException('Private document storage could not be created.');
    $name=bin2hex(random_bytes(20)).'.'.$extensions[$mime];
    if(!move_uploaded_file((string)$file['tmp_name'],$folder.DIRECTORY_SEPARATOR.$name))throw new RuntimeException('A document photo could not be saved.');
    return $bucket.'/'.$ownerId.'/'.$name;
}
function private_upload_file(string $key):?string {
    if($key===''||str_contains($key,'..')||str_contains($key,'\\'))return null;
    $root=realpath(PRIVATE_UPLOAD_DIR);$file=realpath(PRIVATE_UPLOAD_DIR.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$key));
    if(!$root||!$file||!str_starts_with(strtolower($file),strtolower($root.DIRECTORY_SEPARATOR))||!is_file($file))return null;
    return $file;
}
