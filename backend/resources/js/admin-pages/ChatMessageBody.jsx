import React from 'react';
import { ExternalLink, Play } from 'lucide-react';

const URL_REGEX = /(https?:\/\/[^\s]+|www\.[^\s]+)/gi;

function normalizeHref(raw) {
    return /^https?:\/\//i.test(raw) ? raw : `https://${raw}`;
}

function extractYoutubeId(rawUrl) {
    try {
        const u = new URL(normalizeHref(rawUrl));
        const host = u.hostname.replace(/^www\./, '').toLowerCase();
        if (host === 'youtu.be') {
            return u.pathname.split('/').filter(Boolean)[0] || null;
        }
        if (host === 'youtube.com' || host === 'm.youtube.com') {
            if (u.pathname === '/watch') return u.searchParams.get('v');
            const parts = u.pathname.split('/').filter(Boolean);
            if (parts[0] === 'shorts' || parts[0] === 'embed' || parts[0] === 'live') {
                return parts[1] || null;
            }
        }
    } catch {
        return null;
    }
    return null;
}

export default function ChatMessageBody({ body, isMine = false, compact = false }) {
    if (!body) return null;

    const parts = body.split(URL_REGEX);
    const matches = body.match(URL_REGEX) || [];
    const firstYoutubeId = matches.map(extractYoutubeId).find(Boolean) || null;
    const firstYoutubeUrl = firstYoutubeId
        ? normalizeHref(matches.find((m) => extractYoutubeId(m) === firstYoutubeId))
        : null;

    return (
        <div>
            <p className={`whitespace-pre-wrap break-words pr-5 leading-relaxed`}>
                {parts.map((part, idx) => {
                    if (idx % 2 === 1) {
                        const href = normalizeHref(part);
                        return (
                            <a
                                key={idx}
                                href={href}
                                target="_blank"
                                rel="noopener noreferrer"
                                onClick={(e) => e.stopPropagation()}
                                className={`break-all underline underline-offset-2 ${
                                    isMine
                                        ? 'text-white hover:text-white/85'
                                        : 'text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300'
                                }`}
                            >
                                {part}
                            </a>
                        );
                    }
                    return <React.Fragment key={idx}>{part}</React.Fragment>;
                })}
            </p>

            {firstYoutubeId && firstYoutubeUrl && (
                <a
                    href={firstYoutubeUrl}
                    target="_blank"
                    rel="noopener noreferrer"
                    onClick={(e) => e.stopPropagation()}
                    className={`mt-2 block overflow-hidden rounded-xl border transition ${
                        isMine
                            ? 'border-white/25 bg-white/10 hover:bg-white/20'
                            : 'border-gray-200 bg-gray-50 hover:bg-gray-100 dark:border-white/10 dark:bg-gray-800 dark:hover:bg-gray-700/80'
                    }`}
                >
                    <div className="relative">
                        <img
                            src={`https://img.youtube.com/vi/${firstYoutubeId}/mqdefault.jpg`}
                            alt="YouTube Thumbnail"
                            className={`w-full object-cover ${compact ? 'max-h-32' : 'max-h-44'}`}
                            loading="lazy"
                        />
                        <span className="absolute inset-0 flex items-center justify-center bg-black/25">
                            <span className="flex size-10 items-center justify-center rounded-full bg-rose-600 text-white shadow-lg">
                                <Play className="size-4 fill-white" />
                            </span>
                        </span>
                    </div>
                    <div className="flex items-center justify-between gap-2 px-2.5 py-1.5 text-[11px] font-semibold">
                        <span className="truncate">Tonton di YouTube</span>
                        <ExternalLink className="size-3 shrink-0" />
                    </div>
                </a>
            )}
        </div>
    );
}
