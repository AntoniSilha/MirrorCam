<?php

namespace App\Modules\Authentication\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * Tampilkan pilihan login: tombol Google OAuth dan daftar akun dummy
     * (satu akun per role) untuk kebutuhan demo.
     */
    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->to($this->homeUrlFor(Auth::user()));
        }

        $dummyLoginEnabled = $this->dummyLoginEnabled();
        $dummyAccounts = $dummyLoginEnabled ? $this->dummyAccounts() : collect();

        return view('pages.auth.login', [
            'dummyAccounts' => $dummyAccounts,
            'dummyLoginEnabled' => $dummyLoginEnabled,
        ]);
    }

    /**
     * Login cepat memakai akun dummy yang dipilih dari halaman login.
     */
    public function demoLogin(Request $request): RedirectResponse
    {
        abort_unless($this->dummyLoginEnabled(), 404);

        $request->validate([
            'id_akun' => ['required', 'integer'],
        ]);

        $user = User::query()
            ->whereIn('id_user_google', $this->demoGoogleIds())
            ->whereIn('role', ['user', 'mitra', 'superadmin'])
            ->find($request->integer('id_akun'));

        abort_unless($user, 404);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to($this->homeUrlFor($user));
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function dummyAccounts()
    {
        $roles = [
            'user' => [
                'label' => 'Penyewa',
                'description' => 'Sewa kamera, kelola keranjang, dan pantau pesanan.',
            ],
            'mitra' => [
                'label' => 'Mitra',
                'description' => 'Kelola toko, produk, dan pesanan rental.',
            ],
            'superadmin' => [
                'label' => 'Superadmin',
                'description' => 'Kelola tenant, komisi, dan operasional platform.',
            ],
        ];

        $usersByRole = User::query()
            ->whereIn('id_user_google', $this->demoGoogleIds())
            ->whereIn('role', array_keys($roles))
            ->with(['tenant', 'accountGoogle'])
            ->orderBy('id_akun')
            ->get()
            ->groupBy('role');

        return collect(array_keys($roles))
            ->map(function (string $role) use ($usersByRole, $roles) {
                $user = $usersByRole->get($role)?->first();

                if (! $user) {
                    return null;
                }

                return [
                    'id_akun' => $user->id_akun,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'role_label' => $roles[$role]['label'],
                    'role_description' => $roles[$role]['description'],
                    'initials' => $user->initials,
                    'tenant_name' => $user->role === 'mitra' ? $user->tenant?->nama_toko : null,
                    'avatar_url' => $user->avatar_url,
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * @return list<string>
     */
    private function demoGoogleIds(): array
    {
        return array_values((array) config('mirrorcam.demo_accounts', []));
    }

    private function dummyLoginEnabled(): bool
    {
        return (bool) config('mirrorcam.demo_login', true);
    }

    private function homeUrlFor(User $user): string
    {
        return match ($user->role) {
            'superadmin' => route('superadmin.dashboard'),
            'mitra' => route('mitra.dashboard'),
            default => route('dashboard'),
        };
    }
}
