import React from 'react';
import { createRoot } from 'react-dom/client';
import CalendarTrainingApp from './CalendarTrainingApp';

function mountCalendarTraining() {
    const rootEl = document.getElementById('calendar-training-root');
    const propsEl = document.getElementById('calendar-training-props');

    if (!rootEl || !propsEl) return;
    if (rootEl.dataset.mounted === '1') return;

    try {
        const props = JSON.parse(propsEl.textContent || '{}');
        rootEl.dataset.mounted = '1';
        createRoot(rootEl).render(<CalendarTrainingApp {...props} />);
    } catch (err) {
        console.error('Failed to mount CalendarTrainingApp:', err);
    }
}

document.addEventListener('DOMContentLoaded', mountCalendarTraining);
document.addEventListener('livewire:navigated', mountCalendarTraining);
mountCalendarTraining();
