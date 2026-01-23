import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['menu', 'button', 'overlay'];

    connect() {
        // Fermer le menu avec la touche Échap
        this.handleKeydown = this.handleKeydown.bind(this);
        document.addEventListener('keydown', this.handleKeydown);
    }

    disconnect() {
        document.removeEventListener('keydown', this.handleKeydown);
    }

    toggle() {
        const isOpen = this.menuTarget.classList.contains('nav--open');

        if (isOpen) {
            this.close();
        } else {
            this.open();
        }
    }

    open() {
        this.menuTarget.classList.add('nav--open');
        this.buttonTarget.classList.add('burger-button--active');
        this.buttonTarget.setAttribute('aria-expanded', 'true');
        if (this.hasOverlayTarget) {
            this.overlayTarget.classList.add('nav-overlay--active');
        }
        document.body.style.overflow = 'hidden';
    }

    close() {
        this.menuTarget.classList.remove('nav--open');
        this.buttonTarget.classList.remove('burger-button--active');
        this.buttonTarget.setAttribute('aria-expanded', 'false');
        if (this.hasOverlayTarget) {
            this.overlayTarget.classList.remove('nav-overlay--active');
        }
        document.body.style.overflow = '';
    }

    handleKeydown(event) {
        if (event.key === 'Escape' && this.menuTarget.classList.contains('nav--open')) {
            this.close();
        }
    }
}
