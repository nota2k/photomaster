import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        threshold: { type: Number, default: 200 }
    }

    connect() {
        this.lastScrollY = window.scrollY;
        this.isHidden = false;

        this.handleScroll = this.handleScroll.bind(this);
        window.addEventListener('scroll', this.handleScroll, { passive: true });
    }

    disconnect() {
        window.removeEventListener('scroll', this.handleScroll);
    }

    handleScroll() {
        const currentScrollY = window.scrollY;
        const scrollDifference = currentScrollY - this.lastScrollY;

        // Si on scroll vers le bas et qu'on a dépassé le seuil
        if (scrollDifference > 0 && currentScrollY > this.thresholdValue && !this.isHidden) {
            this.hide();
        }
        // Si on scroll vers le haut
        else if (scrollDifference < 0 && this.isHidden) {
            this.show();
        }

        this.lastScrollY = currentScrollY;
    }

    hide() {
        this.element.classList.add('site-header--hidden');
        this.isHidden = true;
    }

    show() {
        this.element.classList.remove('site-header--hidden');
        this.isHidden = false;
    }
}
