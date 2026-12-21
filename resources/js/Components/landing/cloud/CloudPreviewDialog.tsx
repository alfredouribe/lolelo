import { Link, usePage } from '@inertiajs/react';
import { useId, useLayoutEffect, useRef } from 'react';

import GoogleSignInButton from '@/Components/GoogleSignInButton';
import { useT } from '@/i18n';
import { routeIf } from '@/lib/routes';
import type { SharedPropsData } from '@/types/generated';

import type { DeckCard } from './deck';
import TemplateStage from './TemplateStage';

export const PREVIEW_TRANSITION = 'cloud-card';

type Props = {
    card: DeckCard | null;
    onClose: () => void;
    onTry: (card: DeckCard) => void;
};

/**
 * Big live preview of a cloud card (AC-006-15/16). Native <dialog>: focus trap, Esc and top layer for
 * free. The preview box carries the view-transition-name the clicked tile had, so the tile "grows" into it.
 */
export default function CloudPreviewDialog({ card, onClose, onTry }: Props) {
    const t = useT();
    const { auth } = usePage<SharedPropsData>().props;
    const ref = useRef<HTMLDialogElement>(null);
    const titleId = useId();
    const descId = useId();
    const dashboard = routeIf('dashboard');

    // Layout effect: runs inside flushSync, so the dialog is open in the view transition's "after" snapshot.
    useLayoutEffect(() => {
        const dialog = ref.current;
        if (!dialog) return;
        if (card && !dialog.open) {
            if (typeof dialog.showModal === 'function') dialog.showModal();
            else dialog.setAttribute('open', '');
        } else if (!card && dialog.open) {
            if (typeof dialog.close === 'function') dialog.close();
            else dialog.removeAttribute('open');
        }
    }, [card]);

    const width = typeof window === 'undefined' ? 960 : Math.min(1024, window.innerWidth * 0.92) - 16;
    const height = typeof window === 'undefined' ? 520 : Math.min(560, window.innerHeight * 0.6);

    return (
        <dialog
            ref={ref}
            aria-labelledby={titleId}
            aria-describedby={descId}
            onCancel={(e) => {
                e.preventDefault();
                onClose();
            }}
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
            className="m-auto w-[1024px] max-w-[92vw] overflow-visible bg-transparent p-0 text-neutral-100 backdrop:bg-neutral-950/60 backdrop:backdrop-blur-md"
        >
            {card && (
                <div className="flex flex-col gap-2 rounded-xl border border-white/10 bg-[#0d1117] p-2 shadow-2xl">
                    <div
                        className="flex items-center justify-center rounded-lg bg-[#11141b]"
                        style={{
                            viewTransitionName: PREVIEW_TRANSITION,
                            height,
                            backgroundImage: 'conic-gradient(#14171f 25%, #181c25 0 50%, #14171f 0 75%, #181c25 0)',
                            backgroundSize: '28px 28px',
                        }}
                        data-testid="cloud-preview"
                    >
                        <TemplateStage card={card} width={width} height={height} maxScale={2.2} />
                    </div>
                    <div className="flex flex-col gap-3 rounded-lg bg-neutral-950 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <h2 id={titleId} className="truncate text-sm font-medium">
                                {card.template.name} · {card.variables.rank_label}
                            </h2>
                            <p id={descId} className="text-xs text-neutral-400">
                                {t('landing.cloudPreviewHint')}
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                onClick={() => onTry(card)}
                                className="inline-flex h-9 items-center rounded-full bg-white px-4 text-sm font-medium text-neutral-950 hover:bg-neutral-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-400"
                            >
                                {t('landing.cloudTry')} ↓
                            </button>
                            {auth.user && dashboard ? (
                                <Link
                                    href={dashboard}
                                    className="inline-flex h-9 items-center rounded-full border border-white/15 px-4 text-sm font-medium hover:bg-white/5"
                                >
                                    {t('landing.goToPanel')}
                                </Link>
                            ) : (
                                <GoogleSignInButton className="h-9 rounded-full" />
                            )}
                            <button
                                type="button"
                                onClick={onClose}
                                aria-label={t('landing.cloudClose')}
                                className="inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/15 text-neutral-300 hover:bg-white/5 hover:text-white"
                            >
                                <svg aria-hidden="true" viewBox="0 0 16 16" width="14" height="14">
                                    <path
                                        d="M3 3l10 10M13 3L3 13"
                                        stroke="currentColor"
                                        strokeWidth="1.6"
                                        fill="none"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </dialog>
    );
}
