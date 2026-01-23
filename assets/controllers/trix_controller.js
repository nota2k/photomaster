import { Controller } from '@hotwired/stimulus';
import 'trix';

export default class extends Controller {
    static targets = ['input'];

    connect() {
        console.log('Trix controller connected');

        // Configurer Trix pour utiliser <p> au lieu de <div>
        this.configureTrixParagraphs();

        // Désactiver les attachments par défaut et utiliser des images directes
        this.element.addEventListener('trix-file-accept', this.handleFileAccept.bind(this));

        // Intercepter l'ajout de fichiers pour les convertir en images
        this.element.addEventListener('trix-attachment-add', this.handleAttachmentAdd.bind(this));

        // Ajouter les boutons personnalisés pour les images
        this.addCustomImageButtons();

        // Écouter les changements pour appliquer les styles aux images
        this.observeEditorChanges();
    }

    handleFileAccept(event) {
        // Accepter uniquement les images
        const file = event.file;
        if (!file.type.match(/^image\/(jpeg|png|gif|webp)/)) {
            event.preventDefault();
            alert('Seules les images (JPEG, PNG, GIF, WebP) sont autorisées.');
        }
    }

    handleAttachmentAdd(event) {
        const attachment = event.attachment;

        if (attachment.file) {
            // Empêcher l'affichage par défaut de l'attachment
            event.preventDefault();

            // Uploader le fichier et insérer l'image directement
            this.uploadAndInsertImage(attachment);
        }
    }

    uploadAndInsertImage(attachment) {
        const file = attachment.file;
        const formData = new FormData();
        formData.append('file', file);

        // Récupérer le token CSRF depuis le meta tag
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        const headers = {};
        if (csrfToken) {
            headers['X-CSRF-Token'] = csrfToken;
        }

        // Afficher un indicateur de chargement
        const editor = this.element.querySelector('trix-editor').editor;
        const position = editor.getSelectedRange()[0];

        // Insérer un texte temporaire
        editor.insertString('⏳ Upload en cours...');
        const loadingPosition = position;

        fetch('/prof/cours/upload-image', {
            method: 'POST',
            body: formData,
            headers: headers
        })
        .then(response => response.json())
        .then(data => {
            if (data.url) {
                // Supprimer le texte de chargement
                editor.setSelectedRange([loadingPosition, loadingPosition + 20]);
                editor.deleteInDirection('forward');

                // Insérer l'image directement dans le HTML
                const imageHtml = `<figure class="trix-image trix-image--medium trix-image--center" contenteditable="false">
                    <img src="${data.url}" data-trix-mutable="true" data-image-size="medium" data-image-align="center">
                </figure>`;

                editor.insertHTML(imageHtml);

                // Appliquer les styles après un court délai
                setTimeout(() => {
                    this.applyStylesToAllImages();
                }, 100);
            } else {
                console.error('Upload failed:', data);
                // Supprimer le texte de chargement en cas d'erreur
                editor.setSelectedRange([loadingPosition, loadingPosition + 20]);
                editor.deleteInDirection('forward');
                alert('Erreur lors de l\'upload de l\'image');
            }
        })
        .catch(error => {
            console.error('Upload error:', error);
            // Supprimer le texte de chargement en cas d'erreur
            editor.setSelectedRange([loadingPosition, loadingPosition + 20]);
            editor.deleteInDirection('forward');
            alert('Erreur lors de l\'upload de l\'image');
        });
    }

