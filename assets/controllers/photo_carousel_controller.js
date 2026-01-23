import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['slide', 'counter', 'currentIndex'];

    connect() {
        this.currentSlideIndex = 0;
        this.totalSlides = this.slideTargets.length;
        
        if (this.totalSlides > 0) {
            this.showSlide(0);
            this.updateIndicators();
        }

        // Ajouter la navigation au clavier
        this.handleKeyboard = this.handleKeyboard.bind(this);
        document.addEventListener('keydown', this.handleKeyboard);
    }

    disconnect() {
        document.removeEventListener('keydown', this.handleKeyboard);
    }

    handleKeyboard(event) {
        if (event.key === 'ArrowLeft') {
            this.previous();
        } else if (event.key === 'ArrowRight') {
            this.next();
        }
    }

    next() {
        const nextIndex = (this.currentSlideIndex + 1) % this.totalSlides;
        this.showSlide(nextIndex);
    }

    previous() {
        const prevIndex = (this.currentSlideIndex - 1 + this.totalSlides) % this.totalSlides;
        this.showSlide(prevIndex);
    }

    goToSlide(event) {
        const index = parseInt(event.currentTarget.dataset.index);
        this.showSlide(index);
    }

    showSlide(index) {
        // Cacher toutes les slides
        this.slideTargets.forEach((slide, i) => {
            if (i === index) {
                slide.classList.add('carousel-slide--active');
            } else {
                slide.classList.remove('carousel-slide--active');
            }
        });

        this.currentSlideIndex = index;
        this.updateCounter();
        this.updateIndicators();
    }

    updateCounter() {
        if (this.hasCurrentIndexTarget) {
            this.currentIndexTarget.textContent = this.currentSlideIndex + 1;
        }
    }

    updateIndicators() {
        const indicators = this.element.querySelectorAll('.carousel-indicator');
        indicators.forEach((indicator, i) => {
            if (i === this.currentSlideIndex) {
                indicator.classList.add('carousel-indicator--active');
            } else {
                indicator.classList.remove('carousel-indicator--active');
            }
        });
    }
}
