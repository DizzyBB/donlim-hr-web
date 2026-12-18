import React from 'react';
import { createRoot } from 'react-dom/client';
import AdminChatApp from './AdminChatApp';
import AdminChatWidgetApp from './AdminChatWidgetApp';
import HrGuideApp from './HrGuideApp';
import OperationalAnalyticsApp from './OperationalAnalyticsApp';
import RecruitmentPipelineApp from './RecruitmentPipelineApp';
import SystemSettingsApp from './SystemSettingsApp';
import TrashCenterApp from './TrashCenterApp';

const REGISTRY = [
    {
        rootId: 'recruitment-pipeline-root',
        propsId: 'recruitment-pipeline-props',
        Component: RecruitmentPipelineApp,
    },
    {
        rootId: 'operational-analytics-root',
        propsId: 'operational-analytics-props',
        Component: OperationalAnalyticsApp,
    },
    {
        rootId: 'system-settings-root',
        propsId: 'system-settings-props',
        Component: SystemSettingsApp,
    },
    {
        rootId: 'trash-center-root',
        propsId: 'trash-center-props',
        Component: TrashCenterApp,
    },
    {
        rootId: 'hr-guide-root',
        propsId: 'hr-guide-props',
        Component: HrGuideApp,
    },
    {
        rootId: 'admin-chat-root',
        propsId: 'admin-chat-props',
        Component: AdminChatApp,
    },
    {
        rootId: 'admin-chat-widget-root',
        propsId: 'admin-chat-widget-props',
        Component: AdminChatWidgetApp,
    },
];

function mountAdminPages() {
    for (const { rootId, propsId, Component } of REGISTRY) {
        const rootEl = document.getElementById(rootId);
        if (!rootEl || rootEl.dataset.mounted === '1') continue;

        let props = {};
        if (propsId) {
            const propsEl = document.getElementById(propsId);
            if (propsEl) {
                try {
                    props = JSON.parse(propsEl.textContent || '{}');
                } catch (err) {
                    console.error(`Failed to parse props for ${rootId}:`, err);
                }
            }
        }

        rootEl.dataset.mounted = '1';
        createRoot(rootEl).render(<Component {...props} />);
    }
}

document.addEventListener('DOMContentLoaded', mountAdminPages);
document.addEventListener('livewire:navigated', mountAdminPages);
mountAdminPages();
