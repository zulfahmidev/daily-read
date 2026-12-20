import { Appearance, useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';
import { Monitor, Moon, Sun } from 'lucide-react';

const options: { value: Appearance; icon: typeof Sun; label: string }[] = [
    { value: 'light', icon: Sun, label: 'Light' },
    { value: 'dark', icon: Moon, label: 'Dark' },
    { value: 'system', icon: Monitor, label: 'System' },
];

export default function ThemeToggle({ className }: { className?: string }) {
    const { appearance, updateAppearance } = useAppearance();

    return (
        <div role="radiogroup" aria-label="Theme" className={cn('bg-muted inline-flex items-center rounded-full p-0.5', className)}>
            {options.map(({ value, icon: Icon, label }) => (
                <button
                    key={value}
                    type="button"
                    role="radio"
                    aria-checked={appearance === value}
                    aria-label={label}
                    title={label}
                    onClick={() => updateAppearance(value)}
                    className={cn(
                        'text-muted-foreground hover:text-foreground flex size-7 items-center justify-center rounded-full transition-colors',
                        appearance === value && 'bg-background text-foreground shadow-sm',
                    )}
                >
                    <Icon className="size-3.5" />
                </button>
            ))}
        </div>
    );
}
