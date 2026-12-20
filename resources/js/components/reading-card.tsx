import LikeButton from '@/components/like-button';
import { formatDate, isToday, readingTimeLabel } from '@/lib/format';
import { cn } from '@/lib/utils';
import { ReadingSummary } from '@/types';
import { Link } from '@inertiajs/react';
import { Check, Clock } from 'lucide-react';

export default function ReadingCard({ reading, featured = false }: { reading: ReadingSummary; featured?: boolean }) {
    const today = isToday(reading.date);

    return (
        <Link
            href={route('readings.show', reading.id)}
            prefetch
            className={cn(
                'group bg-card relative block rounded-2xl border p-5 transition-all hover:-translate-y-0.5 hover:shadow-lg hover:shadow-black/[0.04] sm:p-6 dark:hover:shadow-black/30',
                featured && !reading.read && 'from-brand-soft/70 to-card bg-gradient-to-br',
                reading.read && 'bg-card/60',
            )}
        >
            <div className="text-muted-foreground flex items-center gap-2 text-xs font-medium">
                {!reading.read && <span className="bg-brand size-2 rounded-full" aria-label="Unread" />}
                {today && <span className="bg-brand rounded-full px-2 py-0.5 text-[11px] font-semibold text-white">Today</span>}
                <time dateTime={reading.date}>{formatDate(reading.date, 'short')}</time>
                {reading.category && (
                    <>
                        <span aria-hidden>·</span>
                        <span className="text-brand">{reading.category}</span>
                    </>
                )}
            </div>

            <div className="mt-2.5 flex items-start gap-3">
                <div className="min-w-0 flex-1">
                    <h2
                        className={cn(
                            'group-hover:text-brand font-serif leading-snug font-medium tracking-tight text-balance transition-colors [overflow-wrap:anywhere]',
                            featured ? 'text-[1.7rem]' : 'text-[1.35rem]',
                            reading.read && 'text-foreground/60',
                        )}
                    >
                        {reading.title}
                    </h2>
                    <p className={cn('text-muted-foreground mt-2 text-[15px] leading-relaxed [overflow-wrap:anywhere]', featured ? 'line-clamp-3' : 'line-clamp-2')}>
                        {reading.excerpt}
                    </p>
                </div>
                <LikeButton readingId={reading.id} liked={reading.liked} className="-mt-1 -mr-2" />
            </div>

            <div className="text-muted-foreground mt-4 flex items-center gap-3 text-xs">
                <span className="inline-flex items-center gap-1.5">
                    <Clock className="size-3.5" />
                    {readingTimeLabel(reading.reading_time)}
                </span>
                {reading.read && (
                    <span className="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400">
                        <Check className="size-3.5" /> Read
                    </span>
                )}
            </div>
        </Link>
    );
}
