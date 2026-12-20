import LikeButton from '@/components/like-button';
import ReadToggle, { setReadStatus } from '@/components/read-toggle';
import ReaderLayout from '@/layouts/reader-layout';
import { formatDate, readingTimeLabel } from '@/lib/format';
import { Reading } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Clock } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import Markdown from 'react-markdown';
import remarkGfm from 'remark-gfm';

function useScrollProgress(): number {
    const [progress, setProgress] = useState(0);

    useEffect(() => {
        const update = () => {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            setProgress(max > 0 ? Math.min(1, window.scrollY / max) : 0);
        };
        update();
        window.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        return () => {
            window.removeEventListener('scroll', update);
            window.removeEventListener('resize', update);
        };
    }, []);

    return progress;
}

/** Marks the reading as read once the end of the article scrolls into view. */
function useAutoMarkRead(readingId: number, alreadyRead: boolean) {
    const sentinel = useRef<HTMLDivElement>(null);
    const done = useRef(alreadyRead);

    useEffect(() => {
        done.current = alreadyRead;
    }, [readingId, alreadyRead]);

    useEffect(() => {
        const el = sentinel.current;
        if (!el || done.current) return;

        const observer = new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting && !done.current) {
                done.current = true;
                setReadStatus(readingId, true);
                observer.disconnect();
            }
        });
        observer.observe(el);
        return () => observer.disconnect();
    }, [readingId]);

    return sentinel;
}

export default function Show({ reading }: { reading: Reading }) {
    const progress = useScrollProgress();
    const endOfArticle = useAutoMarkRead(reading.id, reading.read);

    return (
        <ReaderLayout
            header={
                <div className="bg-border/40 absolute inset-x-0 bottom-0 h-0.5">
                    <div className="bg-brand h-full origin-left" style={{ transform: `scaleX(${progress})` }} />
                </div>
            }
        >
            <Head title={reading.title} />

            <Link
                href={route('home')}
                className="text-muted-foreground hover:text-foreground -ml-1 inline-flex items-center gap-1.5 rounded-md px-1 py-1 text-sm transition-colors"
            >
                <ArrowLeft className="size-4" /> All readings
            </Link>

            <article className="mx-auto mt-6 max-w-[42rem] min-w-0">
                <header className="mb-10">
                    {reading.category && (
                        <span className="bg-brand-soft text-brand inline-block rounded-full px-3 py-1 text-xs font-semibold">{reading.category}</span>
                    )}
                    <h1 className="mt-4 font-serif text-[2.1rem] leading-[1.15] font-medium tracking-tight text-balance [overflow-wrap:anywhere] sm:text-5xl">
                        {reading.title}
                    </h1>
                    <div className="text-muted-foreground mt-5 flex items-center gap-3 text-sm">
                        <div className="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
                            <time dateTime={reading.date} className="whitespace-nowrap">
                                <span className="sm:hidden">{formatDate(reading.date, 'short')}</span>
                                <span className="hidden sm:inline">{formatDate(reading.date)}</span>
                            </time>
                            <span aria-hidden>·</span>
                            <span className="inline-flex items-center gap-1.5 whitespace-nowrap">
                                <Clock className="size-3.5" />
                                {readingTimeLabel(reading.reading_time)}
                            </span>
                        </div>
                        <LikeButton readingId={reading.id} liked={reading.liked} className="ml-auto" />
                    </div>
                </header>

                <div className="reading-prose">
                    <Markdown remarkPlugins={[remarkGfm]}>{reading.content}</Markdown>
                </div>

                <div ref={endOfArticle} aria-hidden className="h-px" />

                <footer className="mt-14 flex flex-col items-center gap-4 border-t pt-10 text-center">
                    <p className="text-muted-foreground text-sm">Enjoyed it? Your likes help shape future readings.</p>
                    <div className="flex flex-wrap items-center justify-center gap-2">
                        <LikeButton readingId={reading.id} liked={reading.liked} variant="pill" />
                        <ReadToggle readingId={reading.id} read={reading.read} />
                    </div>
                </footer>
            </article>
        </ReaderLayout>
    );
}
