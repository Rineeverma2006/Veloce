<?php
declare(strict_types=1);

/** Stores identity media beside the web root and returns a private relative key. */
function store_private_image(array $file,string $bucket,int $ownerId):string {
    if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new RuntimeException('Choose all requested document photos.');
    if((int)($file['size']??0)<1||(int)$file['size']>UPLOAD_MAX_BYTES)throw new RuntimeException('Each photo must be smaller than 5 MB.');
    $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file((string)$file['tmp_name']);
    $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'];
    if(!isset($extensions[$mime])||!is_uploaded_file((string)$file['tmp_name']))throw new RuntimeException('Use a JPG, PNG, WEBP, or PDF file for each document.');
    $name=bin2hex(random_bytes(20)).'.'.$extensions[$mime];
    $key=$bucket.'/'.$ownerId.'/'.$name;
    // A database-backed object store is durable when Veloce runs on a serverless host.
    // Local XAMPP keeps the simple private filesystem store by default.
    $mode=strtolower(getenv('PRIVATE_UPLOAD_MODE')?:'');
    $remoteHost=getenv('DB_HOST')?:getenv('TIDB_HOST')?:'127.0.0.1';
    $remote=!in_array(strtolower($remoteHost),['localhost','127.0.0.1','::1'],true)&&!(getenv('DB_SOCKET')?:'');
    if($mode==='database'||($mode===''&&APP_ENV==='production'&&$remote)){
        $contents=file_get_contents((string)$file['tmp_name']);
        if($contents===false)throw new RuntimeException('The uploaded document could not be read.');
        $stmt=db()->prepare('INSERT INTO private_upload_blobs(storage_key,mime_type,contents) VALUES(?,?,?)');
        $stmt->execute([$key,$mime,$contents]);
        return $key;
    }
    $folder=PRIVATE_UPLOAD_DIR.DIRECTORY_SEPARATOR.$bucket.DIRECTORY_SEPARATOR.$ownerId;
    if(!is_dir($folder)&&!mkdir($folder,0700,true)&&!is_dir($folder))throw new RuntimeException('Private document storage could not be created.');
    if(!move_uploaded_file((string)$file['tmp_name'],$folder.DIRECTORY_SEPARATOR.$name))throw new RuntimeException('A document photo could not be saved.');
    return $key;
}
function private_upload_blob(string $key):?array {
    if($key===''||str_contains($key,'..')||str_contains($key,'\\'))return null;
    try{$q=db()->prepare('SELECT mime_type,contents FROM private_upload_blobs WHERE storage_key=?');$q->execute([$key]);$row=$q->fetch();return $row?:null;}
    catch(PDOException $error){if(str_contains(strtolower($error->getMessage()),'private_upload_blobs'))return null;throw $error;}
}
function private_upload_file(string $key):?string {
    if($key===''||str_contains($key,'..')||str_contains($key,'\\'))return null;
    $root=realpath(PRIVATE_UPLOAD_DIR);$file=realpath(PRIVATE_UPLOAD_DIR.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$key));
    if(!$root||!$file||!str_starts_with(strtolower($file),strtolower($root.DIRECTORY_SEPARATOR))||!is_file($file))return null;
    return $file;
}
