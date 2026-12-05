import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, ShieldCheck, Trash2, Ticket } from 'lucide-react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    eventStatusClasses,
    formatEventDate,
    formatEventPrice,
} from '@/lib/events';
import { cn } from '@/lib/utils';
import { show as eventShow } from '@/routes/events';
import { store } from '@/routes/events/checkout';
import type { CheckoutEvent, RunnerProfile } from '@/types';

type Participant = {
    name: string;
    email: string;
    birth_date: string;
    jersey_size: string;
    waiver: boolean;
};

type JerseyOption = {
    size: string;
    remaining: number;
};

type Props = {
    event: CheckoutEvent;
    runner: RunnerProfile;
    jerseySizes: JerseyOption[];
    initialCategoryId?: number | null;
};

export default function EventCheckout({
    event,
    runner,
    jerseySizes,
    initialCategoryId,
}: Props) {
    const isCategoryAvailable = (
        category: CheckoutEvent['categories'][number],
    ) => category.remainingQuota > 0 && category.price !== null;
    const requestedCategory = event.categories.find(
        (category) =>
            category.id === initialCategoryId && isCategoryAvailable(category),
    );
    const firstCategory =
        requestedCategory ??
        event.categories.find(isCategoryAvailable) ??
        event.categories[0];
    const canRegister =
        event.status.value === 'open' || event.status.value === 'early_bird';
    const hasAvailableCategory = event.categories.some(isCategoryAvailable);
    const hasAvailableJerseyStock = jerseySizes.some(
        (option) => option.remaining > 0,
    );
    const canSubmit =
        canRegister && hasAvailableCategory && hasAvailableJerseyStock;
    const defaultJerseySize =
        jerseySizes.find(
            (option) =>
                option.size === runner.jerseySize && option.remaining > 0,
        )?.size ??
        jerseySizes.find((option) => option.remaining > 0)?.size ??
        jerseySizes[0]?.size ??
        'M';

    const form = useForm({
        category_id: firstCategory?.id ?? 0,
        rpc_slot_id: '',
        promo_code: '',
        proxy_name: '',
        participants: [
            {
                name: runner.name,
                email: runner.email,
                birth_date: runner.birthDate ?? '',
                jersey_size: defaultJerseySize,
                waiver: false,
            },
        ] satisfies Participant[],
    });

    const selectedCategory = event.categories.find(
        (category) => category.id === form.data.category_id,
    );
    const fieldErrors = form.errors as Record<string, string>;
    const estimatedSubtotal =
        (selectedCategory?.price ?? 0) * form.data.participants.length;

    function updateParticipant(
        index: number,
        key: keyof Participant,
        value: string | boolean,
    ) {
        form.setData(
            'participants',
            form.data.participants.map((participant, participantIndex) =>
                participantIndex === index
                    ? { ...participant, [key]: value }
                    : participant,
            ),
        );
    }

    function addParticipant() {
        form.setData('participants', [
            ...form.data.participants,
            {
                name: '',
                email: '',
                birth_date: '',
                jersey_size: defaultJerseySize,
                waiver: false,
            },
        ]);
    }

    function removeParticipant(index: number) {
        form.setData(
            'participants',
            form.data.participants.filter(
                (_, participantIndex) => participantIndex !== index,
            ),
        );
    }

    function submit(submitEvent: FormEvent<HTMLFormElement>) {
        submitEvent.preventDefault();
        form.post(store.url(event.slug));
    }

    return (
        <>
            <Head title={`Pendaftaran ${event.name}`} />

            <section className="border-b bg-muted/30">
                <div className="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6">
                    <Link
                        href={eventShow(event.slug)}
                        className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Kembali ke detail event
                    </Link>

                    <div className="mt-5 flex flex-wrap items-center gap-3">
                        <Badge
                            variant="outline"
                            className={cn(
                                eventStatusClasses[event.status.value],
                            )}
                        >
                            {event.status.label}
                        </Badge>
                        <span className="text-sm text-muted-foreground">
                            {event.organizer}
                        </span>
                    </div>
                    <h1 className="mt-3 text-3xl font-bold tracking-tight">
                        Pendaftaran {event.name}
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        {formatEventDate(event.startAt)} · {event.venue},{' '}
                        {event.city}
                    </p>
                </div>
            </section>

            <form
                onSubmit={submit}
                className="mx-auto grid w-full max-w-5xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_300px]"
            >
                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle>Pilih kategori</CardTitle>
                            <CardDescription>
                                {initialCategoryId
                                    ? 'Kategori sudah dipilih dari halaman event. Kamu masih bisa menggantinya.'
                                    : 'Kuota dihitung dari pendaftaran aktif.'}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <select
                                value={form.data.category_id}
                                onChange={(event) =>
                                    form.setData(
                                        'category_id',
                                        Number(event.target.value),
                                    )
                                }
                                className="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                {event.categories.map((category) => (
                                    <option
                                        key={category.id}
                                        value={category.id}
                                        disabled={
                                            !isCategoryAvailable(category)
                                        }
                                    >
                                        {category.name} · {category.distance} ·{' '}
                                        {formatEventPrice(category.price)} ·
                                        sisa {category.remainingQuota}
                                        {category.price === null
                                            ? ' · harga belum dibuka'
                                            : ''}
                                    </option>
                                ))}
                            </select>
                            {fieldErrors.category_id && (
                                <p className="text-sm text-destructive">
                                    {fieldErrors.category_id}
                                </p>
                            )}

                            {selectedCategory && (
                                <div className="rounded-lg border bg-muted/30 p-4 text-sm">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="font-medium">
                                            {selectedCategory.name}
                                        </span>
                                        <span className="font-semibold">
                                            {formatEventPrice(
                                                selectedCategory.price,
                                            )}
                                        </span>
                                    </div>
                                    <p className="mt-1 text-muted-foreground">
                                        Usia minimum {selectedCategory.minAge}{' '}
                                        tahun · sisa{' '}
                                        {selectedCategory.remainingQuota} slot
                                        {selectedCategory.priceTierLabel && (
                                            <>
                                                {' '}
                                                · harga{' '}
                                                {selectedCategory.priceTierLabel ===
                                                'early_bird'
                                                    ? 'early bird'
                                                    : 'normal'}
                                            </>
                                        )}
                                    </p>
                                </div>
                            )}

                            <div className="grid gap-2">
                                <Label htmlFor="rpc_slot_id">
                                    Slot pengambilan race pack
                                </Label>
                                <select
                                    id="rpc_slot_id"
                                    value={form.data.rpc_slot_id}
                                    onChange={(event) =>
                                        form.setData(
                                            'rpc_slot_id',
                                            event.target.value,
                                        )
                                    }
                                    className="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                >
                                    <option value="">Belum memilih</option>
                                    {event.rpcSlots.map((slot) => (
                                        <option
                                            key={slot.id}
                                            value={slot.id}
                                            disabled={
                                                slot.remainingCapacity <= 0
                                            }
                                        >
                                            {formatEventDate(slot.startAt)} ·{' '}
                                            {slot.location} · sisa{' '}
                                            {slot.remainingCapacity}
                                        </option>
                                    ))}
                                </select>
                                {fieldErrors.rpc_slot_id && (
                                    <p className="text-sm text-destructive">
                                        {fieldErrors.rpc_slot_id}
                                    </p>
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <div className="space-y-4">
                        <div className="flex items-center justify-between gap-3">
                            <div>
                                <h2 className="text-xl font-semibold">
                                    Data peserta
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    Satu pembayar dapat mendaftarkan beberapa
                                    peserta.
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={addParticipant}
                                disabled={form.data.participants.length >= 20}
                            >
                                <Plus />
                                Tambah peserta
                            </Button>
                        </div>

                        {form.data.participants.map((participant, index) => (
                            <Card key={index}>
                                <CardHeader className="flex-row items-center justify-between gap-3">
                                    <CardTitle className="text-base">
                                        Peserta {index + 1}
                                    </CardTitle>
                                    {form.data.participants.length > 1 && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() =>
                                                removeParticipant(index)
                                            }
                                        >
                                            <Trash2 />
                                            Hapus
                                        </Button>
                                    )}
                                </CardHeader>
                                <CardContent className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label>Nama lengkap</Label>
                                        <Input
                                            value={participant.name}
                                            onChange={(event) =>
                                                updateParticipant(
                                                    index,
                                                    'name',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Sesuai identitas"
                                        />
                                        <FieldError
                                            message={
                                                fieldErrors[
                                                    `participants.${index}.name`
                                                ]
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Email</Label>
                                        <Input
                                            type="email"
                                            value={participant.email}
                                            onChange={(event) =>
                                                updateParticipant(
                                                    index,
                                                    'email',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="email@contoh.com"
                                        />
                                        <FieldError
                                            message={
                                                fieldErrors[
                                                    `participants.${index}.email`
                                                ]
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Tanggal lahir</Label>
                                        <Input
                                            type="date"
                                            value={participant.birth_date}
                                            onChange={(event) =>
                                                updateParticipant(
                                                    index,
                                                    'birth_date',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <FieldError
                                            message={
                                                fieldErrors[
                                                    `participants.${index}.birth_date`
                                                ]
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Ukuran jersey</Label>
                                        <select
                                            value={participant.jersey_size}
                                            onChange={(event) =>
                                                updateParticipant(
                                                    index,
                                                    'jersey_size',
                                                    event.target.value,
                                                )
                                            }
                                            className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                        >
                                            {jerseySizes.map((option) => (
                                                <option
                                                    key={option.size}
                                                    value={option.size}
                                                    disabled={
                                                        option.remaining <= 0
                                                    }
                                                >
                                                    {option.size} · sisa{' '}
                                                    {option.remaining}
                                                </option>
                                            ))}
                                        </select>
                                        <FieldError
                                            message={
                                                fieldErrors[
                                                    `participants.${index}.jersey_size`
                                                ]
                                            }
                                        />
                                    </div>
                                    <label className="flex items-start gap-2 text-sm sm:col-span-2">
                                        <input
                                            type="checkbox"
                                            checked={participant.waiver}
                                            onChange={(event) =>
                                                updateParticipant(
                                                    index,
                                                    'waiver',
                                                    event.target.checked,
                                                )
                                            }
                                            className="mt-0.5 size-4 rounded border-input"
                                        />
                                        <span>
                                            Saya menyetujui waiver dan
                                            menyatakan data peserta benar.
                                        </span>
                                    </label>
                                    <FieldError
                                        message={
                                            fieldErrors[
                                                `participants.${index}.waiver`
                                            ]
                                        }
                                    />
                                </CardContent>
                            </Card>
                        ))}
                    </div>

                    <Card>
                        <CardHeader>
                            <CardTitle>Promo dan perwakilan</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="promo_code">Kode promo</Label>
                                <Input
                                    id="promo_code"
                                    value={form.data.promo_code}
                                    onChange={(event) =>
                                        form.setData(
                                            'promo_code',
                                            event.target.value.toUpperCase(),
                                        )
                                    }
                                    placeholder="OPSIONAL"
                                />
                                <FieldError message={fieldErrors.promo_code} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="proxy_name">
                                    Nama perwakilan (opsional)
                                </Label>
                                <Input
                                    id="proxy_name"
                                    value={form.data.proxy_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'proxy_name',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Jika race pack diambil orang lain"
                                />
                                <FieldError message={fieldErrors.proxy_name} />
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <aside className="space-y-4 lg:sticky lg:top-24 lg:self-start">
                    <Card>
                        <CardHeader>
                            <CardTitle>Ringkasan</CardTitle>
                            <CardDescription>
                                Kuota ditahan 24 jam sampai pembayaran.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            <div className="flex justify-between gap-3">
                                <span className="text-muted-foreground">
                                    Jumlah peserta
                                </span>
                                <span>{form.data.participants.length}</span>
                            </div>
                            <div className="flex justify-between gap-3">
                                <span className="text-muted-foreground">
                                    Subtotal
                                </span>
                                <span className="font-semibold">
                                    {formatEventPrice(estimatedSubtotal)}
                                </span>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Diskon promo dan biaya layanan dihitung saat
                                order dibuat.
                            </p>

                            {!canRegister && (
                                <p className="text-sm text-destructive">
                                    Status event: {event.status.label}.
                                    Pendaftaran tidak tersedia.
                                </p>
                            )}
                            {canRegister && !hasAvailableCategory && (
                                <p className="text-sm text-destructive">
                                    Semua kategori sudah penuh.
                                </p>
                            )}
                            {canRegister && !hasAvailableJerseyStock && (
                                <p className="text-sm text-destructive">
                                    Stok jersey belum tersedia untuk event ini.
                                </p>
                            )}
                            {fieldErrors.event && (
                                <p className="text-sm text-destructive">
                                    {fieldErrors.event}
                                </p>
                            )}
                            {fieldErrors.participants && (
                                <p className="text-sm text-destructive">
                                    {fieldErrors.participants}
                                </p>
                            )}

                            <Button
                                type="submit"
                                className="w-full"
                                size="lg"
                                disabled={form.processing || !canSubmit}
                            >
                                <Ticket />
                                {form.processing
                                    ? 'Membuat order...'
                                    : !canRegister
                                      ? 'Pendaftaran tidak tersedia'
                                      : !hasAvailableCategory
                                        ? 'Kuota penuh'
                                        : !hasAvailableJerseyStock
                                          ? 'Stok jersey habis'
                                          : 'Lanjut ke pembayaran'}
                            </Button>
                            <p className="flex items-start gap-2 text-xs text-muted-foreground">
                                <ShieldCheck className="mt-0.5 size-4 shrink-0" />
                                Kuota dikunci secara transaksional untuk
                                mencegah overbooking.
                            </p>
                        </CardContent>
                    </Card>
                </aside>
            </form>
        </>
    );
}

function FieldError({ message }: { message?: string }) {
    if (!message) {
        return null;
    }

    return <p className="text-sm text-destructive">{message}</p>;
}
