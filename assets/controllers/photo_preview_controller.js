import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['input', 'preview', 'metadata', 'previewSection'];

    connect() {
        console.log('Photo preview controller connected');
    }

    onFileSelect(event) {
        const file = event.target.files[0];

        if (!file) {
            this.hidePreview();
            return;
        }

        // Vérifier le type de fichier
        if (!file.type.match('image/(jpeg|jpg|png)')) {
            alert('Veuillez sélectionner une image JPEG ou PNG');
            this.hidePreview();
            return;
        }

        // Afficher l'aperçu
        this.showPreview(file);

        // Extraire les métadonnées EXIF
        this.extractExif(file);
    }

    showPreview(file) {
        const reader = new FileReader();

        reader.onload = (e) => {
            // Créer l'élément image
            const img = document.createElement('img');
            img.src = e.target.result;
            img.alt = 'Aperçu de la photo';
            img.className = 'photo-preview__image';

            // Vider et ajouter l'image
            this.previewTarget.innerHTML = '';
            this.previewTarget.appendChild(img);

            // Afficher la section de prévisualisation
            this.previewSectionTarget.classList.remove('hidden');
        };

        reader.readAsDataURL(file);
    }

    extractExif(file) {
        const reader = new FileReader();

        reader.onload = (e) => {
            const img = new Image();
            img.src = e.target.result;

            img.onload = () => {
                // Attendre que EXIF soit chargé
                this.waitForExif().then(() => {
                    if (typeof window.EXIF !== 'undefined') {
                        window.EXIF.getData(img, () => {
                            const exifData = window.EXIF.getAllTags(img);
                            this.displayMetadata(exifData, file);
                        });
                    } else {
                        // Si EXIF n'est pas disponible, afficher seulement les infos de base
                        console.warn('EXIF library not loaded');
                        this.displayMetadata({}, file);
                    }
                });
            };
        };

        reader.readAsDataURL(file);
    }

    // Attendre que la bibliothèque EXIF soit chargée
    waitForExif() {
        return new Promise((resolve) => {
            if (typeof window.EXIF !== 'undefined') {
                resolve();
            } else {
                // Attendre jusqu'à 3 secondes
                let attempts = 0;
                const interval = setInterval(() => {
                    attempts++;
                    if (typeof window.EXIF !== 'undefined' || attempts > 30) {
                        clearInterval(interval);
                        resolve();
                    }
                }, 100);
            }
        });
    }

    displayMetadata(exifData, file) {
        const metadata = {
            // Informations fichier
            fileName: file.name,
            fileSize: this.formatFileSize(file.size),
            fileType: file.type,

            // Appareil photo
            cameraMake: exifData.Make || 'Non disponible',
            cameraModel: exifData.Model || 'Non disponible',
            lens: exifData.LensModel || 'Non disponible',

            // Paramètres de prise de vue
            iso: exifData.ISOSpeedRatings || 'Non disponible',
            aperture: exifData.FNumber ? `f/${exifData.FNumber}` : 'Non disponible',
            shutterSpeed: this.formatShutterSpeed(exifData.ExposureTime) || 'Non disponible',
            focalLength: exifData.FocalLength ? `${exifData.FocalLength}mm` : 'Non disponible',

            // Autres informations
            dateTime: exifData.DateTime || 'Non disponible',
            width: exifData.PixelXDimension || 'Non disponible',
            height: exifData.PixelYDimension || 'Non disponible',
            orientation: this.getOrientation(exifData.Orientation),
            flash: this.getFlashStatus(exifData.Flash),
            whiteBalance: this.getWhiteBalance(exifData.WhiteBalance),
            exposureMode: this.getExposureMode(exifData.ExposureMode),
            meteringMode: this.getMeteringMode(exifData.MeteringMode)
        };

        this.renderMetadata(metadata);
    }

    renderMetadata(metadata) {
        const html = `
            <div class="photo-metadata">
                <h3 class="photo-metadata__title">Réglages de l'appareil</h3>

                <div class="photo-metadata__grid">
                    <!-- Paramètres de prise de vue -->
                    <div class="photo-metadata__section photo-metadata__section--highlight">
                        <div class="photo-metadata__list">
                            <div class="photo-metadata__item">
                                <span class="photo-metadata__label">ISO :</span>
                                <span class="photo-metadata__value photo-metadata__value--important">${metadata.iso}</span>
                            </div>
                            <div class="photo-metadata__item">
                                <span class="photo-metadata__label">Ouverture :</span>
                                <span class="photo-metadata__value photo-metadata__value--important">${metadata.aperture}</span>
                            </div>
                            <div class="photo-metadata__item">
                                <span class="photo-metadata__label">Vitesse :</span>
                                <span class="photo-metadata__value photo-metadata__value--important">${metadata.shutterSpeed}</span>
                            </div>
                            <div class="photo-metadata__item">
                                <span class="photo-metadata__label">Focale :</span>
                                <span class="photo-metadata__value photo-metadata__value--important">${metadata.focalLength}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        this.metadataTarget.innerHTML = html;
    }

    hidePreview() {
        this.previewSectionTarget.classList.add('hidden');
        this.previewTarget.innerHTML = '';
        this.metadataTarget.innerHTML = '';
    }

    // Fonctions utilitaires
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    }

    formatShutterSpeed(exposureTime) {
        if (!exposureTime) return null;
        if (exposureTime < 1) {
            return `1/${Math.round(1 / exposureTime)}s`;
        }
        return `${exposureTime}s`;
    }

    getOrientation(value) {
        const orientations = {
            1: 'Normale',
            3: 'Rotation 180°',
            6: 'Rotation 90° horaire',
            8: 'Rotation 90° antihoraire'
        };
        return orientations[value] || 'Non disponible';
    }

    getFlashStatus(value) {
        if (value === undefined) return 'Non disponible';
        return (value & 1) ? 'Flash déclenché' : 'Flash non déclenché';
    }

    getWhiteBalance(value) {
        const modes = {
            0: 'Auto',
            1: 'Manuel'
        };
        return modes[value] || 'Non disponible';
    }

    getExposureMode(value) {
        const modes = {
            0: 'Auto',
            1: 'Manuel',
            2: 'Priorité ouverture',
            3: 'Priorité vitesse'
        };
        return modes[value] || 'Non disponible';
    }

    getMeteringMode(value) {
        const modes = {
            0: 'Inconnu',
            1: 'Moyenne',
            2: 'Pondérée centrale',
            3: 'Spot',
            4: 'Multi-zone',
            5: 'Partielle',
            6: 'Autre'
        };
        return modes[value] || 'Non disponible';
    }
}
