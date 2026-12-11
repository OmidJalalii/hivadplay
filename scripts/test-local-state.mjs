// Isolated fixtures; no network, actual dependencies, or project build are modified.
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import {spawnSync} from 'node:child_process';
import {fileURLToPath} from 'node:url';
import assert from 'node:assert/strict';
const root=fs.mkdtempSync(path.join(os.tmpdir(),'Hivad local state '));
const at=p=>path.join(root,p);
function put(p,data){fs.mkdirSync(path.dirname(at(p)),{recursive:true});fs.writeFileSync(at(p),typeof data==='string'?data:JSON.stringify(data));}
function run(mode,want){const r=spawnSync(process.execPath,[at('scripts/local-state.mjs'),mode],{encoding:'utf8'});assert.equal(r.status,want,r.stderr||mode);}
try {
 fs.mkdirSync(at('scripts'),{recursive:true});
 fs.copyFileSync(fileURLToPath(new URL('./local-state.mjs',import.meta.url)),at('scripts/local-state.mjs'));
 const deps={vue:'^3.5.0'},item={version:'3.5.1',integrity:'example'};
 put('package.json',{dependencies:deps});
 put('package-lock.json',{packages:{'':{dependencies:deps},'node_modules/vue':item,'node_modules/optional':{version:'1.0.0',optional:true}}});
 put('node_modules/.package-lock.json',{packages:{'node_modules/vue':item}});
 put('node_modules/vue/package.json',{version:'3.5.1'});
 put('node_modules/.bin/vite.cmd','fixture');
 run('npm',0);
 put('node_modules/vue/package.json',{version:'3.5.2'});run('npm',1);
 put('node_modules/vue/package.json',{version:'3.5.1'});
 put('package.json',{dependencies:{vue:'^4.0.0'}});run('npm',1);
 put('package.json',{dependencies:deps});run('npm',0);
 put('resources/js/app.js','old');put('resources/js/landing.js','landing');
 put('public/build/manifest.json',{'resources/js/app.js':{file:'assets/app.js'},'resources/js/landing.js':{file:'assets/landing.js'}});
 put('public/build/assets/app.js','build');put('public/build/assets/landing.js','build');
 run('build',1);run('record-build',0);run('build',0);
 put('resources/js/app.js','new');run('build',1);run('record-build',0);run('build',0);
 fs.unlinkSync(at('public/build/assets/app.js'));run('build',1);
 fs.unlinkSync(at('package-lock.json'));run('npm-local',0);run('npm',1);
 put('package.json',{dependencies:{vue:'^3.5.2'}});run('npm-local',1);
 put('package.json',{dependencies:deps});fs.unlinkSync(at('node_modules/vue/package.json'));run('npm-local',1);
 console.log('PASS: local dependency and build reuse, manifest changes, missing assets.');
} finally {fs.rmSync(root,{recursive:true,force:true});}
