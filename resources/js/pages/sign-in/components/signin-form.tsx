import { router } from '@inertiajs/react';
import { cn } from 'cn';
import { ClipboardCheck, LoaderCircle, Mail, ShieldCheck, Truck, type LucideIcon } from 'lucide-react';
import { useState } from 'react';

import { PasswordInput } from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { useFormErrors } from '@/hooks/use-form-errors';
import { signInSchema, type SignInField, type SignInValues } from '@/pages/sign-in/schema/sign-in';

// Bentuk body request sesuai App\Http\Requests\Auth\LoginRequest
const toPayload = ({ email, password }: SignInValues) => ({ email, password });

// Poin singkat isi aplikasi di panel merah
const FEATURES: { icon: LucideIcon; text: string }[] = [
    { icon: ClipboardCheck, text: 'Log harian & foto bukti pengemudi' },
    { icon: Truck, text: 'Data kendaraan, pengemudi & cabang' },
    { icon: ShieldCheck, text: 'Akses menu sesuai peran pengguna' },
];

export function SignInForm({ className, ...props }: React.ComponentProps<'div'>) {
    const [values, setValues] = useState({ email: '', password: '' });
    const form = useFormErrors<SignInField>();

    const handleChange = (field: SignInField, value: string) => {
        setValues((current) => ({ ...current, [field]: value }));
        form.clearError(field);
    };

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        const parsed = form.validate(signInSchema, values);
        if (!parsed) return;

        const { setErrors } = form.helpers(() => {});
        router.post(route('sign-in.store'), toPayload(parsed), {
            preserveScroll: true,
            onError: setErrors,
            // Password dikosongkan jika login gagal; saat berhasil halaman sudah berpindah
            onFinish: () => setValues((current) => ({ ...current, password: '' })),
        });
    };

    return (
        <div className={cn('flex flex-col gap-6', className)} {...props}>
            <Card className="overflow-hidden p-0 shadow-xl shadow-black/5">
                <CardContent className="grid p-0 md:grid-cols-2">
                    <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-6 p-6 md:p-10">
                        <div className="flex flex-col items-center gap-3 text-center md:items-start md:text-left">
                            {/* Di layar kecil panel merah disembunyikan, jadi logo tampil di atas form */}
                            <img src="/pb1.png" alt="Logo CV. Putra Borneo Satu" className="size-16 object-contain md:hidden" />
                            <span className="bg-primary/10 text-primary rounded-full px-3 py-1 text-xs font-medium">Fleet App</span>
                            <div>
                                <h1 className="font-heading text-[1.75rem] leading-tight font-semibold tracking-tight">Selamat datang kembali</h1>
                                <p className="text-muted-foreground text-balance">Masuk dengan akun yang terdaftar untuk melanjutkan</p>
                            </div>
                        </div>
                        <FieldGroup>
                            <Field data-invalid={!!form.errors.email}>
                                <FieldLabel htmlFor="email">Email</FieldLabel>
                                <div className="relative">
                                    <Mail
                                        aria-hidden
                                        className="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                                    />
                                    <Input
                                        id="email"
                                        name="email"
                                        type="email"
                                        placeholder="nama@pb1.co.id"
                                        autoComplete="email"
                                        autoFocus
                                        className="pl-9"
                                        value={values.email}
                                        onChange={(event) => handleChange('email', event.target.value)}
                                        aria-invalid={!!form.errors.email}
                                    />
                                </div>
                                {form.errors.email && <FieldError>{form.errors.email}</FieldError>}
                            </Field>
                            <Field data-invalid={!!form.errors.password}>
                                <FieldLabel htmlFor="password">Password</FieldLabel>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    placeholder="Masukkan password"
                                    autoComplete="current-password"
                                    value={values.password}
                                    onChange={(event) => handleChange('password', event.target.value)}
                                    aria-invalid={!!form.errors.password}
                                />
                                {form.errors.password && <FieldError>{form.errors.password}</FieldError>}
                            </Field>
                            <Field>
                                <Button type="submit" size="lg" disabled={form.processing}>
                                    {form.processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                    <span>Masuk</span>
                                </Button>
                            </Field>
                            <FieldDescription className="text-center">Lupa password? Hubungi Superadmin.</FieldDescription>
                        </FieldGroup>
                    </form>

                    {/* Panel merah: identitas perusahaan & ringkasan isi aplikasi */}
                    <div className="from-primary relative hidden flex-col justify-between gap-8 overflow-hidden bg-gradient-to-br to-[#7f1d1d] p-10 text-white md:flex">
                        <div aria-hidden className="pointer-events-none absolute -top-16 -right-16 size-56 rounded-full bg-white/10" />
                        <div aria-hidden className="pointer-events-none absolute -bottom-24 -left-10 size-72 rounded-full bg-white/5" />
                        <div aria-hidden className="pointer-events-none absolute top-1/2 right-8 size-24 rounded-full border border-white/15" />

                        <div className="relative flex items-center gap-4">
                            <div className="flex size-20 shrink-0 items-center justify-center rounded-full bg-white p-1.5 shadow-lg shadow-black/20">
                                <img src="/pb1.png" alt="Logo CV. Putra Borneo Satu" className="size-full object-contain" />
                            </div>
                            <div>
                                <p className="font-heading text-lg font-semibold">CV. Putra Borneo Satu</p>
                                <p className="text-sm text-white/75">Departemen Fleet</p>
                            </div>
                        </div>

                        <div className="relative">
                            <p className="font-heading text-[1.75rem] leading-tight font-medium tracking-tight">
                                Pantau armada dan aktivitas pengemudi dalam <span className="italic">satu tempat.</span>
                            </p>
                            <ul className="mt-6 flex flex-col gap-3">
                                {FEATURES.map(({ icon: Icon, text }) => (
                                    <li key={text} className="flex items-center gap-3 text-sm text-white/90">
                                        <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/15">
                                            <Icon aria-hidden className="size-4" />
                                        </span>
                                        {text}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
