import AppLogoIcon from '@/components/app-logo-icon';
import ThemeToggle from '@/components/theme-toggle';
import { Link, router } from '@inertiajs/react';
import { LogOut } from 'lucide-react';
import { ReactNode } from 'react';

export default function ReaderLayout({ children, header }: { children: ReactNode; header?: ReactNode }) {
    return (
        <div className="min-h-svh">
            <header className="bg-background/80 supports-[backdrop-filter]:bg-background/65 sticky top-0 z-30 border-b border-border/60 pt-[env(safe-area-inset-top)] backdrop-blur-xl">
                <div className="mx-auto flex h-14 max-w-3xl items-center gap-3 px-5">
                    <Link href={route('home')} className="flex items-center gap-2.5 rounded-lg" prefetch>
                        <AppLogoIcon className="size-7 rounded-[8px] shadow-sm" />
                        <span className="text-[15px] font-semibold tracking-tight">Daily Read</span>
                    </Link>
                    <div className="ml-auto flex items-center gap-2">
                        <ThemeToggle />
                        <Link
                            href={route('logout')}
                            method="post"
                            as="button"
                            onSuccess={() => router.flushAll()}
                            aria-label="Log out"
                            title="Log out"
                            className="text-muted-foreground hover:text-foreground hover:bg-accent flex size-8 items-center justify-center rounded-full transition-colors"
                        >
                            <LogOut className="size-4" />
                        </Link>
                    </div>
                </div>
                {header}
            </header>
            <main className="mx-auto max-w-3xl px-5 pt-6 pb-[calc(4rem+env(safe-area-inset-bottom))]">{children}</main>
        </div>
    );
}
