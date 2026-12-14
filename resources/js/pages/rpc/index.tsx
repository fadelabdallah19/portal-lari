import { Head } from '@inertiajs/react';
import jsQR from 'jsqr';
import {
    Camera,
    CheckCircle2,
    ImagePlus,
    RefreshCw,
    ScanLine,
    ShieldAlert,
    WifiOff,
    X,
} from 'lucide-react';
import {
    useCallback,
    useEffect,
    useMemo,
    useRef,
    useState,
    type ChangeEvent,
} from 'react';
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
    items_checked: string[];
};

type DetectedBarcode = { rawValue: string };
type BarcodeDetectorInstance = {
    detect(video: HTMLVideoElement): Promise<DetectedBarcode[]>;
};
type BarcodeDetectorConstructor = new (options: {
    formats: string[];
}) => BarcodeDetectorInstance;

const offlineKey = 'portal-lari-rpc-offline';

async function requestCameraStream(): Promise<MediaStream> {
    try {
        return await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: 'environment' } },
        });
    } catch (error) {
        if (
            error instanceof DOMException &&
            ['NotFoundError', 'OverconstrainedError'].includes(error.name)
        ) {
            return navigator.mediaDevices.getUserMedia({ video: true });
        }

        throw error;
    }
}

function cameraErrorMessage(error: unknown): string {
    const name = error instanceof DOMException ? error.name : '';

    switch (name) {
        case 'NotAllowedError':
        case 'SecurityError':
            return 'Akses kamera ditolak. Izinkan kamera di browser dan macOS (System Settings > Privacy & Security > Camera), lalu coba lagi.';
        case 'NotFoundError':
        case 'OverconstrainedError':
            return 'Kamera tidak ditemukan. Pastikan kamera MacBook tersedia dan tidak sedang dipakai aplikasi lain.';
        case 'NotReadableError':
        case 'AbortError':
            return 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.';
        default:
            return 'Kamera tidak dapat dibuka. Periksa izin kamera pada browser.';
    }
}

function parseTicketEventId(payload: string): number | null {
    const parts = payload.trim().split(':');

    if (parts.length !== 4 || parts[0] !== 'PLR1') {
        return null;
    }

    const eventId = Number(parts[2]);

    return Number.isInteger(eventId) && eventId > 0 ? eventId : null;
}

function detectQrWithJsQr(video: HTMLVideoElement): string | null {
    if (video.videoWidth === 0 || video.videoHeight === 0) {
        return null;
    }

    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;

    const context = canvas.getContext('2d', { willReadFrequently: true });

    if (context === null) {
        return null;
    }

    context.drawImage(video, 0, 0, canvas.width, canvas.height);

    const imageData = context.getImageData(0, 0, canvas.width, canvas.height);

    return (
        jsQR(imageData.data, imageData.width, imageData.height, {
            inversionAttempts: 'dontInvert',
        })?.data ?? null
    );
}

