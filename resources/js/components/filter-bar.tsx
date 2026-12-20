import { cn } from '@/lib/utils';
import { CategoryOption, ReadingStatus } from '@/types';

const statuses: { value: ReadingStatus; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'unread', label: 'Unread' },
    { value: 'read', label: 'Read' },
    { value: 'liked', label: 'Liked' },
];

interface Props {
    categories: CategoryOption[];
    category: number | null;
    status: ReadingStatus;
    onChange: (changes: { category?: number | null; status?: ReadingStatus }) => void;
}

export default function FilterBar({ categories, category, status, onChange }: Props) {
    return (
        <div className="mb-6 space-y-3">
            <div role="radiogroup" aria-label="Status" className="bg-muted inline-flex w-full rounded-xl p-1 sm:w-auto">
                {statuses.map((s) => (
                    <button
                        key={s.value}
                        type="button"
                        role="radio"
                        aria-checked={status === s.value}
                        onClick={() => onChange({ status: s.value })}
                        className={cn(
                            'text-muted-foreground hover:text-foreground flex-1 rounded-lg px-4 py-1.5 text-sm font-medium transition-colors sm:flex-none',
                            status === s.value && 'bg-background text-foreground shadow-sm',
                        )}
                    >
                        {s.label}
                    </button>
                ))}
            </div>

            {categories.length > 0 && (
                <div className="-mx-5 overflow-x-auto px-5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    <div role="radiogroup" aria-label="Category" className="flex w-max gap-2">
                        <Chip active={category === null} onClick={() => onChange({ category: null })}>
                            All topics
                        </Chip>
                        {categories.map((c) => (
                            <Chip key={c.id} active={category === c.id} onClick={() => onChange({ category: c.id })}>
                                {c.name}
                            </Chip>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}

function Chip({ active, onClick, children }: { active: boolean; onClick: () => void; children: React.ReactNode }) {
    return (
        <button
            type="button"
            role="radio"
            aria-checked={active}
            onClick={onClick}
            className={cn(
                'rounded-full border px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition-colors',
                active ? 'border-brand bg-brand text-white' : 'bg-card text-muted-foreground hover:text-foreground hover:border-foreground/20',
            )}
        >
            {children}
        </button>
    );
}
