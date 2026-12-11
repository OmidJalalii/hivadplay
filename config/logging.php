<?php
return ['default'=>'daily','channels'=>['daily'=>['driver'=>'daily','path'=>storage_path('logs/laravel.log'),'level'=>env('LOG_LEVEL','info'),'days'=>14,'replace_placeholders'=>true]]];
