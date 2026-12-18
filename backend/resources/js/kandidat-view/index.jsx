import React, { useState } from 'react';
import { createRoot } from 'react-dom/client';
import KandidatViewModal from './KandidatViewModal';
import DocPreviewModal from './DocPreviewModal';
import { InlineNoteEditor, InlineStatusSelect } from './InlineCellEditor';

const mountedRoots = new WeakMap();

function mountNode(el, Component, extraProps = {}) {
    if (!el || mountedRoots.has(el)) return;
    const raw = el.getAttribute('data-payload');
    if (!raw) return;

    try {
        const data = JSON.parse(raw);
        const root = createRoot(el);
        mountedRoots.set(el, root);
        root.render(<Component data={data} hostEl={el} {...extraProps} />);
    } catch (err) {
        console.error('Failed to mount React component:', err);
    }
}

function mountKandidatViewModal(el) {
    mountNode(el, KandidatViewModal);
}

window.mountKandidatViewModal = mountKandidatViewModal;

let globalPreviewSetter = null;
function GlobalDocPreviewHost() {
    const [doc, setDoc] = useState(null);
    globalPreviewSetter = setDoc;
    return <DocPreviewModal doc={doc} onClose={() => setDoc(null)} />;
}

let previewHostMounted = false;
function ensurePreviewHost() {
    if (previewHostMounted || !document.body) return;
    previewHostMounted = true;
    const container = document.createElement('div');
    container.id = 'global-doc-preview-root';
    document.body.appendChild(container);
    createRoot(container).render(<GlobalDocPreviewHost />);
}

window.openDocPreviewModal = (doc) => {
    ensurePreviewHost();
    if (globalPreviewSetter) {
        globalPreviewSetter(doc);
    } else {
        setTimeout(() => globalPreviewSetter?.(doc), 30);
    }
};

function scanAndMount() {
    ensurePreviewHost();
    document
        .querySelectorAll('[data-kandidat-view-root]')
        .forEach((el) => mountNode(el, KandidatViewModal));
    document
        .querySelectorAll('[data-inline-status-root]')
        .forEach((el) => mountNode(el, InlineStatusSelect));
    document
        .querySelectorAll('[data-inline-note-root]')
        .forEach((el) => mountNode(el, InlineNoteEditor));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scanAndMount);
} else {
    scanAndMount();
}

const observer = new MutationObserver(() => scanAndMount());
observer.observe(document.body, { childList: true, subtree: true });
