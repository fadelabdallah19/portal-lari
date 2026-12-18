import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarDays,
    Download,
    FileText,
    MapPin,
    QrCode,
    ShieldCheck,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatEventDateTime } from '@/lib/events';
import { index as ticketsIndex } from '@/routes/tickets';
import { calendar, pdf, proxy, proxyLetter } from '@/routes/tickets';
import type { TicketDetail } from '@/types';

type Props = {
    registration: TicketDetail;
};

const statusLabels: Record<string, string> = {
    pending: 'Menunggu pembayaran',
    paid: 'Aktif',
    expired: 'Kedaluwarsa',
    cancelled: 'Dibatalkan',
};

export default function TicketShow({ registration }: Props) {
    const proxyForm = useForm({
        proxy_name: registration.proxyName ?? '',
    });

    function submitProxy(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        proxyForm.post(proxy.url(registration.id), {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head
                title={`Tiket ${registration.bib ?? registration.event.name}`}
            />

            <div className="mx-auto w-full max-w-4xl space-y-6 p-4 sm:p-6">
                <Link
                    href={ticketsIndex()}
                    className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Kembali ke tiket saya
                </Link>

                <Card className="gap-0 overflow-hidden py-0">
                    <CardHeader className="border-b bg-muted/30 px-6 py-5">
                        <div className="flex flex-wrap items-start justify-between gap-4">
                            <div className="min-w-0 space-y-1">
                                <p className="text-xs font-medium tracking-wide text-muted-foreground">
                                    E-TICKET
                                </p>
                                <CardTitle className="text-xl">
                                    {registration.event.name}
                                </CardTitle>
                                <CardDescription>
                                    {registration.category}
                                </CardDescription>
                            </div>
                            <Badge
                                variant={
                                    registration.status === 'paid'
                                        ? 'default'
                                        : 'outline'
                                }
                                className="shrink-0 self-start"
                            >
                                {statusLabels[registration.status] ??
                                    registration.status}
                            </Badge>
                        </div>
                    </CardHeader>
                    <CardContent className="grid gap-6 p-6 sm:grid-cols-[220px_minmax(0,1fr)]">
                        <div className="space-y-3">
                            {registration.qr ? (
                                <div
                                    className="mx-auto size-56 [&>svg]:size-full"
                                    dangerouslySetInnerHTML={{
                                        __html: registration.qr.svg,
                                    }}
                                />
                            ) : (
                                <div className="flex aspect-square items-center justify-center rounded-xl border bg-muted/30">
                                    <QrCode className="size-16 text-muted-foreground" />
                                </div>
                            )}
                            <p className="text-center text-xs text-muted-foreground">
                                Tunjukkan QR ini ke petugas RPC
                            </p>
                        </div>

                        <div className="space-y-4 text-sm">
                            <div>
                                <p className="text-xs text-muted-foreground">
                                    Nomor BIB
                                </p>
                                <p className="font-mono text-3xl font-bold">
                                    {registration.bib ?? 'Belum terbit'}
                                </p>
                            </div>
                            {registration.finishTimeSeconds !== null && (
                                <div className="rounded-lg border bg-muted/30 p-3">
                                    <p className="text-xs text-muted-foreground">
                                        Hasil lomba
                                    </p>
                                    <p className="mt-1 font-semibold">
                                        Waktu finis{' '}
                                        {formatFinishTime(
                                            registration.finishTimeSeconds,
                                        )}
                                    </p>
                                    {registration.finishRank !== null && (
                                        <p className="text-muted-foreground">
                                            Peringkat #{registration.finishRank}
                                        </p>
                                    )}
                                </div>
                            )}
                            <div>
                                <p className="text-xs text-muted-foreground">
                                    Peserta
                                </p>
                                <p className="font-medium">
                                    {registration.participantName}
                                </p>
                                <p className="text-muted-foreground">
                                    {registration.participantEmail}
                                </p>
                            </div>
                            <p className="text-muted-foreground">
                                Ukuran jersey:{' '}
                                <span className="font-medium text-foreground">
                                    {registration.jerseySize}
                                </span>
                            </p>
                            <p className="flex items-center gap-2 text-muted-foreground">
                                <CalendarDays className="size-4" />
                                {formatEventDateTime(
                                    registration.event.startAt,
                                )}
                            </p>
                            <p className="flex items-center gap-2 text-muted-foreground">
                                <MapPin className="size-4" />
                                {registration.event.venue}
                                {registration.event.city
                                    ? `, ${registration.event.city}`
                                    : ''}
                            </p>
                            {registration.rpcSlot && (
                                <div className="rounded-lg border p-3">
                                    <p className="font-medium">Jadwal RPC</p>
                                    <p className="text-muted-foreground">
                                        {registration.rpcSlot.location} ·{' '}
                                        {formatEventDateTime(
                                            registration.rpcSlot.startAt,
                                        )}
                                    </p>
                                </div>
                            )}
                            {registration.status === 'paid' && (
                                <div className="rounded-lg border p-3">
                                    <p className="font-medium">
                                        Status race pack
                                    </p>
                                    <ol className="mt-3 grid gap-2 sm:grid-cols-4">
                                        {[
                                            ['paid', 'Lunas'],
                                            ['prepared', 'Disiapkan'],
                                            ['ready', 'Siap diambil'],
                                            ['collected', 'Sudah diambil'],
                                        ].map(([status, label]) => {
                                            const currentIndex = [
                                                'paid',
                                                'prepared',
                                                'ready',
                                                'collected',
                                            ].indexOf(
                                                registration.racepackStatus,
                                            );
                                            const stepIndex = [
                                                'paid',
                                                'prepared',
                                                'ready',
                                                'collected',
                                            ].indexOf(status);

                                            return (
                                                <li
                                                    key={status}
                                                    className={`rounded-md border px-2 py-2 text-sm ${stepIndex <= currentIndex ? 'border-primary bg-primary/5 font-medium text-foreground' : 'text-muted-foreground'}`}
                                                >
                                                    {label}
                                                </li>
                                            );
                                        })}
                                    </ol>
                                </div>
                            )}
                            {registration.handover && (
                                <div className="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    <p className="flex items-center gap-2 font-medium">
                                        <ShieldCheck className="size-4" />
                                        Race pack sudah diambil
                                    </p>
                                    <p>
                                        {registration.handover.receiverName} ·{' '}
                                        {registration.handover.desk} ·{' '}
                                        {formatEventDateTime(
                                            registration.handover.handedAt,
                                        )}
                                    </p>
                                </div>
                            )}

                            <div className="flex flex-wrap gap-2">
                                {registration.status === 'paid' && (
                                    <Button asChild variant="outline">
                                        <a href={calendar.url(registration.id)}>
                                            <CalendarDays />
                                            Tambah ke kalender
                                        </a>
                                    </Button>
                                )}
                                {registration.status === 'paid' && (
                                    <Button asChild>
                                        <a href={pdf.url(registration.id)}>
                                            <Download />
                                            Unduh PDF
                                        </a>
                                    </Button>
                                )}
                                {registration.proxyName && (
                                    <Button asChild variant="outline">
                                        <a
                                            href={proxyLetter.url(
                                                registration.id,
                                            )}
                                        >
                                            <FileText />
                                            Surat kuasa
                                        </a>
                                    </Button>
                                )}
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Pengambilan oleh perwakilan</CardTitle>
                        <CardDescription>
                            Isi nama perwakilan jika race pack akan diambil
                            orang lain.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submitProxy}
                            className="flex flex-col gap-3 sm:flex-row sm:items-end"
                        >
                            <div className="grid flex-1 gap-2">
                                <Label htmlFor="proxy_name">
                                    Nama perwakilan
                                </Label>
                                <Input
                                    id="proxy_name"
                                    value={proxyForm.data.proxy_name}
                                    onChange={(event) =>
                                        proxyForm.setData(
                                            'proxy_name',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Nama lengkap perwakilan"
                                />
                                <InputError
                                    message={proxyForm.errors.proxy_name}
                                />
                            </div>
                            <Button
                                type="submit"
                                disabled={proxyForm.processing}
                            >
                                Simpan
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function formatFinishTime(totalSeconds: number): string {
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;

    return [hours, minutes, seconds]
        .map((value) => String(value).padStart(2, '0'))
        .join(':');
}
