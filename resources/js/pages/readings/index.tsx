import FilterBar from '@/components/filter-bar';
import ReadingCard from '@/components/reading-card';
import ReaderLayout from '@/layouts/reader-layout';
import { CategoryOption, Paginated, ReadingFilters, ReadingStatus, ReadingSummary } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, BookOpen, Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

interface Props {
    readings: Paginated<ReadingSummary>;
    categories: CategoryOption[];
    filters: ReadingFilters;
}

/** Visit the list with the given filters; defaults are left out of the URL. */
function visit(filters: ReadingFilters) {
    const params: Record<string, string | number> = {};
    if (filters.search.trim()) params.search = filters.search.trim();
    if (filters.category) params.category = filters.category;
    if (filters.status !== 'all') params.status = filters.status;

    router.get(route('home'), params, { preserveState: true, preserveScroll: true, replace: true });
}

function greeting(): string {
    const h = new Date().getHours();
    if (h < 12) return 'Good morning';
    if (h < 18) return 'Good afternoon';
    return 'Good evening';
}

export default function Index({ readings, categories, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const first = useRef(true);

    useEffect(() => {
        if (first.current) {
            first.current = false;
            return;
        }
        const timer = setTimeout(() => visit({ ...filters, search }), 300);
        return () => clearTimeout(timer);
    }, [search]);

    const isSearching = filters.search !== '';
    const isFiltered = isSearching || filters.category !== null || filters.status !== 'all';
    const showFeatured = !isFiltered && readings.current_page === 1;
    const changeFilters = (changes: { category?: number | null; status?: ReadingStatus }) => visit({ ...filters, search, ...changes });

    return (
        <ReaderLayout>
            <Head title="Readings" />

            <section className="pt-4 pb-6">
                <p className="text-muted-foreground text-sm font-medium">{greeting()}</p>
                <h1 className="mt-1 font-serif text-4xl font-medium tracking-tight sm:text-[2.75rem]">Your daily reads</h1>
            </section>

            <div className="relative mb-4">
                <Search className="text-muted-foreground pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2" />
                <input
                    type="search"
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder="Search by title…"
                    aria-label="Search readings by title"
                    className="bg-card placeholder:text-muted-foreground focus:ring-ring/30 focus:border-ring h-12 w-full rounded-xl border pr-11 pl-11 text-[15px] shadow-sm outline-none transition-shadow focus:ring-4 [&::-webkit-search-cancel-button]:hidden"
                />
                {search && (
                    <button
                        type="button"
                        onClick={() => setSearch('')}
                        aria-label="Clear search"
                        className="text-muted-foreground hover:text-foreground hover:bg-accent absolute top-1/2 right-3 flex size-7 -translate-y-1/2 items-center justify-center rounded-full"
                    >
                        <X className="size-4" />
                    </button>
                )}
            </div>

            <FilterBar categories={categories} category={filters.category} status={filters.status} onChange={changeFilters} />

            {isFiltered && (
                <p className="text-muted-foreground mb-4 text-sm">
                    {readings.total} {readings.total === 1 ? 'reading' : 'readings'}
                    {isSearching && <> for “{filters.search}”</>}
                </p>
            )}

            {readings.data.length === 0 ? (
                <EmptyState filtered={isFiltered} status={filters.status} />
            ) : (
                <div className="grid gap-4">
                    {readings.data.map((reading, i) => (
                        <ReadingCard key={reading.id} reading={reading} featured={showFeatured && i === 0} />
                    ))}
                </div>
            )}

            {readings.last_page > 1 && (
                <nav className="mt-10 flex items-center justify-between" aria-label="Pagination">
                    <PageLink href={readings.prev_page_url} direction="prev" />
                    <span className="text-muted-foreground text-sm tabular-nums">
                        Page {readings.current_page} of {readings.last_page}
                    </span>
                    <PageLink href={readings.next_page_url} direction="next" />
                </nav>
            )}
        </ReaderLayout>
    );
}

function PageLink({ href, direction }: { href: string | null; direction: 'prev' | 'next' }) {
    const content =
        direction === 'prev' ? (
            <>
                <ArrowLeft className="size-4" /> Newer
            </>
        ) : (
            <>
                Older <ArrowRight className="size-4" />
            </>
        );
    const cls = 'inline-flex h-10 items-center gap-2 rounded-full border px-4 text-sm font-medium transition-colors';

    if (!href) {
        return <span className={`${cls} text-muted-foreground/50 pointer-events-none border-dashed`}>{content}</span>;
    }

    return (
        <Link href={href} preserveScroll={false} className={`${cls} bg-card hover:bg-accent`}>
            {content}
        </Link>
    );
}

function EmptyState({ filtered, status }: { filtered: boolean; status: ReadingStatus }) {
    const copy: Record<string, [string, string]> = {
        unread: ['All caught up', 'You have read everything here. Nice!'],
        read: ['Nothing read yet', 'Readings you finish will show up here.'],
        liked: ['No likes yet', 'Tap the heart on readings you enjoy.'],
    };
    const [title, body] = filtered
        ? (copy[status] ?? ['No matching readings', 'Try a different word or filter.'])
        : ['Nothing to read yet', 'The first reading will appear here as soon as it is written.'];

    return (
        <div className="flex flex-col items-center rounded-2xl border border-dashed px-6 py-16 text-center">
            <div className="bg-brand-soft text-brand flex size-12 items-center justify-center rounded-full">
                <BookOpen className="size-5" />
            </div>
            <h2 className="mt-4 font-medium">{title}</h2>
            <p className="text-muted-foreground mt-1 max-w-xs text-sm">{body}</p>
        </div>
    );
}
