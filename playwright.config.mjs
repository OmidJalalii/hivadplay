import {defineConfig} from '@playwright/test';
export default defineConfig({
 testDir:'./tests/Browser',testMatch:'**/*.spec.mjs',
 fullyParallel:false,workers:1,retries:0,timeout:120000,
 expect:{timeout:15000},
 reporter:[['list'],['html',{open:'never'}]],
 use:{baseURL:'http://127.0.0.1:8010',browserName:'chromium',locale:'fa-IR',
 trace:'retain-on-failure',screenshot:'only-on-failure',video:'off'},
});
