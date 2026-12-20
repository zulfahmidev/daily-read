import AppLogoIcon from '@/components/app-logo-icon';
import ThemeToggle from '@/components/theme-toggle';

interface AuthLayoutProps {
    children: React.ReactNode;
    title?: string;
    description?: string;
}

export default function AuthSimpleLayout({ children, title, description }: AuthLayoutProps) {
    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center p-6 md:p-10">
            <div className="from-brand-soft pointer-events-none absolute inset-x-0 top-0 h-72 bg-gradient-to-b to-transparent opacity-70" />
            <ThemeToggle className="absolute top-[max(1rem,env(safe-area-inset-top))] right-4" />
            <div className="relative w-full max-w-sm">
                <div className="flex flex-col gap-8">
                    <div className="flex flex-col items-center gap-5">
                        <AppLogoIcon className="size-16 rounded-[18px] shadow-lg shadow-orange-500/20" />
                        <div className="space-y-1.5 text-center">
                            <h1 className="font-serif text-3xl font-medium tracking-tight">{title}</h1>
                            <p className="text-muted-foreground text-sm">{description}</p>
                        </div>
                    </div>
                    <div className="bg-card rounded-2xl border p-6 shadow-sm">{children}</div>
                </div>
            </div>
        </div>
    );
}
