import type { ReactNode } from 'react';
import { Card, CardContent } from '@/components/ui/card';
import { cn } from '@/lib/utils';

type Tone = 'primary' | 'teal' | 'amber' | 'violet' | 'neutral';

const toneClasses: Record<Tone, string> = {
    primary: 'bg-primary/10 text-primary ring-primary/15',
    teal: 'bg-chart-2/10 text-chart-2 ring-chart-2/15',
    amber: 'bg-chart-4/15 text-chart-4 ring-chart-4/20',
    violet: 'bg-chart-5/10 text-chart-5 ring-chart-5/15',
    neutral: 'bg-muted text-muted-foreground ring-border',
};

type Props = {
    icon?: ReactNode;
    label: string;
    value: number | string;
    hint?: string;
    tone?: Tone;
};

export function StatCard({
    icon,
    label,
    value,
    hint,
    tone = 'primary',
}: Props) {
    return (
        <Card className="group relative overflow-hidden">
            <div className="pointer-events-none absolute -top-8 -right-8 size-24 rounded-full bg-primary/5 blur-2xl transition-colors group-hover:bg-primary/10" />
            <CardContent className="relative flex items-start justify-between gap-3 pt-6">
                <div className="min-w-0">
                    <p className="text-[11px] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                        {label}
                    </p>
                    <p className="mt-2 truncate text-2xl font-extrabold tracking-tight">
                        {value}
                    </p>
                    {hint && (
                        <p className="mt-1 text-xs text-muted-foreground">
                            {hint}
                        </p>
                    )}
                </div>
                {icon && (
                    <span
                        className={cn(
                            'flex size-10 shrink-0 items-center justify-center rounded-xl ring-1 [&_svg]:size-4',
                            toneClasses[tone],
                        )}
                    >
                        {icon}
                    </span>
                )}
            </CardContent>
        </Card>
    );
}
