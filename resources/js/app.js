import Alpine from 'alpinejs';
import { workspaceApp } from './workspace';

window.Alpine = Alpine;
Alpine.data('workspaceApp', workspaceApp);
Alpine.start();
