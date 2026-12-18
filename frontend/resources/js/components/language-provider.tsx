'use client';

import * as React from 'react';
import {
    companyContent,
    type Locale,
    type CompanyContent,
} from '@/lib/company-data';

interface LanguageContextValue {
    locale: Locale;
    setLocale: (locale: Locale) => void;
    toggleLocale: () => void;
    t: CompanyContent;
}

const LanguageContext = React.createContext<LanguageContextValue | null>(null);

const LOCALE_STORAGE_KEY = 'donlim_locale';

function getInitialLocale(): Locale {
    if (typeof window === 'undefined') {
        return 'id';
    }

    try {
        const stored = window.localStorage.getItem(LOCALE_STORAGE_KEY);
        if (stored === 'id' || stored === 'zh') {
            return stored;
        }
    } catch {
        // Abaikan jika localStorage tidak tersedia (private mode / kebijakan browser)
    }

    return 'id';
}

export function LanguageProvider({ children }: { children: React.ReactNode }) {
    const [locale, setLocaleState] = React.useState<Locale>(getInitialLocale);

    const setLocale = React.useCallback((next: Locale) => {
        setLocaleState(next);
        try {
            window.localStorage.setItem(LOCALE_STORAGE_KEY, next);
        } catch {
            // Abaikan kegagalan penulisan storage
        }
    }, []);

    React.useEffect(() => {
        document.documentElement.lang = locale === 'zh' ? 'zh-CN' : 'id';
    }, [locale]);

    const toggleLocale = React.useCallback(() => {
        setLocaleState((prev) => {
            const next: Locale = prev === 'id' ? 'zh' : 'id';
            try {
                window.localStorage.setItem(LOCALE_STORAGE_KEY, next);
            } catch {
                // Abaikan kegagalan penulisan storage
            }
            return next;
        });
    }, []);

    const value = React.useMemo(
        () => ({
            locale,
            setLocale,
            toggleLocale,
            t: companyContent[locale],
        }),
        [locale, setLocale, toggleLocale],
    );

    return (
        <LanguageContext.Provider value={value}>
            {children}
        </LanguageContext.Provider>
    );
}

export function useLanguage() {
    const ctx = React.useContext(LanguageContext);
    if (!ctx) {
        throw new Error('useLanguage must be used within a LanguageProvider');
    }
    return ctx;
}
