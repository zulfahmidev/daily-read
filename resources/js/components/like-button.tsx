import { cn } from '@/lib/utils';
import { router } from '@inertiajs/react';
import { Heart } from 'lucide-react';
import { useEffect, useState } from 'react';

interface Props {
    readingId: number;
    liked: boolean;
    variant?: 'icon' | 'pill';
    className?: string;
}

/** Optimistic like toggle; the server is the source of truth once it answers. */
export default function LikeButton({ readingId, liked, variant = 'icon', className }: Props) {
    const [optimistic, setOptimistic] = useState(liked);
    const [pending, setPending] = useState(false);

    useEffect(() => setOptimistic(liked), [liked]);

    const toggle = (e: React.MouseEvent) => {
        e.preventDefault();
        e.stopPropagation();
        if (pending) return;

        const next = !optimistic;
        setOptimistic(next);
        setPending(true);
        router.post(
            route('readings.like', readingId),
            { liked: next },
            {
                preserveScroll: true,
                preserveState: true,
                // Drop prefetched pages so no stale "liked" state is shown afterwards.
                onSuccess: () => router.flushAll(),
                onError: () => setOptimistic(liked),
                onFinish: () => setPending(false),
            },
        );
    };

    const label = optimistic ? 'Unlike' : 'Like';

    if (variant === 'pill') {
        return (
            <button
                type="button"
                onClick={toggle}
                aria-pressed={optimistic}
                className={cn(
                    'inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-medium transition-all active:scale-95',
                    optimistic
                        ? 'border-rose-500/30 bg-rose-500/10 text-rose-600 dark:text-rose-400'
                        : 'border-border hover:bg-accent text-muted-foreground hover:text-foreground',
                    className,
                )}
            >
                <Heart className={cn('size-4 transition-transform', optimistic && 'scale-110 fill-current')} />
                {optimistic ? 'Liked' : 'Like this reading'}
            </button>
        );
    }

    return (
        <button
            type="button"
            onClick={toggle}
            aria-pressed={optimistic}
            aria-label={label}
            title={label}
            className={cn(
                'flex size-9 shrink-0 items-center justify-center rounded-full transition-all active:scale-90',
                optimistic ? 'text-rose-500' : 'text-muted-foreground/60 hover:text-rose-500 hover:bg-rose-500/10',
                className,
            )}
        >
            <Heart className={cn('size-[18px]', optimistic && 'fill-current')} />
        </button>
    );
}
