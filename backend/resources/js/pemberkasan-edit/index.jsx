import React from 'react';
import { createRoot } from 'react-dom/client';
import '../../css/app.css';
import PemberkasanEditApp from './PemberkasanEditApp';

function mountPemberkasanEdit() {
    const container = document.getElementById('pemberkasan-edit-root');
    const propsEl = document.getElementById('pemberkasan-edit-props');

    if (!container || !propsEl || container.dataset.mounted === 'true') {
        return;
    }

    let props = {};
    try {
        props = JSON.parse(propsEl.textContent || '{}');
    } catch {
        props = {};
    }

    container.dataset.mounted = 'true';
    createRoot(container).render(
        <React.StrictMode>
            <PemberkasanEditApp {...props} />
        </React.StrictMode>,
    );
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountPemberkasanEdit);
} else {
    mountPemberkasanEdit();
}

document.addEventListener('livewire:navigated', mountPemberkasanEdit);
