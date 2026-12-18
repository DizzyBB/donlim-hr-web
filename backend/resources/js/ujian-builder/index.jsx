import React from 'react';
import { createRoot } from 'react-dom/client';
import '../../css/app.css';
import UjianBuilderApp from './UjianBuilderApp';

function mountUjianBuilder() {
    const container = document.getElementById('ujian-builder-root');
    const propsEl = document.getElementById('ujian-builder-props');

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
            <UjianBuilderApp {...props} />
        </React.StrictMode>,
    );
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountUjianBuilder);
} else {
    mountUjianBuilder();
}

document.addEventListener('livewire:navigated', mountUjianBuilder);
