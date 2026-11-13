import { router } from '@inertiajs/react';
import { cn } from 'cn';
import { LoaderCircle } from 'lucide-react';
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
            <Card className="overflow-hidden p-0">
                <CardContent className="grid p-0 md:grid-cols-2">
                    <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-6 p-6 md:p-8">
                        <div className="flex flex-col items-center gap-2 text-center">
                            <h1 className="text-2xl font-bold">Masuk</h1>
                            <p className="text-muted-foreground text-balance">Masuk dengan akun yang terdaftar</p>
                        </div>
                        <FieldGroup>
                            <Field data-invalid={!!form.errors.email}>
                                <FieldLabel htmlFor="email">Email</FieldLabel>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    placeholder="nama@pb1.co.id"
                                    autoComplete="email"
                                    autoFocus
                                    value={values.email}
                                    onChange={(event) => handleChange('email', event.target.value)}
                                    aria-invalid={!!form.errors.email}
                                />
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
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                    <span>Masuk</span>
                                </Button>
                            </Field>
                            <FieldDescription className="text-center">Lupa password? Hubungi Superadmin.</FieldDescription>
                        </FieldGroup>
                    </form>
                    <div className="bg-muted hidden flex-col items-center justify-center gap-4 p-10 md:flex">
                        <img src="/pb1.png" alt="Logo CV. Putra Borneo Satu" className="w-48 object-contain" />
                        <div className="text-center">
                            <p className="font-semibold">CV. PUTRA BORNEO SATU</p>
                            <p className="text-muted-foreground text-sm">Departemen Fleet</p>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
