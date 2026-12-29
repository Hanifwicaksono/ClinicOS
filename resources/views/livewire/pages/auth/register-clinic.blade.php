<?php

use App\Models\User;
use App\Services\RegistrationRateLimiter;
use App\UserAccountType;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Http\Request;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Spatie\Permission\Models\Role;

new #[Layout('layouts.guest')] #[Title('Daftarkan klinik')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $accept_terms = false;

    public function mount(Request $request): void
    {
        $selectedPlan = $request->query('plan');

        if (in_array($selectedPlan, ['free', 'individual', 'team'], true)) {
            session(['preferred_subscription_plan' => $selectedPlan]);
        }
    }

    public function register(RegistrationRateLimiter $rateLimiter): void
    {
        $rateLimiter->hit($this->email);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
            'accept_terms' => ['accepted'],
        ]);

        unset($validated['accept_terms']);
        $validated['password'] = Hash::make($validated['password']);
        $validated['account_type'] = UserAccountType::ClinicOwner;
        $validated['terms_accepted_at'] = now();

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create($validated);
            $user->assignRole(Role::firstOrCreate(['name' => 'Clinic Admin', 'guard_name' => 'web']));

            return $user;
        });

        // Akun sudah tersimpan; gagal kirim email tidak boleh menggagalkan registrasi. Tautan bisa dikirim ulang dari halaman verifikasi.
        rescue(fn () => event(new Registered($user)));
        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-clinic-600">Pemilik klinik</p>
        <h1 class="mt-2 text-2xl font-extrabold text-clinic-950">Daftarkan klinik Anda</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">Buat akun pemilik, verifikasi email, lalu lengkapi profil klinik dan pilih paket.</p>
    </div>

    <form wire:submit="register" class="space-y-5">
        <div><x-input-label for="name" value="Nama pemilik" /><x-text-input wire:model="name" id="name" class="mt-2 block w-full" type="text" required autofocus autocomplete="name" /><x-input-error id="name-error" :messages="$errors->get('name')" class="mt-2" /></div>
        <div><x-input-label for="email" value="Email" /><x-text-input wire:model="email" id="email" class="mt-2 block w-full" type="email" required autocomplete="username" placeholder="pemilik@klinik.com" /><x-input-error id="email-error" :messages="$errors->get('email')" class="mt-2" /></div>
        <div><x-input-label for="password" value="Kata sandi" /><x-text-input wire:model="password" id="password" class="mt-2 block w-full" type="password" required autocomplete="new-password" /><x-input-error id="password-error" :messages="$errors->get('password')" class="mt-2" /></div>
        <div><x-input-label for="password_confirmation" value="Ulangi kata sandi" /><x-text-input wire:model="password_confirmation" id="password_confirmation" class="mt-2 block w-full" type="password" required autocomplete="new-password" /><x-input-error id="password_confirmation-error" :messages="$errors->get('password_confirmation')" class="mt-2" /></div>
        <div><label for="accept_terms" class="flex items-start gap-3 text-sm leading-6 text-slate-600"><input wire:model="accept_terms" id="accept_terms" type="checkbox" @error('accept_terms') aria-invalid="true" aria-describedby="accept_terms-error" @enderror class="mt-1 rounded border-clinic-control text-clinic-500 focus:ring-clinic-500" required><span>Saya menyetujui <a href="https://docs.clinicos.my.id/legal/syarat-dan-ketentuan/" target="_blank" rel="noopener" class="font-semibold text-clinic-700 underline">syarat dan ketentuan</a> serta <a href="https://docs.clinicos.my.id/legal/kebijakan-privasi/" target="_blank" rel="noopener" class="font-semibold text-clinic-700 underline">kebijakan privasi</a> ClinicOS.</span></label><x-input-error id="accept_terms-error" :messages="$errors->get('accept_terms')" class="mt-2" /></div>
        <x-primary-button class="w-full">Buat akun pemilik</x-primary-button>
        <p class="text-center text-sm text-slate-500">Mendaftar sebagai pasien? <a href="{{ route('register') }}" wire:navigate class="font-bold text-clinic-600 hover:text-clinic-700">Buat akun pasien</a></p>
        <p class="text-center text-sm text-slate-500">Sudah punya akun klinik? <a href="{{ route('admin.login') }}" wire:navigate class="font-bold text-clinic-600 hover:text-clinic-700">Masuk pengelola</a></p>
    </form>
</div>
