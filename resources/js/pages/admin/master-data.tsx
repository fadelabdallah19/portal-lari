import { Form, Head, router, usePage } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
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
    destroy as destroyCity,
    store as storeCity,
    update as updateCity,
} from '@/routes/admin/master-data/cities';
import {
    destroy as destroyDistance,
    store as storeDistance,
    update as updateDistance,
} from '@/routes/admin/master-data/distances';
import {
    destroy as destroyJerseySize,
    store as storeJerseySize,
    update as updateJerseySize,
} from '@/routes/admin/master-data/jersey-sizes';

type City = { id: number; name: string };
type Distance = { id: number; code: string; km: string };
type JerseySize = { id: number; size: string; sort_order: number };

type Props = {
    cities: City[];
    distances: Distance[];
    jerseySizes: JerseySize[];
};

export default function AdminMasterData({
    cities,
    distances,
    jerseySizes,
}: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    return (
        <>
            <Head title="Master data" />
            <main className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <header>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Master data
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Kelola kota event, kategori jarak, dan ukuran jersey.
                    </p>
                </header>

                {errors.master_data && (
                    <p
                        role="alert"
                        className="rounded-md border border-destructive/40 p-3 text-sm text-destructive"
                    >
                        {errors.master_data}
                    </p>
                )}

                <div className="grid gap-6 xl:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Kota</CardTitle>
                            <CardDescription>
                                Kota yang tersedia untuk lokasi event.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <Form
                                {...storeCity.form()}
                                options={{ preserveScroll: true }}
                                className="flex flex-col gap-2 sm:flex-row sm:items-end"
                            >
                                {({ errors: formErrors, processing }) => (
                                    <>
                                        <div className="grid flex-1 gap-2">
                                            <Label htmlFor="new-city">
                                                Tambah kota
                                            </Label>
                                            <Input
                                                id="new-city"
                                                name="name"
                                                required
                                                maxLength={255}
                                            />
                                            <FieldError
                                                message={formErrors.name}
                                            />
                                        </div>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Tambah
                                        </Button>
                                    </>
                                )}
                            </Form>
                            <div className="divide-y rounded-md border">
                                {cities.length === 0 ? (
                                    <p className="p-4 text-sm text-muted-foreground">
                                        Belum ada kota.
                                    </p>
                                ) : (
                                    cities.map((city) => (
                                        <div
                                            key={city.id}
                                            className="flex flex-col gap-2 p-3 sm:flex-row sm:items-start"
                                        >
                                            <Form
                                                {...updateCity.form(city.id)}
                                                options={{
                                                    preserveScroll: true,
                                                }}
                                                className="flex min-w-0 flex-1 gap-2"
                                            >
                                                {({
                                                    errors: formErrors,
                                                    processing,
                                                }) => (
                                                    <>
                                                        <div className="grid min-w-0 flex-1 gap-1">
                                                            <Label
                                                                className="sr-only"
                                                                htmlFor={`city-${city.id}`}
                                                            >
                                                                Nama kota
                                                            </Label>
                                                            <Input
                                                                id={`city-${city.id}`}
                                                                name="name"
                                                                defaultValue={
                                                                    city.name
                                                                }
                                                                required
                                                                maxLength={255}
                                                            />
                                                            <FieldError
                                                                message={
                                                                    formErrors.name
                                                                }
                                                            />
                                                        </div>
                                                        <Button
                                                            type="submit"
                                                            variant="outline"
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            Simpan
                                                        </Button>
                                                    </>
                                                )}
                                            </Form>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Hapus kota ${city.name}`}
                                                onClick={() =>
                                                    router.delete(
                                                        destroyCity.url(
                                                            city.id,
                                                        ),
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <Trash2 />
                                            </Button>
                                        </div>
                                    ))
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Kategori jarak</CardTitle>
                            <CardDescription>
                                Kode jarak yang dapat dipilih EO saat membuat
                                kategori.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <Form
                                {...storeDistance.form()}
                                options={{ preserveScroll: true }}
                                className="grid gap-2 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                            >
                                {({ errors: formErrors, processing }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="new-distance-code">
                                                Kode
                                            </Label>
                                            <Input
                                                id="new-distance-code"
                                                name="code"
                                                placeholder="10K"
                                                required
                                                maxLength={10}
                                            />
                                            <FieldError
                                                message={formErrors.code}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="new-distance-km">
                                                Jarak (km)
                                            </Label>
                                            <Input
                                                id="new-distance-km"
                                                name="km"
                                                type="number"
                                                min="0.01"
                                                step="0.01"
                                                required
                                            />
                                            <FieldError
                                                message={formErrors.km}
                                            />
                                        </div>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Tambah
                                        </Button>
                                    </>
                                )}
                            </Form>
                            <div className="divide-y rounded-md border">
                                {distances.length === 0 ? (
                                    <p className="p-4 text-sm text-muted-foreground">
                                        Belum ada kategori jarak.
                                    </p>
                                ) : (
                                    distances.map((distance) => (
                                        <div
                                            key={distance.id}
                                            className="flex flex-col gap-2 p-3 sm:flex-row sm:items-start"
                                        >
                                            <Form
                                                {...updateDistance.form(
                                                    distance.id,
                                                )}
                                                options={{
                                                    preserveScroll: true,
                                                }}
                                                className="grid min-w-0 flex-1 gap-2 sm:grid-cols-[1fr_1fr_auto]"
                                            >
                                                {({
                                                    errors: formErrors,
                                                    processing,
                                                }) => (
                                                    <>
                                                        <div className="grid gap-1">
                                                            <Label
                                                                className="sr-only"
                                                                htmlFor={`distance-code-${distance.id}`}
                                                            >
                                                                Kode jarak
                                                            </Label>
                                                            <Input
                                                                id={`distance-code-${distance.id}`}
                                                                name="code"
                                                                defaultValue={
                                                                    distance.code
                                                                }
                                                                required
                                                                maxLength={10}
                                                            />
                                                            <FieldError
                                                                message={
                                                                    formErrors.code
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-1">
                                                            <Label
                                                                className="sr-only"
                                                                htmlFor={`distance-km-${distance.id}`}
                                                            >
                                                                Jarak dalam
                                                                kilometer
                                                            </Label>
                                                            <Input
                                                                id={`distance-km-${distance.id}`}
                                                                name="km"
                                                                type="number"
                                                                min="0.01"
                                                                step="0.01"
                                                                defaultValue={
                                                                    distance.km
                                                                }
                                                                required
                                                            />
                                                            <FieldError
                                                                message={
                                                                    formErrors.km
                                                                }
                                                            />
                                                        </div>
                                                        <Button
                                                            type="submit"
                                                            variant="outline"
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            Simpan
                                                        </Button>
                                                    </>
                                                )}
                                            </Form>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Hapus jarak ${distance.code}`}
                                                onClick={() =>
                                                    router.delete(
                                                        destroyDistance.url(
                                                            distance.id,
                                                        ),
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <Trash2 />
                                            </Button>
                                        </div>
                                    ))
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="xl:col-span-2">
                        <CardHeader>
                            <CardTitle>Ukuran jersey</CardTitle>
                            <CardDescription>
                                Ukuran di sini dipakai pada profil pelari,
                                pendaftaran, dan rekap stok EO. Ukuran yang
                                sudah dipakai tidak dapat dihapus atau diganti
                                namanya.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <Form
                                {...storeJerseySize.form()}
                                options={{ preserveScroll: true }}
                                className="grid gap-2 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                            >
                                {({ errors: formErrors, processing }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="new-jersey-size">
                                                Ukuran
                                            </Label>
                                            <Input
                                                id="new-jersey-size"
                                                name="size"
                                                placeholder="XXL"
                                                required
                                                maxLength={10}
                                            />
                                            <FieldError
                                                message={formErrors.size}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="new-jersey-sort-order">
                                                Urutan
                                            </Label>
                                            <Input
                                                id="new-jersey-sort-order"
                                                name="sort_order"
                                                type="number"
                                                min="0"
                                                max="65535"
                                                defaultValue="1"
                                                required
                                            />
                                            <FieldError
                                                message={formErrors.sort_order}
                                            />
                                        </div>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Tambah
                                        </Button>
                                    </>
                                )}
                            </Form>
                            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                {jerseySizes.map((jerseySize) => (
                                    <Card key={jerseySize.id}>
                                        <CardContent className="flex items-start gap-2 p-3">
                                            <Form
                                                {...updateJerseySize.form(
                                                    jerseySize.id,
                                                )}
                                                options={{
                                                    preserveScroll: true,
                                                }}
                                                className="grid min-w-0 flex-1 grid-cols-[1fr_1fr_auto] gap-2"
                                            >
                                                {({
                                                    errors: formErrors,
                                                    processing,
                                                }) => (
                                                    <>
                                                        <div className="grid gap-1">
                                                            <Label
                                                                className="sr-only"
                                                                htmlFor={`jersey-size-${jerseySize.id}`}
                                                            >
                                                                Ukuran jersey
                                                            </Label>
                                                            <Input
                                                                id={`jersey-size-${jerseySize.id}`}
                                                                name="size"
                                                                defaultValue={
                                                                    jerseySize.size
                                                                }
                                                                required
                                                                maxLength={10}
                                                            />
                                                            <FieldError
                                                                message={
                                                                    formErrors.size
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-1">
                                                            <Label
                                                                className="sr-only"
                                                                htmlFor={`jersey-order-${jerseySize.id}`}
                                                            >
                                                                Urutan ukuran
                                                            </Label>
                                                            <Input
                                                                id={`jersey-order-${jerseySize.id}`}
                                                                name="sort_order"
                                                                type="number"
                                                                min="0"
                                                                max="65535"
                                                                defaultValue={
                                                                    jerseySize.sort_order
                                                                }
                                                                required
                                                            />
                                                            <FieldError
                                                                message={
                                                                    formErrors.sort_order
                                                                }
                                                            />
                                                        </div>
                                                        <Button
                                                            type="submit"
                                                            variant="outline"
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            Simpan
                                                        </Button>
                                                    </>
                                                )}
                                            </Form>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Hapus ukuran ${jerseySize.size}`}
                                                onClick={() =>
                                                    router.delete(
                                                        destroyJerseySize.url(
                                                            jerseySize.id,
                                                        ),
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <Trash2 />
                                            </Button>
                                        </CardContent>
                                    </Card>
                                ))}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </main>
        </>
    );
}

function FieldError({ message }: { message?: string }) {
    return message ? (
        <p className="text-sm text-destructive">{message}</p>
    ) : null;
}
