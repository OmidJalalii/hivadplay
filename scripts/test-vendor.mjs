// Isolated offline checks. Run with node scripts/test-vendor.mjs [php executable].
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import {spawnSync} from 'node:child_process';
import assert from 'node:assert/strict';
const dir=fs.mkdtempSync(path.join(os.tmpdir(),'hivad-vendor-'));
function put(file,data){
 const p=path.join(dir,file);
 fs.mkdirSync(path.dirname(p),{recursive:true});
 fs.writeFileSync(p,typeof data==='string'?data:JSON.stringify(data));
}
function check(code,allow=true){
 const r=spawnSync(process.argv[2]||'php',['scripts/check-composer.php',...(allow?['--allow-installed']:[])],{cwd:dir,encoding:'utf8'});
 assert.equal(r.status,code,r.stderr||String(r.error||'vendor status'));
}
try{
 put('scripts/check-composer.php',fs.readFileSync(new URL('./check-composer.php',import.meta.url),'utf8'));
 put('composer.json',{require:{php:'^8.2','laravel/framework':'^12.0'},'require-dev':{'mockery/mockery':'^1.6'}});
 put('vendor/autoload.php','<?php namespace Illuminate\\Foundation { class Application {} } namespace Laravel\\Reverb { class ReverbServiceProvider {} }');
 const packages=[{name:'laravel/framework',version:'v12.75.0'},{name:'mockery/mockery',version:'1.6.15'}];
 put('vendor/composer/installed.json',{packages});
 check(1);
 for(const p of packages)put('vendor/'+p.name+'/composer.json',p);
 check(0);check(1,false);
 put('vendor/composer/installed.json',{packages:packages.slice(0,1)});check(1);
 put('vendor/composer/installed.json',{packages:[packages[0],{...packages[1],version:'1.5.0'}]});check(1);
 put('vendor/composer/installed.json',{packages});
 put('.runtime/composer.sha256','different:installed');check(1);
 put('composer.lock',{packages});check(0,false);
 put('composer.lock',{packages:[]});check(1);
 console.log('PASS: offline vendor, missing files, dev requirements, changed manifest and strict lock.');
}finally{fs.rmSync(dir,{recursive:true,force:true});}
