import { Head, Link, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    Building2,
    ShieldCheck,
    Store,
} from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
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
import { index as eventsIndex } from '@/routes/events';
import { store } from '@/routes/organizer/apply';

type Props = {
    organizer?: {
        name: string;
        status: string;
        reviewNote: string | null;
        documentUrl: string | null;
    } | null;
};

export default function OrganizerApply({ organizer = null }: Props) {
    const isRevision = organizer?.status === 'revision';
    const form = useForm({
        name: organizer?.name ?? '',
        document_url: organizer?.documentUrl ?? '',
        community_document: null as File | null,
        tax_document: null as File | null,
        identity_document: null as File | null,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(store.url(), { forceFormData: true });
    }

    return (
        <>
            <Head title="Ajukan sebagai organizer" />

            <div className="mx-auto w-full max-w-3xl space-y-6 p-4 sm:p-6">
                <Link
                    href={eventsIndex()}
                    className="inline-flex items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Kembali ke direktori event
                </Link>

                <div>
                    <p className="flex items-center gap-2 text-sm font-medium text-muted-foreground">
                        <Store className="size-4" />
                        Program organizer
                    </p>
                    <h1 className="mt-2 text-3xl font-bold tracking-tight">
                        {isRevision
                            ? 'Perbarui pengajuan organizer'
                            : 'Ajukan komunitasmu sebagai organizer'}
                    </h1>
                    <p className="mt-2 max-w-2xl text-muted-foreground">
                        {isRevision
                            ? 'Admin meminta perbaikan pada pengajuanmu. Perbarui data atau dokumen yang diperlukan, lalu kirim ulang untuk direview.'
                            : 'Setelah pengajuan dikirim, admin akan memverifikasi profil organizer. Kamu baru bisa membuat event setelah profil disetujui.'}
                    </p>
                </div>

                {isRevision && organizer?.reviewNote && (
                    <div className="flex items-start gap-3 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        <AlertCircle className="mt-0.5 size-4 shrink-0" />
                        <div>
                            <p className="font-medium">Catatan revisi admin</p>
                            <p className="mt-1">{organizer.reviewNote}</p>
                        </div>
                    </div>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Data organizer</CardTitle>
                        <CardDescription>
                            Gunakan nama komunitas atau penyelenggara yang akan
                            tampil di halaman event.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-5">
                            <div className="grid gap-2">
                                <Label htmlFor="name">Nama organizer</Label>
                                <div className="relative">
                                    <Building2 className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
                                    <Input
                                        id="name"
                                        value={form.data.name}
                                        onChange={(event) =>
                                            form.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                        className="pl-9"
                                        placeholder="Contoh: Run ID Community"
                                    />
                                </div>
                                <InputError message={form.errors.name} />
                            </div>

                            {(
                                [
                                    ['community_document', 'SK/akta komunitas'],
                                    ['tax_document', 'NPWP'],
                                    [
                                        'identity_document',
                                        'KTP penanggung jawab',
                                    ],
                                ] as const
                            ).map(([field, label]) => (
                                <div key={field} className="grid gap-2">
                                    <Label htmlFor={field}>{label}</Label>
                                    <Input
                                        id={field}
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        onChange={(event) =>
                                            form.setData(
                                                field,
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                    {isRevision && (
                                        <p className="text-xs text-muted-foreground">
                                            Kosongkan jika dokumen lama masih
                                            digunakan.
                                        </p>
                                    )}
                                    <InputError message={form.errors[field]} />
                                </div>
                            ))}

                            <div className="grid gap-2">
                                <Label htmlFor="document_url">
                                    Tautan dokumen tambahan (opsional)
                                </Label>
                                <Input
                                    id="document_url"
                                    type="url"
                                    value={form.data.document_url}
                                    onChange={(event) =>
                                        form.setData(
                                            'document_url',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="https://drive.google.com/..."
                                />
                                <p className="text-xs text-muted-foreground">
                                    Contoh: proposal event, profil komunitas,
                                    atau dokumen legalitas.
                                </p>
                                <InputError
                                    message={form.errors.document_url}
                                />
                            </div>

                            <div className="flex items-start gap-2 rounded-lg border bg-muted/30 p-3 text-sm text-muted-foreground">
                                <ShieldCheck className="mt-0.5 size-4 shrink-0" />
                                <p>
                                    Pengajuan akan masuk ke antrean review
                                    admin. Kamu tetap bisa melihat panel EO,
                                    tetapi pembuatan event menunggu verifikasi.
                                </p>
                            </div>

                            <Button
                                type="submit"
                                className="w-full"
                                disabled={form.processing}
                            >
                                {form.processing
                                    ? 'Mengirim pengajuan...'
                                    : isRevision
                                      ? 'Kirim ulang pengajuan'
                                      : 'Kirim pengajuan organizer'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