    addCustomImageButtons() {
        // Attendre que Trix soit complètement chargé
        setTimeout(() => {
            const toolbar = this.element.querySelector('trix-toolbar');
            if (!toolbar) return;

            // Vérifier si les boutons existent déjà
            if (toolbar.querySelector('.trix-button-group--custom-tools')) {
                return;
            }

            // Créer un groupe de boutons pour les titres
            const headingButtonGroup = document.createElement('span');
            headingButtonGroup.className = 'trix-button-group trix-button-group--heading-tools';
            headingButtonGroup.innerHTML = `
                <button type="button" class="trix-button trix-button--icon trix-button--icon-heading-1"
                        data-trix-attribute="heading1" title="Titre 1 (H2)">
                    <span class="trix-button__label">H2</span>
                </button>
                <button type="button" class="trix-button trix-button--icon trix-button--icon-heading-2"
                        data-trix-attribute="heading2" title="Titre 2 (H3)">
                    <span class="trix-button__label">H3</span>
                </button>
            `;

            // Créer un groupe de boutons pour les images
            const imageButtonGroup = document.createElement('span');
            imageButtonGroup.className = 'trix-button-group trix-button-group--image-tools trix-button-group--custom-tools';
            imageButtonGroup.innerHTML = `
                <button type="button" class="trix-button trix-button--icon trix-button--icon-image-small"
                        data-trix-action="x-image-small" title="Image petite (25%)">
                    <span class="trix-button__label">S</span>
                </button>
                <button type="button" class="trix-button trix-button--icon trix-button--icon-image-medium"
                        data-trix-action="x-image-medium" title="Image moyenne (50%)">
                    <span class="trix-button__label">M</span>
                </button>
                <button type="button" class="trix-button trix-button--icon trix-button--icon-image-large"
                        data-trix-action="x-image-large" title="Image grande (75%)">
                    <span class="trix-button__label">L</span>
                </button>
                <button type="button" class="trix-button trix-button--icon trix-button--icon-image-full"
                        data-trix-action="x-image-full" title="Image pleine largeur (100%)">
                    <span class="trix-button__label">XL</span>
                </button>
                <span class="trix-button-group-spacer"></span>
                <button type="button" class="trix-button trix-button--icon trix-button--icon-align-left"
                        data-trix-action="x-align-left" title="Aligner à gauche">
                    <span class="trix-button__label">←</span>
                </button>
                <button type="button" class="trix-button trix-button--icon trix-button--icon-align-center"
                        data-trix-action="x-align-center" title="Centrer">
                    <span class="trix-button__label">↔</span>
                </button>
                <button type="button" class="trix-button trix-button--icon trix-button--icon-align-right"
                        data-trix-action="x-align-right" title="Aligner à droite">
                    <span class="trix-button__label">→</span>
                </button>
            `;

            // Insérer les groupes de boutons après le groupe de formatage de texte
            const textToolsGroup = toolbar.querySelector('.trix-button-group--text-tools');
            if (textToolsGroup) {
                textToolsGroup.after(headingButtonGroup);
                headingButtonGroup.after(imageButtonGroup);
            } else {
                toolbar.appendChild(headingButtonGroup);
                toolbar.appendChild(imageButtonGroup);
            }

            // Ajouter les gestionnaires d'événements
            this.setupImageButtonHandlers();
        }, 100);
    }

    setupImageButtonHandlers() {
        document.addEventListener('trix-action-invoke', (event) => {
            const action = event.actionName;

            if (action.startsWith('x-image-')) {
                event.preventDefault();
                const size = action.replace('x-image-', '');
                this.setImageSize(size);
            } else if (action.startsWith('x-align-')) {
                event.preventDefault();
                const align = action.replace('x-align-', '');
                this.setImageAlign(align);
            }
        });
    }

    setImageSize(size) {
        const selectedImage = this.getSelectedImage();
        if (!selectedImage) {
            alert('Veuillez cliquer sur une image d\'abord');
            return;
        }

        // Mettre à jour l'attribut data-image-size
        selectedImage.setAttribute('data-image-size', size);

        // Mettre à jour les classes de la figure parente
        const figure = selectedImage.closest('figure');
        if (figure) {
            figure.classList.remove('trix-image--small', 'trix-image--medium', 'trix-image--large', 'trix-image--full');
            figure.classList.add(`trix-image--${size}`);
        }
    }

    setImageAlign(align) {
        const selectedImage = this.getSelectedImage();
        if (!selectedImage) {
            alert('Veuillez cliquer sur une image d\'abord');
            return;
        }

        // Mettre à jour l'attribut data-image-align
        selectedImage.setAttribute('data-image-align', align);

        // Mettre à jour les classes de la figure parente
        const figure = selectedImage.closest('figure');
        if (figure) {
            figure.classList.remove('trix-image--left', 'trix-image--center', 'trix-image--right');
            figure.classList.add(`trix-image--${align}`);
        }
    }

