import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['button'];

    connect() {
        this.handleScroll = this.handleScroll.bind(this);
        window.addEventListener('scroll', this.handleScroll, { passive: true });

        // Vérifier la position initiale
        this.handleScroll();
    }

    disconnect() {
        window.removeEventListener('scroll', this.handleScroll);
    }

    handleScroll() {
        // Afficher le bouton après 300px de scroll
        if (window.scrollY > 300) {
            this.buttonTarget.classList.add('scroll-to-top--visible');
        } else {
            this.buttonTarget.classList.remove('scroll-to-top--visible');
        }
    }

    scrollToTop() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    }
}
