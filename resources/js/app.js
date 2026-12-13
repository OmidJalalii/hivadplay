import './imageZoom';
import {createApp} from 'vue';
import '@fontsource/vazirmatn/400.css';
import '@fontsource/vazirmatn/500.css';
import '@fontsource/vazirmatn/600.css';
import '@fontsource/vazirmatn/700.css';
import '@fontsource/vazirmatn/800.css';
import '../css/app.css';
import '../css/academy.css';
import '../css/market.css';
import '../css/stages.css';
import '../css/council.css';
import '../css/member-experience.css';
import '../css/stage-chat.css';
import '../css/finance.css';
import '../css/production.css';
import '../css/club.css';
import '../css/demo-presentation.css';
import '../css/operations.css';
import App from './App.vue';
import '../css/play-motion.css';
import {memberMotion} from './pageMotion';
createApp(App).directive('hivad-motion',memberMotion).mount('#app');


import '../css/notices.css';
import '../css/console.css';
import '../css/rewards.css';
import '../css/arena.css';
