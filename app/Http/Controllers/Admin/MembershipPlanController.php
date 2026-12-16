<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MembershipAddon;
use App\Models\MembershipPlan;
use App\Models\PersonalTrainer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MembershipPlanController extends Controller
{
    public function index(Request $request)
    {
        $plans = MembershipPlan::withCount('members')->orderBy('duration_months')->get();
        $trainers = PersonalTrainer::withCount('members')->orderBy('sort_order')->orderBy('id')->get();
        $additionalNewCard = MembershipAddon::additionalNewCard();
        $activeTab = $request->query('tab', session('plans_tab', 'membership'));
        if (!in_array($activeTab, ['membership', 'pt'], true)) {
            $activeTab = 'membership';
        }

        return view('admin.plans.index', compact('plans', 'trainers', 'additionalNewCard', 'activeTab'));
    }

    public function updateAdditionalNewCard(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'price'       => 'required|integer|min:0',
            'is_active'   => 'nullable|boolean',
        ], [
            'name.required'  => 'Nama biaya tambahan wajib diisi.',
            'price.required' => 'Harga Additional New Card wajib diisi.',
        ]);

        $addon = MembershipAddon::additionalNewCard();
        $addon->update([
            'name'        => trim($validated['name']),
            'description' => filled($validated['description'] ?? null)
                ? trim((string) $validated['description'])
                : 'Denda jika kartu member yang digunakan untuk perpanjang member hilang',
            'price'       => (int) $validated['price'],
            'is_active'   => $request->boolean('is_active', false),
        ]);

        return redirect()->route('admin.plans.index', ['tab' => 'membership'])
            ->with('success', 'Pengaturan Additional New Card berhasil diperbarui dan tersinkron ke halaman Pembayaran.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:100',
            'duration_months' => 'required|integer|min:1',
            'student_price'   => 'required|integer|min:0',
            'general_price'   => 'required|integer|min:0',
            'is_active'       => 'boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        MembershipPlan::create($data);

        return redirect()->route('admin.plans.index', ['tab' => 'membership'])
            ->with('success', 'Paket membership berhasil ditambahkan.');
    }

    public function update(Request $request, MembershipPlan $plan)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:100',
            'duration_months' => 'required|integer|min:1',
            'student_price'   => 'required|integer|min:0',
            'general_price'   => 'required|integer|min:0',
            'is_active'       => 'boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $plan->update($data);

        return redirect()->route('admin.plans.index', ['tab' => 'membership'])
            ->with('success', 'Paket membership berhasil diperbarui.');
    }

    public function destroy(MembershipPlan $plan)
    {
        if ($plan->members()->exists()) {
            return redirect()->route('admin.plans.index', ['tab' => 'membership'])
                ->with('error', 'Paket tidak dapat dihapus karena masih digunakan member.');
        }
        $plan->delete();

        return redirect()->route('admin.plans.index', ['tab' => 'membership'])
            ->with('success', 'Paket membership berhasil dihapus.');
    }

    public function storeTrainer(Request $request)
    {
        $payload = $this->validateTrainerPayload($request);
        $payload['slug'] = $this->generateUniqueTrainerSlug($payload['short_name'] ?: $payload['name']);
        $payload['sort_order'] = ((int) PersonalTrainer::max('sort_order')) + 1;

        PersonalTrainer::create($payload);

        return redirect()->route('admin.plans.index', ['tab' => 'pt'])
            ->with('success', 'Paket Personal Trainer berhasil ditambahkan dan langsung tersedia untuk member.');
    }

    public function updateTrainer(Request $request, PersonalTrainer $trainer)
    {
        $payload = $this->validateTrainerPayload($request);
        $trainer->update($payload);

        return redirect()->route('admin.plans.index', ['tab' => 'pt'])
            ->with('success', 'Paket Personal Trainer berhasil diperbarui dan tersinkron ke halaman member.');
    }

    public function destroyTrainer(PersonalTrainer $trainer)
    {
        if ($trainer->members()->exists()) {
            return redirect()->route('admin.plans.index', ['tab' => 'pt'])
                ->with('error', 'Paket PT tidak dapat dihapus karena masih digunakan oleh member.');
        }

        $trainer->delete();

        return redirect()->route('admin.plans.index', ['tab' => 'pt'])
            ->with('success', 'Paket Personal Trainer berhasil dihapus.');
    }

    /**
     * Validate and normalize Personal Trainer attributes and session packages.
     *
     * @return array<string, mixed>
     */
    private function validateTrainerPayload(Request $request): array
    {
        $validated = $request->validate([
            'name'                        => 'required|string|max:100',
            'short_name'                  => 'nullable|string|max:40',
            'subtitle'                    => 'nullable|string|max:120',
            'is_certified'                => 'nullable|boolean',
            'is_active'                   => 'nullable|boolean',
            'specialties_text'            => 'nullable|string|max:1000',
            'packages'                    => 'required|array|min:1',
            'packages.*.sessions'         => 'required|integer|min:1|max:200',
            'packages.*.bonus_sessions'   => 'nullable|integer|min:0|max:50',
            'packages.*.expiry_days'      => 'nullable|integer|min:1|max:365',
            'packages.*.price'            => 'required|integer|min:0',
        ], [
            'name.required'               => 'Nama Coach wajib diisi.',
            'packages.required'           => 'Minimal harus ada 1 paket sesi PT.',
            'packages.*.sessions.required'=> 'Jumlah sesi PT wajib diisi.',
            'packages.*.price.required'   => 'Harga paket sesi PT wajib diisi.',
        ]);

        $name = trim($validated['name']);
        $shortName = trim((string) ($validated['short_name'] ?? ''));
        if ($shortName === '') {
            $parts = preg_split('/\s+/', $name) ?: [$name];
            $shortName = strtoupper((string) end($parts));
        } else {
            $shortName = strtoupper($shortName);
        }

        $specialties = collect(preg_split('/[\r\n,]+/', (string) ($validated['specialties_text'] ?? '')) ?: [])
            ->map(fn ($item) => trim($item))
            ->filter(fn ($item) => $item !== '')
            ->values()
            ->all();

        $packagesBySession = [];
        foreach ($validated['packages'] as $pkg) {
            $sessions = (int) $pkg['sessions'];
            if (isset($packagesBySession[$sessions])) {
                throw ValidationException::withMessages([
                    'packages' => "Jumlah {$sessions}x sesi tidak boleh duplikat untuk satu coach.",
                ]);
            }
            $expiryDays = (int) ($pkg['expiry_days'] ?? 0);
            $packagesBySession[$sessions] = [
                'sessions'       => $sessions,
                'bonus_sessions' => (int) ($pkg['bonus_sessions'] ?? 0),
                'expiry_days'    => $expiryDays > 0 ? $expiryDays : PersonalTrainer::defaultExpiryDaysForSessions($sessions),
                'price'          => (int) $pkg['price'],
            ];
        }
        ksort($packagesBySession);

        return [
            'name'             => $name,
            'short_name'       => $shortName,
            'subtitle'         => filled($validated['subtitle'] ?? null) ? trim((string) $validated['subtitle']) : null,
            'is_certified'     => $request->boolean('is_certified', false),
            'is_active'        => $request->boolean('is_active', false),
            'specialties'      => $specialties,
            'session_packages' => array_values($packagesBySession),
        ];
    }

    private function generateUniqueTrainerSlug(string $base): string
    {
        $slug = Str::slug($base) ?: 'coach';
        $candidate = $slug;
        $counter = 2;

        while (PersonalTrainer::where('slug', $candidate)->exists()) {
            $candidate = "{$slug}-{$counter}";
            $counter++;
        }

        return $candidate;
    }
}
