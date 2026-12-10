<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MemberController extends Controller
{
    public function dashboard(Request $request)
    {
        $member = Auth::guard('member')->user();
        $member->load('plan');
        $member->updateMembershipStatus();

        $muscle    = $request->query('muscle', 'Chest');
        $level     = $request->query('level', 'Beginner');
        $equipment = $request->query('equipment', 'Dumbbell');
        $type      = $request->query('type', 'Strength');

        if ($equipment === '' || strcasecmp($equipment, 'Semua Peralatan') === 0) {
            $equipment = 'all';
        }

        $apiUrl = rtrim((string) config('services.workout_api.url', 'http://127.0.0.1:8001'), '/');
        $equipmentByBodyPart = $this->datasetEquipmentByBodyPart();

        try {
            $optionsResponse = Http::timeout(3)->get($apiUrl . '/options');
            if ($optionsResponse->successful()) {
                $remoteMap = $optionsResponse->json('equipment_by_body_part');
                if (is_array($remoteMap) && !empty($remoteMap)) {
                    $equipmentByBodyPart = $remoteMap;
                }
            }
        } catch (\Throwable $e) {
            // Gunakan peta peralatan default dari dataset jika /options tidak terjangkau.
        }

        if (!array_key_exists($muscle, $equipmentByBodyPart)) {
            $muscle = 'Chest';
        }

        $availableEquipments = $equipmentByBodyPart[$muscle] ?? [];
        if ($equipment !== 'all' && !in_array($equipment, $availableEquipments, true)) {
            $equipment = 'all';
        }

        $workouts = [];
        $workoutError = null;
        $noResults = false;

        try {
            $response = Http::timeout(5)->post($apiUrl . '/recommend', [
                'body_part'      => $muscle,
                'level'          => $level,
                'equipment'      => $equipment === 'all' ? null : $equipment,
                'exercise_type'  => $type,
                'top_n'          => 5,
                'strict_filters' => true,
            ]);

            if ($response->successful()) {
                $items = $response->json('recommendations', []);
                foreach ($items as $item) {
                    $title = (string) ($item['exercise'] ?? '');
                    $itemType = (string) ($item['exercise_type'] ?? $type);
                    $workouts[] = [
                        'id'        => Str::slug($title),
                        'name'      => strtoupper($title),
                        'muscle'    => (string) ($item['target_muscle'] ?? $muscle),
                        'level'     => (string) ($item['level'] ?? $level),
                        'equipment' => (string) ($item['equipment'] ?? ''),
                        'type'      => $itemType,
                        'target'    => $this->resolveWorkoutTarget($itemType),
                    ];
                }

                if (empty($workouts)) {
                    $noResults = true;
                }
            } else {
                $workoutError = 'Gagal mengambil rekomendasi dari API Python (HTTP ' . $response->status() . '). Silakan coba lagi nanti.';
            }
        } catch (\Throwable $e) {
            $workoutError = 'Server rekomendasi Python belum aktif. Jalankan server API terlebih dahulu untuk melihat rekomendasi latihan.';
        }

        return view('member.dashboard', compact(
            'member',
            'workouts',
            'muscle',
            'level',
            'equipment',
            'type',
            'equipmentByBodyPart',
            'availableEquipments',
            'noResults',
            'workoutError'
        ));
    }

    private function resolveWorkoutTarget(string $type): string
    {
        return match ($type) {
            'Cardio'                                     => '20–30 menit',
            'Stretching'                                 => '3 set × 30 detik',
            'Powerlifting', 'Weightlifting', 'Strongman' => '4 set × 5–8 repetisi',
            default                                      => '3 set × 10–12 repetisi',
        };
    }

    private function datasetEquipmentByBodyPart(): array
    {
        return [
            'Upper Body' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'E-Z Curl Bar', 'Kettlebells', 'Machine', 'Smith Machine', 'Leg Press Machine', 'Lat Pulldown Machine', 'Row Machine', 'Chest Press Machine', 'Shoulder Press Machine', 'Pec Deck / Fly Machine', 'Calf Machine'],
            'Lower Body' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine', 'Smith Machine', 'Hack Squat Machine', 'Leg Press Machine', 'Leg Extension Machine', 'Leg Curl Machine', 'Calf Machine'],
            'Biceps' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'E-Z Curl Bar', 'Machine', 'Smith Machine'],
            'Chest' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'E-Z Curl Bar', 'Kettlebells', 'Machine', 'Smith Machine', 'Chest Press Machine', 'Pec Deck / Fly Machine'],
            'Forearms' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells'],
            'Glutes' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine'],
            'Hamstrings' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine', 'Smith Machine', 'Leg Extension Machine', 'Leg Curl Machine'],
            'Lats' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine', 'Smith Machine', 'Lat Pulldown Machine', 'Row Machine'],
            'Lower Back' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine'],
            'Middle Back' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine', 'Smith Machine', 'Lat Pulldown Machine', 'Row Machine'],
            'Triceps' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'E-Z Curl Bar', 'Kettlebells', 'Machine', 'Smith Machine'],
            'Shoulders' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'E-Z Curl Bar', 'Kettlebells', 'Machine', 'Smith Machine', 'Leg Press Machine', 'Shoulder Press Machine', 'Pec Deck / Fly Machine'],
            'Abdominals' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine', 'Smith Machine'],
        ];
    }

    public function profile()
    {
        $member = Auth::guard('member')->user();
        $member->load('plan');
        $member->updateMembershipStatus();

        $totalCheckIns = $member->checkIns()
            ->where('access_status', 'allowed')
            ->count();

        $monthCheckIns = $member->checkIns()
            ->where('access_status', 'allowed')
            ->whereYear('checked_in_at', now()->year)
            ->whereMonth('checked_in_at', now()->month)
            ->count();

        $recentCheckIns = $member->checkIns()
            ->latest('checked_in_at')
            ->limit(5)
            ->get();

        $completion = $member->profile_completion;
        $bmi = $member->bmi;
        $bmiCategory = $member->bmi_category;

        return view('member.profile', compact(
            'member',
            'totalCheckIns',
            'monthCheckIns',
            'recentCheckIns',
            'completion',
            'bmi',
            'bmiCategory'
        ));
    }

    public function updateProfile(Request $request)
    {
        $member = Auth::guard('member')->user();

        $validated = $request->validate([
            'full_name'     => 'required|string|max:255',
            'phone'         => 'required|string|max:20',
            'birth_date'    => 'nullable|date|before:today',
            'address'       => 'nullable|string|max:1000',
            'gender'        => 'nullable|in:male,female',
            'height_cm'     => 'nullable|numeric|min:80|max:250',
            'weight_kg'     => 'nullable|numeric|min:20|max:300',
            'fitness_level' => 'nullable|in:beginner,intermediate,advanced',
            'fitness_goal'  => 'nullable|string|max:500',
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'phone.required'     => 'Nomor WhatsApp wajib diisi.',
            'birth_date.before'  => 'Tanggal lahir harus sebelum hari ini.',
            'height_cm.min'      => 'Tinggi badan minimal 80 cm.',
            'height_cm.max'      => 'Tinggi badan maksimal 250 cm.',
            'weight_kg.min'      => 'Berat badan minimal 20 kg.',
            'weight_kg.max'      => 'Berat badan maksimal 300 kg.',
        ]);

        $member->update($validated);

        return redirect()->route('member.profile')
            ->with('success', 'Profil member berhasil diperbarui.');
    }
}