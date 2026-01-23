import { startStimulusApp } from '@symfony/stimulus-bundle';

// Filtrer les messages de debug de Stimulus dans la console
const originalLog = console.log;
console.log = function(...args) {
    const message = args.join(' ');
    // Ignorer les messages de debug Stimulus
    if (message.includes('#starting') ||
        message.includes('#initialize') ||
        message.includes('#connect') ||
        message.includes('#start') ||
        message.includes('application #')) {
        return;
    }
    originalLog.apply(console, args);
};

const app = startStimulusApp();
// register any custom, 3rd party controllers here
// app.register('some_controller_name', SomeImportedController);
