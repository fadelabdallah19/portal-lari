import { Head } from '@inertiajs/react';
import {
    CheckCircle2,
    RefreshCw,
    ScanLine,
    ShieldAlert,
    WifiOff,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatEventDateTime } from '@/lib/events';
import { handover as handoverRoute } from '@/routes/rpc';
import { scan as scanRoute } from '@/routes/rpc';
import { sync as syncRoute } from '@/routes/rpc';
import type { RpcEvent, RpcScanResult } from '@/types';

type Props = {
    events: RpcEvent[];
};

type OfflineItem = {
    event_id: number;
    registration_id: number;
    qr_payload: string;
    desk: string;
    receiver_type: 'self' | 'proxy';
    receiver_name: string;
    handed_at: string;
    client_uuid: string;
};

const offlineKey = 'portal-lari-rpc-offline';

export default function RpcIndex({ events }: Props) {
    const [eventId, setEventId] = useState(String(events[0]?.id ?? ''));
    const [desk, setDesk] = useState('Meja 1');
    const [receiverType, setReceiverType] = useState<'self' | 'proxy'>('self');
    const [receiverName, setReceiverName] = useState('');
    const [qrPayload, setQrPayload] = useState('');
    const [result, setResult] = useState<RpcScanResult | null>(null);
    const [message, setMessage] = useState<string | null>(null);
    const [processing, setProcessing] = useState(false);
    const [offlineItems, setOfflineItems] = useState<OfflineItem[]>(() => {
        if (typeof window === 'undefined') {
            return [];
        }

        try {
            return JSON.parse(
                window.localStorage.getItem(offlineKey) ?? '[]',
            ) as OfflineItem[];
        } catch {
            return [];
        }
    });

    const selectedEvent = useMemo(
        () => events.find((event) => event.id === Number(eventId)),
        [eventId, events],
    );

    async function scan() {
        setProcessing(true);
        setMessage(null);

        try {
            const response = await fetchJson(scanRoute.url(), {
                event_id: Number(eventId),
                qr_payload: qrPayload,
                desk,
            });
            setResult(response as RpcScanResult);
        } catch (error) {
            setResult(null);
            setMessage(
                error instanceof Error
                    ? error.message
                    : 'Gagal memindai QR.',
            );
        } finally {
            setProcessing(false);
        }
    }

    async function submitHandover() {
        if (!result?.registration) {
            return;
        }

        setProcessing(true);
        setMessage(null);

        const payload = {
            event_id: Number(eventId),
            registration_id: result.registration.id,
            qr_payload: qrPayload,
            desk,
            receiver_type: receiverType,
            receiver_name:
                receiverType === 'self'
                    ? result.registration.name
                    : receiverName,
            handed_at: new Date().toISOString(),
            client_uuid: crypto.randomUUID(),
        };

        try {
            const response = await fetchJson(handoverRoute.url(), payload);
            setResult(response as RpcScanResult);
            setQrPayload('');
        } catch (error) {
            if (error instanceof TypeError) {
                const queued = [...offlineItems, payload as OfflineItem];
                setOfflineItems(queued);
                window.localStorage.setItem(offlineKey, JSON.stringify(queued));
                setMessage(
                    'Koneksi terputus. Serah terima disimpan offline dan bisa disinkronkan.',
                );
            } else {
                setMessage(
                    error instanceof Error
                        ? error.message
                        : 'Gagal menyimpan serah terima.',
                );
            }
        } finally {
            setProcessing(false);
        }
    }

    async function syncOffline() {
        if (offlineItems.length === 0) {
            return;
        }

        setProcessing(true);
        setMessage(null);

        try {
            const response = await fetchJson(syncRoute.url(), {
                items: offlineItems,
            });
            setOfflineItems([]);
            window.localStorage.removeItem(offlineKey);
            setMessage(
                `Sinkronisasi selesai: ${(response as { results: unknown[] }).results.length} item diproses.`,
            );
        } catch (error) {
            setMessage(
                error instanceof Error
                    ? error.message
                    : 'Gagal sinkronisasi.',
            );
        } finally {
            setProcessing(false);
        }
    }

    return (
        <>
            <Head title="Scan Race Pack" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 sm:p-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">
                            Scan & serah terima race pack
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Pindai QR tiket, verifikasi peserta, lalu catat
                            serah terima.
                        </p>
                    </div>
                    {offlineItems.length > 0 && (
                        <Button
                            variant="outline"
                            onClick={syncOffline}
                            disabled={processing}
                        >
                            <RefreshCw />
                            Sync {offlineItems.length} offline
                        </Button>
                    )}
                </div>

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ScanLine className="size-5" />
                                Pemindaian
                            </CardTitle>
                            <CardDescription>
                                Gunakan scanner QR USB atau tempel payload QR
                                manual.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid gap-2">
                                <Label>Event</Label>
                                <select
                                    value={eventId}
                                    onChange={(event) =>
                                        setEventId(event.target.value)
                                    }
                                    className="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                >
                                    {events.map((event) => (
                                        <option key={event.id} value={event.id}>
                                            {event.name} ·{' '}
                                            {formatEventDateTime(event.startAt)}
                                        </option>
                                    ))}
                                </select>
                                {selectedEvent && (
                                    <p className="text-xs text-muted-foreground">
                                        {selectedEvent.venue}
                                    </p>
                                )}
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="qr_payload">
                                    Payload QR
                                </Label>
                                <textarea
                                    id="qr_payload"
                                    value={qrPayload}
                                    onChange={(event) =>
                                        setQrPayload(event.target.value.trim())
                                    }
                                    rows={3}
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 font-mono text-sm"
                                    placeholder="PLR1:..."
                                />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="desk">Meja</Label>
                                    <Input
                                        id="desk"
                                        value={desk}
                                        onChange={(event) =>
                                            setDesk(event.target.value)
                                        }
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="receiver_type">
                                        Penerima
                                    </Label>
                                    <select
                                        id="receiver_type"
                                        value={receiverType}
                                        onChange={(event) =>
                                            setReceiverType(
                                                event.target.value as
                                                    | 'self'
                                                    | 'proxy',
                                            )
                                        }
                                        className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm"
                                    >
                                        <option value="self">
                                            Peserta sendiri
                                        </option>
                                        <option value="proxy">
                                            Perwakilan
                                        </option>
                                    </select>
                                </div>
                            </div>

                            {receiverType === 'proxy' && (
                                <div className="grid gap-2">
                                    <Label htmlFor="receiver_name">
                                        Nama perwakilan
                                    </Label>
                                    <Input
                                        id="receiver_name"
                                        value={receiverName}
                                        onChange={(event) =>
                                            setReceiverName(
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Sesuai identitas"
                                    />
                                </div>
                            )}

                            <Button
                                onClick={scan}
                                disabled={processing || qrPayload === ''}
                                className="w-full"
                            >
                                <ScanLine />
                                {processing ? 'Memeriksa...' : 'Scan QR'}
                            </Button>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Hasil</CardTitle>
                            <CardDescription>
                                Status validasi dan serah terima.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {message && (
                                <p className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                    {message}
                                </p>
                            )}

                            {!result ? (
                                <p className="text-sm text-muted-foreground">
                                    Belum ada QR yang dipindai.
                                </p>
                            ) : result.status === 'invalid' ? (
                                <div className="rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm">
                                    <p className="flex items-center gap-2 font-medium text-destructive">
                                        <ShieldAlert className="size-4" />
                                        QR tidak valid
                                    </p>
                                    <p className="mt-1 text-muted-foreground">
                                        {result.message}
                                    </p>
                                </div>
                            ) : (
                                <div className="space-y-4">
                                    <div className="rounded-lg border p-4">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <p className="font-medium">
                                                    {
                                                        result.registration
                                                            ?.name
                                                    }
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {
                                                        result.registration
                                                            ?.category
                                                    }{' '}
                                                    ·{' '}
                                                    {
                                                        result.registration
                                                            ?.event
                                                    }
                                                </p>
                                            </div>
                                            <Badge variant="outline">
                                                {
                                                    result.registration
                                                        ?.status
                                                }
                                            </Badge>
                                        </div>
                                        <p className="mt-3 font-mono text-2xl font-bold">
                                            {result.registration?.bib}
                                        </p>
                                    </div>

                                    {result.status === 'already_handed_over' ? (
                                        <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                            <p className="flex items-center gap-2 font-medium">
                                                <WifiOff className="size-4" />
                                                Sudah pernah diambil
                                            </p>
                                            {result.handover && (
                                                <p className="mt-1">
                                                    {result.handover.receiverName}{' '}
                                                    · {result.handover.desk} ·{' '}
                                                    {formatEventDateTime(
                                                        result.handover
                                                            .handedAt,
                                                    )}
                                                </p>
                                            )}
                                        </div>
                                    ) : (
                                        <Button
                                            onClick={submitHandover}
                                            disabled={processing}
                                            className="w-full"
                                        >
                                            <CheckCircle2 />
                                            Catat serah terima
                                        </Button>
                                    )}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

async function fetchJson(
    url: string,
    payload: Record<string, unknown>,
): Promise<unknown> {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(payload),
    });

    const data = (await response.json()) as {
        message?: string;
        errors?: Record<string, string[]>;
    };

    if (!response.ok) {
        const validationMessage = data.errors
            ? Object.values(data.errors).flat()[0]
            : undefined;

        throw new Error(
            validationMessage ?? data.message ?? 'Permintaan gagal.',
        );
    }

    return data;
}

function csrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}
