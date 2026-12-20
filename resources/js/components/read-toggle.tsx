import { cn } from '@/lib/utils';
import { router } from '@inertiajs/react';
import { Check, Circle } from 'lucide-react';
import { useEffect, useState } from 'react';

/** Sends the current user's read status; drops prefetched pages so lists show the new state. */
export function setReadStatus(readingId: number, read: boolean, callbacks: { onError?: () => void; onFinish?: () => void } = {}) {
    router.post(
        route('readings.read', readingId),
        { read },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => router.flushAll(),
            ...callbacks,
        },
    );
}

export default function ReadToggle({ readingId, read, className }: { readingId: number; read: boolean; className?: string }) {
    const [optimistic, setOptimistic] = useState(read);
    const [pending, setPending] = useState(false);

    useEffect(() => setOptimistic(read), [read]);

    const toggle = () => {
        if (pending) return;
        const next = !optimistic;
        setOptimistic(next);
        setPending(true);
        setReadStatus(readingId, next, { onError: () => setOptimistic(read), onFinish: () => setPending(false) });
    };

    return (
        <button
            type="button"
            onClick={toggle}
            aria-pressed={optimistic}
            className={cn(
                'inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-medium transition-all active:scale-95',
                optimistic
                    ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                    : 'border-border text-muted-foreground hover:bg-accent hover:text-foreground',
                className,
            )}
        >
            {optimistic ? <Check className="size-4" /> : <Circle className="size-4" />}
            {optimistic ? 'Read' : 'Mark as read'}
        </button>
    );
}
