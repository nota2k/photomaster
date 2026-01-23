import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['modal', 'image', 'caption', 'prevButton', 'nextButton', 'closeButton'];
    static values = {
        currentIndex: Number,
        totalImages: Number
    }

    connect() {
        this.currentIndexValue = 0;
        this.totalImagesValue = this.imageTargets.length;

        // Fermer la modale avec Escape
        document.addEventListener('keydown', this.handleKeydown.bind(this));
    }

    disconnect() {
        document.removeEventListener('keydown', this.handleKeydown.bind(this));
    }

    open(event) {
        const imageElement = event.currentTarget;
        const imageIndex = parseInt(imageElement.dataset.imageIndex, 10);

        this.currentIndexValue = imageIndex;
        this.showImage();
        this.modalTarget.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    close() {
        this.modalTarget.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    next() {
        if (this.currentIndexValue < this.totalImagesValue - 1) {
            this.currentIndexValue++;
            this.showImage();
        }
    }

    prev() {
        if (this.currentIndexValue > 0) {
            this.currentIndexValue--;
            this.showImage();
        }
    }

    showImage() {
        // Masquer toutes les images
        this.imageTargets.forEach((img, index) => {
            img.classList.toggle('is-active', index === this.currentIndexValue);
        });

        // Mettre à jour la légende
        const activeImage = this.imageTargets[this.currentIndexValue];
        const caption = activeImage.dataset.caption || '';
        this.captionTarget.textContent = caption;

        // Gérer les boutons de navigation
        this.prevButtonTarget.disabled = this.currentIndexValue === 0;
        this.nextButtonTarget.disabled = this.currentIndexValue === this.totalImagesValue - 1;
    }

    handleKeydown(event) {
        if (!this.modalTarget.classList.contains('is-open')) {
            return;
        }

        switch (event.key) {
            case 'Escape':
                this.close();
                break;
            case 'ArrowRight':
                this.next();
                break;
            case 'ArrowLeft':
                this.prev();
                break;
        }
    }

    handleModalClick(event) {
        // Fermer si on clique sur le fond (pas sur l'image)
        if (event.target === this.modalTarget) {
            this.close();
        }
    }
}
