import { SignInForm } from '@/pages/sign-in/components/signin-form';

export default function Page() {
    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-[#F7F7F8] p-6 md:p-10">
            {/* Latar dekoratif: cahaya merah lembut di sudut dan pola titik halus */}
            <div aria-hidden className="bg-primary/10 pointer-events-none absolute -top-40 -left-40 size-[28rem] rounded-full blur-3xl" />
            <div aria-hidden className="bg-primary/5 pointer-events-none absolute -right-32 -bottom-40 size-[24rem] rounded-full blur-3xl" />
            <div
                aria-hidden
                className="pointer-events-none absolute inset-0 [background-image:radial-gradient(#E4E4E7_1px,transparent_1px)] [background-size:22px_22px] opacity-60 [mask-image:radial-gradient(ellipse_at_center,black_40%,transparent_75%)]"
            />

            <div className="relative w-full max-w-sm md:max-w-4xl">
                <SignInForm />
                <p className="text-muted-foreground mt-6 text-center text-xs">
                    &copy; {new Date().getFullYear()} CV. Putra Borneo Satu &middot; Departemen Fleet
                </p>
            </div>
        </div>
    );
}
