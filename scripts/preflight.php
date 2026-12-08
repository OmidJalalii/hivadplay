<?php
if (PHP_VERSION_ID < 80200) {
    fwrite(STDERR,"PHP 8.2 or newer is required.\n"); exit(1);
}
foreach (['pdo_mysql','mbstring','openssl','fileinfo','curl','dom','xml','ctype','tokenizer','filter','session','iconv','xmlwriter','zip'] as $extension) {
    if (!extension_loaded($extension)) {
        fwrite(STDERR,"Missing PHP extension: ".$extension.". Enable it in ".(php_ini_loaded_file()?:'php.ini').PHP_EOL); exit(1);
    }
}
echo "PHP prerequisites OK (".PHP_VERSION.").".PHP_EOL;
