import * as React from 'react';
import { LanguageProvider } from '@/components/language-provider';
import {
    MotionProvider,
    ScrollProgressBar,
} from '@/components/ui/motion-primitives';
import { SiteHeader } from '@/components/sections/site-header';
import { SiteFooter } from '@/components/sections/site-footer';

export function PublicLayout({
    children,
    examMode = false,
}: {
    children: React.ReactNode;
    examMode?: boolean;
}) {
    return (
        <MotionProvider>
            <LanguageProvider>
                <div className="flex min-h-screen flex-col bg-background text-foreground">
                    {!examMode && <ScrollProgressBar />}
                    {!examMode && <SiteHeader />}
                    <main
                        id="main-content"
                        className={examMode ? 'flex-1' : 'flex-1 pt-24'}
                    >
                        {children}
                    </main>
                    {!examMode && <SiteFooter />}
                </div>
            </LanguageProvider>
        </MotionProvider>
    );
}