export default function RpcIndex({ events }: Props) {
    const [eventId, setEventId] = useState(String(events[0]?.id ?? ''));
    const [desk, setDesk] = useState('Meja 1');
    const [receiverType, setReceiverType] = useState<'self' | 'proxy'>('self');
    const [receiverName, setReceiverName] = useState('');
    const [qrPayload, setQrPayload] = useState('');
    const [lookup, setLookup] = useState('');
    const [proofFile, setProofFile] = useState<File | null>(null);
    const [proofPreviewUrl, setProofPreviewUrl] = useState<string | null>(null);
    const [proofInputKey, setProofInputKey] = useState(0);
    const [checkedItems, setCheckedItems] = useState<string[]>([]);
    const [cameraActive, setCameraActive] = useState(false);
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
    const videoRef = useRef<HTMLVideoElement>(null);
    const scanWithPayloadRef = useRef<(payload: string) => Promise<void>>(
        async () => {},
    );

    useEffect(() => {
        if (!proofFile) {
            setProofPreviewUrl(null);

            return;
        }

        const previewUrl = URL.createObjectURL(proofFile);
        setProofPreviewUrl(previewUrl);

        return () => URL.revokeObjectURL(previewUrl);
    }, [proofFile]);

    const resetProof = useCallback(() => {
        setProofFile(null);
        setProofPreviewUrl(null);
        setProofInputKey((key) => key + 1);
    }, []);

    useEffect(() => {
        if (!cameraActive) {
            return;
        }

        let cancelled = false;
        let animationFrame = 0;
        let stream: MediaStream | null = null;

        async function startScanner(): Promise<void> {
            const BarcodeDetector = (
                window as Window & {
                    BarcodeDetector?: BarcodeDetectorConstructor;
                }
            ).BarcodeDetector;

            if (!navigator.mediaDevices?.getUserMedia) {
                setMessage(
                    'Kamera tidak tersedia. Buka halaman lewat localhost/HTTPS dan gunakan browser yang mendukung kamera.',
                );
                setCameraActive(false);

                return;
            }

            try {
                stream = await requestCameraStream();

                if (cancelled || videoRef.current === null) {
                    stream.getTracks().forEach((track) => track.stop());

                    return;
                }

                videoRef.current.srcObject = stream;
                await videoRef.current.play();
                const detector = BarcodeDetector
                    ? new BarcodeDetector({ formats: ['qr_code'] })
                    : null;
                let lastJsQrScan = 0;

                const detectFrame = async (): Promise<void> => {
                    if (cancelled || videoRef.current === null) {
                        return;
                    }

                    try {
                        let payload: string | undefined;

                        if (detector) {
                            const detections = await detector.detect(
                                videoRef.current,
                            );
                            payload = detections[0]?.rawValue;
                        } else if (performance.now() - lastJsQrScan >= 200) {
                            lastJsQrScan = performance.now();
                            payload =
                                detectQrWithJsQr(videoRef.current) ?? undefined;
                        }

                        if (payload) {
                            setCameraActive(false);
                            setQrPayload(payload);
                            setLookup('');
                            await scanWithPayloadRef.current(payload);

                            return;
                        }
                    } catch {
                        if (detector) {
                            setMessage(
                                'QR belum terbaca. Arahkan kamera ke kode dengan pencahayaan cukup.',
                            );
                        }
                    }

                    animationFrame = window.requestAnimationFrame(() => {
                        void detectFrame();
                    });
                };

                void detectFrame();
            } catch (error) {
                console.error('RPC camera error', error);
                setMessage(cameraErrorMessage(error));
                setCameraActive(false);
            }
        }

        void startScanner();

        return () => {
            cancelled = true;
            window.cancelAnimationFrame(animationFrame);
            stream?.getTracks().forEach((track) => track.stop());

            if (videoRef.current) {
                videoRef.current.srcObject = null;
            }
        };
    }, [cameraActive]);

    const selectedEvent = useMemo(
        () => events.find((event) => event.id === Number(eventId)),
        [eventId, events],
    );

    const resolveEventId = useCallback(
        (payload: string): number | null => {
            const payloadEventId = parseTicketEventId(payload);
            const currentEventId = Number(eventId);

            if (payloadEventId === null || payloadEventId === currentEventId) {
                return currentEventId;
            }

            const payloadEvent = events.find(
                (event) => event.id === payloadEventId,
            );

            if (!payloadEvent) {
                setResult(null);
                setMessage(
                    'QR ini milik event yang tidak Anda tangani. Pilih event yang sesuai atau minta admin menugaskan Anda.',
                );

                return null;
            }

            setEventId(String(payloadEvent.id));

            return payloadEvent.id;
        },
        [eventId, events],
    );

    const scanWithPayload = useCallback(
        async (payload: string) => {
            setProcessing(true);
            setMessage(null);

            const normalizedPayload = payload.trim();
            const targetEventId = resolveEventId(normalizedPayload);

            if (targetEventId === null) {
                setProcessing(false);

                return;
            }

            try {
                const response = await fetchJson(scanRoute.url(), {
                    event_id: targetEventId,
                    qr_payload: normalizedPayload,
                    desk,
                });
                const scanResult = response as RpcScanResult;
                setResult(scanResult);
                setQrPayload(scanResult.qrPayload ?? normalizedPayload);
                setCheckedItems([]);
                setReceiverName('');
                resetProof();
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
        },
        [desk, resetProof, resolveEventId],
    );
    scanWithPayloadRef.current = scanWithPayload;

    async function scan() {
        setProcessing(true);
        setMessage(null);

        const normalizedPayload = qrPayload.trim();
        const targetEventId = normalizedPayload
            ? resolveEventId(normalizedPayload)
            : Number(eventId);

        if (targetEventId === null) {
            setProcessing(false);

            return;
        }

        try {
            const response = await fetchJson(scanRoute.url(), {
                event_id: targetEventId,
                qr_payload: normalizedPayload || undefined,
                lookup: normalizedPayload ? undefined : lookup,
                desk,
            });
            const scanResult = response as RpcScanResult;
            setResult(scanResult);
            setQrPayload(scanResult.qrPayload ?? normalizedPayload);
            setLookup('');
            setCheckedItems([]);
            setReceiverName('');
            resetProof();
        } catch (error) {
            setResult(null);
            setMessage(
                error instanceof Error
                    ? error.message
                    : 'Gagal memeriksa peserta.',
            );
        } finally {
            setProcessing(false);
        }
    }

    function handleProofChange(event: ChangeEvent<HTMLInputElement>): void {
        const file = event.target.files?.[0] ?? null;

        if (file !== null && file.size > 2 * 1024 * 1024) {
            setMessage('Ukuran foto bukti maksimal 2 MB.');
            event.target.value = '';
            setProofFile(null);

            return;
        }

        setMessage(null);
        setProofFile(file);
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
            items_checked: checkedItems,
        };

        try {
            const formData = new FormData();
            Object.entries(payload).forEach(([key, value]) => {
                if (Array.isArray(value)) {
                    value.forEach((item) => formData.append(`${key}[]`, item));
                } else {
                    formData.append(key, String(value));
                }
            });
            if (proofFile) {
                formData.append('proof', proofFile);
            }
            const response = await fetchForm(handoverRoute.url(), formData);
            setResult(response as RpcScanResult);
            setQrPayload('');
            setCheckedItems([]);
            resetProof();
        } catch (error) {
            if (error instanceof TypeError) {
                if (receiverType === 'proxy' || proofFile !== null) {
                    setMessage(
                        'Bukti foto memerlukan koneksi internet. Sambungkan perangkat lalu coba lagi.',
                    );

                    return;
                }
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
            const results = (
                response as {
                    results: Array<{
                        index: number;
                        status: string;
                        message?: string;
                    }>;
                }
            ).results;
            const resolvedIndexes = new Set(
                results
                    .filter((item) =>
                        ['handed_over', 'already_synced'].includes(item.status),
                    )
                    .map((item) => item.index),
            );
            const remainingItems = offlineItems.filter(
                (_, index) => !resolvedIndexes.has(index),
            );
            setOfflineItems(remainingItems);
            if (remainingItems.length === 0) {
                window.localStorage.removeItem(offlineKey);
            } else {
                window.localStorage.setItem(
                    offlineKey,
                    JSON.stringify(remainingItems),
                );
            }
            setMessage(
                remainingItems.length === 0
                    ? `Sinkronisasi selesai: ${resolvedIndexes.size} item tersimpan.`
                    : `${resolvedIndexes.size} item tersimpan. ${remainingItems.length} konflik/gagal tetap di antrean untuk ditinjau.`,
            );
        } catch (error) {
            setMessage(
                error instanceof Error ? error.message : 'Gagal sinkronisasi.',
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
                                Gunakan kamera, scanner QR USB, atau cari
                                peserta dengan BIB/nama.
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
                                <Label htmlFor="qr_payload">Payload QR</Label>
                                <textarea
                                    id="qr_payload"
                                    value={qrPayload}
                                    onChange={(event) => {
                                        const value = event.target.value.trim();
                                        setQrPayload(value);

                                        if (value !== '') {
                                            setLookup('');
                                        }
                                    }}
                                    rows={3}
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 font-mono text-sm"
                                    placeholder="PLR1:..."
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="participant_lookup">
                                    Cari BIB atau nama
                                </Label>
                                <Input
                                    id="participant_lookup"
                                    value={lookup}
                                    onChange={(event) => {
                                        setLookup(event.target.value);

                                        if (event.target.value.trim() !== '') {
                                            setQrPayload('');
                                        }
                                    }}
                                    placeholder="Contoh: 5-001 atau nama peserta"
                                />
                            </div>

                            <div className="space-y-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() =>
                                        setCameraActive((active) => !active)
                                    }
                                    disabled={processing}
                                >
                                    <Camera />
                                    {cameraActive
                                        ? 'Tutup kamera'
                                        : 'Scan dengan kamera'}
                                </Button>
                                {cameraActive && (
                                    <video
                                        ref={videoRef}
                                        autoPlay
                                        muted
                                        playsInline
                                        className="w-full rounded-lg border"
                                    />
                                )}
                            </div>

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

                            <Button
                                onClick={scan}
                                disabled={
                                    processing ||
                                    (qrPayload === '' && lookup.trim() === '')
                                }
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
                                                    {result.registration?.name}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {
                                                        result.registration
                                                            ?.category
                                                    }{' '}
                                                    ·{' '}
                                                    {result.registration?.event}
                                                </p>
                                            </div>
                                            <Badge variant="outline">
                                                {result.registration?.status}
                                            </Badge>
                                        </div>
                                        <p className="mt-3 font-mono text-2xl font-bold">
                                            {result.registration?.bib}
                                        </p>
                                    </div>

                                    {[
                                        'already_handed_over',
                                        'handed_over',
                                        'already_synced',
                                    ].includes(result.status) ? (
                                        <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                            <p className="flex items-center gap-2 font-medium">
                                                <WifiOff className="size-4" />
                                                {result.status ===
                                                'already_handed_over'
                                                    ? 'Sudah pernah diambil'
                                                    : 'Serah terima tercatat'}
                                            </p>
                                            {result.handover && (
                                                <p className="mt-1">
                                                    {
                                                        result.handover
                                                            .receiverName
                                                    }{' '}
                                                    · {result.handover.desk} ·{' '}
                                                    {formatEventDateTime(
                                                        result.handover
                                                            .handedAt,
                                                    )}
                                                </p>
                                            )}
                                        </div>
                                    ) : (
                                        <div className="space-y-3">
                                            <div className="space-y-3 rounded-lg border p-3">
                                                <p className="flex items-center gap-2 text-sm font-medium">
                                                    <ImagePlus className="size-4" />
                                                    Data serah terima
                                                </p>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="receiver_type">
                                                        Penerima
                                                    </Label>
                                                    <select
                                                        id="receiver_type"
                                                        value={receiverType}
                                                        onChange={(event) =>
                                                            setReceiverType(
                                                                event.target
                                                                    .value as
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
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            placeholder="Sesuai identitas"
                                                        />
                                                    </div>
                                                )}
                                                <div className="grid gap-2">
                                                    <Label htmlFor="proof">
                                                        Foto bukti pengambilan
                                                    </Label>
                                                    <Input
                                                        key={proofInputKey}
                                                        id="proof"
                                                        type="file"
                                                        accept="image/jpeg,image/png,image/webp"
                                                        onChange={
                                                            handleProofChange
                                                        }
                                                    />
                                                    <p className="text-xs text-muted-foreground">
                                                        {receiverType ===
                                                        'proxy'
                                                            ? 'Wajib untuk pengambilan oleh perwakilan.'
                                                            : 'Opsional, tetapi disarankan sebagai bukti serah terima.'}{' '}
                                                        JPG, PNG, atau WebP.
                                                        Maksimal 2 MB.
                                                    </p>
                                                    {proofPreviewUrl !==
                                                        null && (
                                                        <div className="relative overflow-hidden rounded-lg border">
                                                            <img
                                                                src={
                                                                    proofPreviewUrl
                                                                }
                                                                alt="Pratinjau bukti pengambilan"
                                                                className="max-h-52 w-full object-cover"
                                                            />
                                                            <Button
                                                                type="button"
                                                                variant="secondary"
                                                                size="sm"
                                                                className="absolute top-2 right-2"
                                                                onClick={
                                                                    resetProof
                                                                }
                                                            >
                                                                <X />
                                                                Hapus
                                                            </Button>
                                                        </div>
                                                    )}
                                                </div>
                                            </div>
                                            {(result.registration?.racepackItems
                                                ?.length ?? 0) > 0 && (
                                                <div className="space-y-2 rounded-lg border p-3">
                                                    <p className="text-sm font-medium">
                                                        Checklist item
                                                    </p>
                                                    {result.registration?.racepackItems?.map(
                                                        (item) => (
                                                            <label
                                                                key={item}
                                                                className="flex min-h-11 items-center gap-3 text-sm"
                                                            >
                                                                <input
                                                                    type="checkbox"
                                                                    checked={checkedItems.includes(
                                                                        item,
                                                                    )}
                                                                    onChange={(
                                                                        event,
                                                                    ) =>
                                                                        setCheckedItems(
                                                                            (
                                                                                current,
                                                                            ) =>
                                                                                event
                                                                                    .target
                                                                                    .checked
                                                                                    ? [
                                                                                          ...current,
                                                                                          item,
                                                                                      ]
                                                                                    : current.filter(
                                                                                          (
                                                                                              value,
                                                                                          ) =>
                                                                                              value !==
                                                                                              item,
                                                                                      ),
                                                                        )
                                                                    }
                                                                    className="size-4 accent-primary"
                                                                />
                                                                {item}
                                                            </label>
                                                        ),
                                                    )}
                                                </div>
                                            )}
                                            <Button
                                                onClick={submitHandover}
                                                disabled={
                                                    processing ||
                                                    checkedItems.length !==
                                                        (result.registration
                                                            ?.racepackItems
                                                            .length ?? 0) ||
                                                    (receiverType === 'proxy' &&
                                                        (receiverName.trim() ===
                                                            '' ||
                                                            proofFile === null))
                                                }
                                                className="w-full"
                                            >
                                                <CheckCircle2 />
                                                Catat serah terima
                                            </Button>
                                        </div>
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

async function fetchForm(url: string, payload: FormData): Promise<unknown> {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-XSRF-TOKEN': csrfToken(),
        },
        body: payload,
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
