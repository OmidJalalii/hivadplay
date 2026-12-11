// Local checks only. Exit 1 when dependencies or a build need refreshing.
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import {fileURLToPath} from 'node:url';
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const at=p=>path.join(root,p);
const read=p=>JSON.parse(fs.readFileSync(at(p),'utf8'));
const equal=(a,b)=>JSON.stringify(Object.entries(a??{}).sort())===JSON.stringify(Object.entries(b??{}).sort());
// Stable caret ranges only. Never substitute a different version for a locked package.
function satisfies(version,range){
 if(!/^\^\d+\.\d+\.\d+$/.test(range)||!/^\d+\.\d+\.\d+$/.test(version))return false;
 const [a,b,c]=range.slice(1).split('.').map(Number),[x,y,z]=version.split('.').map(Number);
 return a===x && (a>0 && y>b || b===y && (a||b ? z>=c : z===c));
}
function npmReady(allowLocal){
 const pkg=read('package.json'),installed=read('node_modules/.package-lock.json').packages;
 if(allowLocal&&!fs.existsSync(at('package-lock.json'))){
  if(pkg.optionalDependencies||pkg.overrides||pkg.workspaces)return false;
  for(const [name,range] of Object.entries({...pkg.dependencies,...pkg.devDependencies})){
   if(!satisfies(installed['node_modules/'+name]?.version,range))return false;
  }
  for(const [name,info] of Object.entries(installed)){
   if(name && read(path.join(name,'package.json')).version!==info.version)return false;
  }
  return fs.existsSync(at('node_modules/.bin/vite.cmd'));
 }
 const pkgs=read('package-lock.json').packages;
 if(!pkgs||!installed||!pkgs[''])return false;
 for(const key of ['dependencies','devDependencies','optionalDependencies'])if(!equal(pkg[key],pkgs[''][key]))return false;
 for(const [name,info] of Object.entries(pkgs)){
  if(!name)continue;
  const found=installed[name];
  if(!found&&info.optional)continue;
  if(!found||found.version!==info.version||found.integrity!==info.integrity)return false;
  if(read(path.join(name,'package.json')).version!==info.version)return false;
 }
 return fs.existsSync(at('node_modules/.bin/vite.cmd'));
}
function fingerprint(){
 const hash=crypto.createHash('sha256');
 function add(p){
  if(!fs.existsSync(at(p))){hash.update('missing:'+p+'\n');return;}
  const st=fs.statSync(at(p));
  if(st.isDirectory()){for(const name of fs.readdirSync(at(p)).sort()){const rel=path.posix.join(p,name);if(rel==='public/build'||rel==='public/hot')continue;add(rel);}}
  else if(st.isFile()){hash.update(p+'\0');hash.update(fs.readFileSync(at(p)));hash.update('\0');}
 }
 for(const p of ['resources','public','vite.config.js','tailwind.config.js','postcss.config.js','package.json','package-lock.json','.env','.env.local','.env.production','.env.production.local'])add(p);
 for(const key of Object.keys(process.env).filter(k=>k.startsWith('VITE_')||k==='NODE_ENV').sort())hash.update(key+'='+process.env[key]+'\0');
 return hash.digest('hex');
}
function buildReady(){
 const manifest=read('public/build/manifest.json');
 if(!manifest['resources/js/app.js']||!manifest['resources/js/landing.js'])return false;
 for(const item of Object.values(manifest))for(const file of [item.file,...(item.css??[]),...(item.assets??[])])if(typeof file!=='string'||!fs.existsSync(at('public/build/'+file)))return false;
 return fs.readFileSync(at('.runtime/frontend.sha256'),'utf8').trim()===fingerprint();
}
try{
 const mode=process.argv[2];
 if(mode==='npm'||mode==='npm-local')process.exitCode=npmReady(mode==='npm-local')?0:1;
 else if(mode==='build')process.exitCode=buildReady()?0:1;
 else if(mode==='record-build'){fs.mkdirSync(at('.runtime'),{recursive:true});fs.writeFileSync(at('.runtime/frontend.sha256'),fingerprint()+'\n');}
 else throw Error('Unknown mode');
}catch(e){process.exitCode=1;if(process.argv[2]==='record-build')console.error(e.message);}
