<?php
return ['default'=>env('CACHE_STORE','file'),'stores'=>['array'=>['driver'=>'array','serialize'=>false],'file'=>['driver'=>'file','path'=>storage_path('framework/cache/data'),'lock_path'=>storage_path('framework/cache/data')],'database'=>['driver'=>'database','connection'=>null,'table'=>'cache','lock_table'=>'cache_locks']],'prefix'=>'hivadplay_v2_cache_'];
