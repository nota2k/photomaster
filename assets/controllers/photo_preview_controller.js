import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['input', 'preview', 'metadata', 'submitButton'];

    connect() {
        console.log('Photo preview controller connected');
    }

    async handleFileSelect(event) {
        const file = event.target.files[0];

        if (!file) {
            this.hidePreview();
            return;
        }

        // Vérifier que c'est un fichier image
        const validExtensions = ['raw', 'nef', 'cr2', 'cr3', 'dng', 'arw', 'orf', 'rw2', 'raf', 'crw'];
        const extension = file.name.split('.').pop().toLowerCase();

        if (!validExtensions.includes(extension)) {
            this.showError('Format de fichier non supporté');
            return;
        }

        // Afficher les informations du fichier
        this.showPreview(file);

        // Activer le bouton de soumission
        if (this.hasSubmitButtonTarget) {
            this.submitButtonTarget.disabled = false;
        }
    }

    showPreview(file) {
        if (!this.hasPreviewTarget) return;

        const fileSize = (file.size / 1024 / 1024).toFixed(2);
        const fileName = file.name;
        const fileType = file.type || 'application/octet-stream';
        const extension = file.name.split('.').pop().toUpperCase();

        // Déterminer l'icône et la couleur selon le format
        const formatInfo = this.getFormatInfo(extension);

        // Créer le HTML de prévisualisation
        const previewHTML = `
            <div class="photo-preview-container">
                <div class="photo-preview-header">
                    <h3>📷 Aperçu de la photo</h3>
                    <button type="button" class="button-close" data-action="click->photo-preview#clearPreview">✕</button>
                </div>

                <div class="photo-preview-content">
                    <div class="photo-preview-placeholder">
                        <div class="file-icon-large" style="color: ${formatInfo.color}">
                            ${formatInfo.icon}
                        </div>
                        <div class="file-format-badge" style="background: ${formatInfo.color}">
                            ${extension}
                        </div>
                        <p class="file-name-large">${fileName}</p>
                        <p class="file-description">${formatInfo.description}</p>
                    </div>

                    <div class="photo-metadata-preview">
                        <h4>📁 Informations du fichier</h4>
                        <div class="metadata-grid-preview">
                            <div class="metadata-item-preview">
                                <span class="metadata-label">Nom :</span>
                                <span class="metadata-value">${fileName}</span>
                            </div>
                            <div class="metadata-item-preview">
                                <span class="metadata-label">Taille :</span>
                                <span class="metadata-value">${fileSize} MB</span>
                            </div>
                            <div class="metadata-item-preview">
                                <span class="metadata-label">Type :</span>
                                <span class="metadata-value">${fileType}</span>
                            </div>
                            <div class="metadata-item-preview">
                                <span class="metadata-label">Format :</span>
                                <span class="metadata-value">${extension}</span>
                            </div>
                        </div>

                        <div class="metadata-note">
                            <p>ℹ️ <strong>Note :</strong> Les métadonnées EXIF complètes (appareil, paramètres de prise de vue, etc.) seront extraites et affichées après l'upload du fichier.</p>
                        </div>
                    </div>
                </div>
            </div>
        `;

        this.previewTarget.innerHTML = previewHTML;
        this.previewTarget.style.display = 'block';
    }

    getFormatInfo(extension) {
        const formats = {
            'NEF': {
                color: '#FFC107',
                description: 'Nikon RAW',
                icon: `<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>`
            },
            'CR2': {
                color: '#E91E63',
                description: 'Canon RAW',
                icon: `<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>`
            },
            'CR3': {
                color: '#E91E63',
                description: 'Canon RAW (nouvelle génération)',
                icon: `<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>`
            },
            'ARW': {
                color: '#2196F3',
                description: 'Sony RAW',
                icon: `<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>`
            },
            'DNG': {
                color: '#00BCD4',
                description: 'Adobe Digital Negative',
                icon: `<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>`
            },
            'ORF': {
                color: '#009688',
                description: 'Olympus RAW',
                icon: `<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>`
            },
            'RAF': {
                color: '#4CAF50',
                description: 'Fujifilm RAW',
                icon: `<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>`
            },
            'RW2': {
                color: '#FF5722',
                description: 'Panasonic RAW',
                icon: `<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>`
            },
            'RAW': {
                color: '#9C27B0',
                description: 'Format RAW générique',
                icon: `<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>`
            }
        };

        return formats[extension] || {
            color: '#5017E9',
            description: 'Fichier photo RAW',
            icon: `<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
            </svg>`
        };
    }

    showError(message) {
        if (!this.hasPreviewTarget) return;

        this.previewTarget.innerHTML = `
            <div class="photo-preview-error">
                <p>❌ ${message}</p>
            </div>
        `;
        this.previewTarget.style.display = 'block';
    }

    hidePreview() {
        if (this.hasPreviewTarget) {
            this.previewTarget.innerHTML = '';
            this.previewTarget.style.display = 'none';
        }

        if (this.hasSubmitButtonTarget) {
            this.submitButtonTarget.disabled = true;
        }
    }

    clearPreview(event) {
        event.preventDefault();

        // Réinitialiser l'input file
        if (this.hasInputTarget) {
            this.inputTarget.value = '';
        }

        this.hidePreview();
    }
}
