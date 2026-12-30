import Alpine from 'alpinejs';
import { workspaceApp } from './workspace';
import sprintShowApp from './sprint-show';
// import sprintsApp from './sprints'; // biarkan jika sudah ada

window.Alpine = Alpine;
Alpine.data('workspaceApp', workspaceApp);
Alpine.data('sprintShowApp', sprintShowApp);

Alpine.start();