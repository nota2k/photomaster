import { Controller } from '@hotwired/stimulus';
import 'trix';

export default class extends Controller {
    static targets = ['input'];

    connect() {
        // Personnalisation de Trix si nécessaire
        this.element.addEventListener('trix-attachment-add', this.uploadAttachment.bind(this));
    }

    uploadAttachment(event) {
        const attachment = event.attachment;

        if (attachment.file) {
            this.uploadFile(attachment);
        }
    }

    uploadFile(attachment) {
        const file = attachment.file;
        const formData = new FormData();
        formData.append('file', file);

        // Récupérer le token CSRF depuis le meta tag
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        const headers = {};
        if (csrfToken) {
            headers['X-CSRF-Token'] = csrfToken;
        }

        fetch('/prof/cours/upload-image', {
            method: 'POST',
            body: formData,
            headers: headers
        })
        .then(response => response.json())
        .then(data => {
            if (data.url) {
                attachment.setAttributes({
                    url: data.url,
                    href: data.url
                });
            } else {
                console.error('Upload failed:', data);
            }
        })
        .catch(error => {
            console.error('Upload error:', error);
        });
    }
}
