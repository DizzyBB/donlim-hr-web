import React from 'react';
import { createRoot } from 'react-dom/client';
import CertificateBuilderApp from './CertificateBuilderApp';

function mountCertificateBuilder() {
    const rootEl = document.getElementById('certificate-builder-root');
    const propsEl = document.getElementById('certificate-builder-props');

    if (!rootEl || !propsEl) return;
    if (rootEl.dataset.mounted === '1') return;

    try {
        const props = JSON.parse(propsEl.textContent || '{}');
        rootEl.dataset.mounted = '1';
        createRoot(rootEl).render(<CertificateBuilderApp {...props} />);
    } catch (err) {
        console.error('Failed to mount CertificateBuilderApp:', err);
    }
}

document.addEventListener('DOMContentLoaded', mountCertificateBuilder);
document.addEventListener('livewire:navigated', mountCertificateBuilder);
mountCertificateBuilder();
