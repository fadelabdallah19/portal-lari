import { Form, Head, usePage } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';

type PageProps = {
    auth: Auth;
    jerseySizes: string[];
};

export default function Profile({
    mustVerifyEmail,
    status,
}: {
    mustVerifyEmail: boolean;
    status?: string;
}) {
    const { auth, jerseySizes } = usePage<PageProps>().props;
    const profileValue = (key: string): string =>
        (auth.user[key] as string | null | undefined) ?? '';

    return (
        <>
            <Head title="Profile settings" />

            <h1 className="sr-only">Profile settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profile"
                    description="Update your name and email address"
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder="Full name"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder="Email address"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="phone">Nomor telepon</Label>
                                    <Input
                                        id="phone"
                                        name="phone"
                                        defaultValue={profileValue('phone')}
                                        placeholder="08xxxxxxxxxx"
                                        autoComplete="tel"
                                    />
                                    <InputError message={errors.phone} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="birth_date">
                                        Tanggal lahir
                                    </Label>
                                    <Input
                                        id="birth_date"
                                        name="birth_date"
                                        type="date"
                                        defaultValue={profileValue(
                                            'birth_date',
                                        ).slice(0, 10)}
                                    />
                                    <InputError message={errors.birth_date} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="gender">Gender</Label>
                                    <select
                                        id="gender"
                                        name="gender"
                                        defaultValue={profileValue('gender')}
                                        className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    >
                                        <option value="">Belum diisi</option>
                                        <option value="male">Laki-laki</option>
                                        <option value="female">
                                            Perempuan
                                        </option>
                                        <option value="other">Lainnya</option>
                                    </select>
                                    <InputError message={errors.gender} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="blood_type">
                                        Golongan darah
                                    </Label>
                                    <select
                                        id="blood_type"
                                        name="blood_type"
                                        defaultValue={profileValue(
                                            'blood_type',
                                        )}
                                        className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    >
                                        <option value="">
                                            Tidak diketahui
                                        </option>
                                        {[
                                            'A',
                                            'B',
                                            'AB',
                                            'O',
                                            'A+',
                                            'A-',
                                            'B+',
                                            'B-',
                                            'AB+',
                                            'AB-',
                                            'O+',
                                            'O-',
                                        ].map((bloodType) => (
                                            <option
                                                key={bloodType}
                                                value={bloodType}
                                            >
                                                {bloodType}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.blood_type} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="emergency_name">
                                        Kontak darurat
                                    </Label>
                                    <Input
                                        id="emergency_name"
                                        name="emergency_name"
                                        defaultValue={profileValue(
                                            'emergency_name',
                                        )}
                                        placeholder="Nama kontak darurat"
                                    />
                                    <InputError
                                        message={errors.emergency_name}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="emergency_phone">
                                        Telepon darurat
                                    </Label>
                                    <Input
                                        id="emergency_phone"
                                        name="emergency_phone"
                                        defaultValue={profileValue(
                                            'emergency_phone',
                                        )}
                                        placeholder="08xxxxxxxxxx"
                                    />
                                    <InputError
                                        message={errors.emergency_phone}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="jersey_size">
                                        Ukuran jersey
                                    </Label>
                                    <select
                                        id="jersey_size"
                                        name="jersey_size"
                                        defaultValue={profileValue(
                                            'jersey_size',
                                        )}
                                        className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    >
                                        <option value="">Belum diisi</option>
                                        {jerseySizes.map((size) => (
                                            <option key={size} value={size}>
                                                {size}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.jersey_size} />
                                </div>
                            </div>

                            {mustVerifyEmail &&
                                auth.user.email_verified_at === null && (
                                    <div>
                                        <p className="-mt-4 text-sm text-muted-foreground">
                                            Your email address is unverified.{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                            >
                                                Click here to re-send the
                                                verification email.
                                            </Link>
                                        </p>

                                        {status ===
                                            'verification-link-sent' && (
                                            <div className="mt-2 text-sm font-medium text-green-600">
                                                A new verification link has been
                                                sent to your email address.
                                            </div>
                                        )}
                                    </div>
                                )}

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    Save
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <DeleteUser />
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
