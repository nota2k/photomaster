// Configuration globale de Trix
// Ce fichier doit être chargé AVANT le contrôleur Trix

// Attendre que Trix soit chargé
document.addEventListener('DOMContentLoaded', () => {
    if (window.Trix) {
        const { config } = window.Trix;

        if (config && config.blockAttributes) {
            // Configurer Trix pour utiliser <p> au lieu de <div>
            config.blockAttributes.default = {
                tagName: 'p',
                breakOnReturn: true
            };

            // Configuration pour les paragraphes
            config.blockAttributes.paragraph = {
                tagName: 'p',
                breakOnReturn: true
            };

            // Ajouter les configurations pour les titres
            // terminal: true empêche les titres d'être dans des paragraphes
            // breakOnReturn: true crée un nouveau paragraphe quand on appuie sur Entrée
            // group: false empêche le groupement avec d'autres blocs
            config.blockAttributes.heading1 = {
                tagName: 'h2',
                terminal: true,
                breakOnReturn: true,
                group: false,
                nestable: false,
                exclusive: true
            };

            config.blockAttributes.heading2 = {
                tagName: 'h3',
                terminal: true,
                breakOnReturn: true,
                group: false,
                nestable: false,
                exclusive: true
            };

            console.log('Trix configuré pour utiliser des balises <p>, <h2> et <h3>');
        }
    }
});

// Configuration alternative : écouter l'événement trix-initialize
document.addEventListener('trix-initialize', (event) => {
    const editor = event.target;

    // S'assurer que les nouveaux paragraphes utilisent <p>
    if (window.Trix && window.Trix.config) {
        const { config } = window.Trix;

        if (config.blockAttributes) {
            config.blockAttributes.default = {
                tagName: 'p',
                breakOnReturn: true
            };
        }
    }
});
