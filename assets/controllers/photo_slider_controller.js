import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['track', 'modal', 'modalImage', 'modalTitle', 'modalCounter', 'photo'];

    connect() {
        this.scrollAmount = 300; // Pixels à défiler à chaque clic
        this.currentPhotoIndex = 0;

        // Ajouter la gestion du clavier
        this.handleKeydown = this.handleKeydown.bind(this);
        document.addEventListener('keydown', this.handleKeydown);
    }

    disconnect() {
        document.removeEventListener('keydown', this.handleKeydown);
    }

    scrollLeft() {
        this.trackTarget.scrollBy({
            left: -this.scrollAmount,
            behavior: 'smooth'
        });
    }

    scrollRight() {
        this.trackTarget.scrollBy({
            left: this.scrollAmount,
            behavior: 'smooth'
        });
    }

    openModal(event) {
        const photoIndex = parseInt(event.currentTarget.dataset.photoIndex);
        this.showPhoto(photoIndex);

        this.modalTarget.classList.add('photo-modal--active');
        document.body.style.overflow = 'hidden';
    }

    closeModal(event) {
        // Empêcher la fermeture si on clique sur l'image elle-même
        if (event.target === this.modalImageTarget) {
            return;
        }

        this.modalTarget.classList.remove('photo-modal--active');
        document.body.style.overflow = '';
    }

    stopPropagation(event) {
        // Empêcher la propagation du clic pour ne pas fermer la modale
        if (event.target !== this.modalImageTarget) {
            event.stopPropagation();
        }
    }

    previousPhoto(event) {
        event.stopPropagation();
        const totalPhotos = this.photoTargets.length;
        this.currentPhotoIndex = (this.currentPhotoIndex - 1 + totalPhotos) % totalPhotos;
        this.showPhoto(this.currentPhotoIndex);
    }

    nextPhoto(event) {
        event.stopPropagation();
        const totalPhotos = this.photoTargets.length;
        this.currentPhotoIndex = (this.currentPhotoIndex + 1) % totalPhotos;
        this.showPhoto(this.currentPhotoIndex);
    }

    showPhoto(index) {
        this.currentPhotoIndex = index;
        const photo = this.photoTargets[index];

        if (photo) {
            const photoUrl = photo.dataset.photoUrl;
            const photoTitle = photo.dataset.photoTitle;

            this.modalImageTarget.src = photoUrl;
            this.modalImageTarget.alt = photoTitle;
            this.modalTitleTarget.textContent = photoTitle;

            if (this.hasModalCounterTarget) {
                this.modalCounterTarget.textContent = `${index + 1} / ${this.photoTargets.length}`;
            }
        }
    }

    handleKeydown(event) {
        if (!this.modalTarget.classList.contains('photo-modal--active')) {
            return;
        }

        if (event.key === 'Escape') {
            this.closeModal(event);
        } else if (event.key === 'ArrowLeft') {
            this.previousPhoto(event);
        } else if (event.key === 'ArrowRight') {
            this.nextPhoto(event);
        }
    }
}
