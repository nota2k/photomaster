import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['modal', 'modalImage'];

    connect() {
        console.log('Photo modal controller connected');

        // Fermer la modale avec la touche Échap
        this.handleKeydown = this.handleKeydown.bind(this);
        document.addEventListener('keydown', this.handleKeydown);
    }

    disconnect() {
        document.removeEventListener('keydown', this.handleKeydown);
    }

    openModal(event) {
        const imageUrl = event.params.image || event.currentTarget.dataset.photoModalImageParam;

        if (!imageUrl) {
            console.error('No image URL provided');
            return;
        }

        this.modalImageTarget.src = imageUrl;
        this.modalTarget.classList.add('photo-modal--active');
        document.body.style.overflow = 'hidden';
    }

    closeModal() {
        this.modalTarget.classList.remove('photo-modal--active');
        document.body.style.overflow = '';

        // Réinitialiser l'image après l'animation
        setTimeout(() => {
            this.modalImageTarget.src = '';
        }, 300);
    }

    closeOnBackdrop(event) {
        // Fermer uniquement si on clique sur le fond, pas sur l'image
        if (event.target === this.modalTarget) {
            this.closeModal();
        }
    }

    handleKeydown(event) {
        if (event.key === 'Escape' && this.modalTarget.classList.contains('photo-modal--active')) {
            this.closeModal();
        }
    }
}