    getSelectedImage() {
        const editor = this.element.querySelector('trix-editor');
        if (!editor) return null;

        // Obtenir la sélection actuelle
        const selection = window.getSelection();
        if (!selection.rangeCount) return null;

        const range = selection.getRangeAt(0);
        let element = range.startContainer;

        // Si c'est un nœud texte, prendre son parent
        if (element.nodeType === Node.TEXT_NODE) {
            element = element.parentElement;
        }

        // Chercher l'image la plus proche
        const img = element.closest ? element.closest('img') : null;
        if (img && editor.contains(img)) {
            return img;
        }

        // Chercher dans les enfants de l'élément sélectionné
        if (element.querySelector) {
            const imgInside = element.querySelector('img');
            if (imgInside) {
                return imgInside;
            }
        }

        return null;
    }

    observeEditorChanges() {
        const editor = this.element.querySelector('trix-editor');
        if (!editor) return;

        // Observer les changements dans l'éditeur
        const observer = new MutationObserver(() => {
            this.applyStylesToAllImages();
        });

        observer.observe(editor, {
            childList: true,
            subtree: true
        });

        // Appliquer les styles initiaux
        setTimeout(() => {
            this.applyStylesToAllImages();
        }, 200);
    }

    applyStylesToAllImages() {
        const editor = this.element.querySelector('trix-editor');
        if (!editor) return;

        const images = editor.querySelectorAll('img[data-image-size]');

        images.forEach(img => {
            const size = img.getAttribute('data-image-size') || 'medium';
            const align = img.getAttribute('data-image-align') || 'center';

            // S'assurer que l'image est dans une figure
            let figure = img.closest('figure');
            if (!figure) {
                figure = document.createElement('figure');
                figure.className = 'trix-image';
                figure.setAttribute('contenteditable', 'false');
                img.parentNode.insertBefore(figure, img);
                figure.appendChild(img);
            }

            // Appliquer les classes
            figure.classList.remove('trix-image--small', 'trix-image--medium', 'trix-image--large', 'trix-image--full');
            figure.classList.remove('trix-image--left', 'trix-image--center', 'trix-image--right');
            figure.classList.add(`trix-image--${size}`);
            figure.classList.add(`trix-image--${align}`);

            // Rendre l'image cliquable
            img.style.cursor = 'pointer';

            // Ajouter un gestionnaire de clic si pas déjà présent
            if (!img.dataset.clickHandlerAdded) {
                img.addEventListener('click', (e) => {
                    e.preventDefault();
                    // Sélectionner l'image
                    const selection = window.getSelection();
                    const range = document.createRange();
                    range.selectNode(img);
                    selection.removeAllRanges();
                    selection.addRange(range);
                });
                img.dataset.clickHandlerAdded = 'true';
            }
        });
    }

    configureTrixParagraphs() {
        // Configurer Trix pour utiliser des balises <p> au lieu de <div>
        // Cette configuration doit être faite avant que l'éditeur ne soit initialisé
        if (window.Trix) {
            // Modifier la configuration des blocs de Trix
            const { config } = window.Trix;

            if (config && config.blockAttributes) {
                // Remplacer la configuration par défaut pour utiliser <p>
                config.blockAttributes.default = {
                    tagName: 'p',
                    breakOnReturn: true
                };

                // S'assurer que les autres types de blocs sont aussi en <p>
                if (!config.blockAttributes.paragraph) {
                    config.blockAttributes.paragraph = {
                        tagName: 'p',
                        breakOnReturn: true
                    };
                }

                // Configurer les titres pour qu'ils ne soient jamais dans des <p>
                if (config.blockAttributes.heading1) {
                    config.blockAttributes.heading1.terminal = true;
                    config.blockAttributes.heading1.breakOnReturn = true;
                    config.blockAttributes.heading1.group = false;
                }

                if (config.blockAttributes.heading2) {
                    config.blockAttributes.heading2.terminal = true;
                    config.blockAttributes.heading2.breakOnReturn = true;
                    config.blockAttributes.heading2.group = false;
                }
            }
        }
    }
}
