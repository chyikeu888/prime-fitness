<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        $allWorkouts = [
            // Chest - Beginner - Dumbbell - Strength (3 latihan awal sesuai referensi)
            [
                'id'        => 'dumbbell-bench-press',
                'name'      => 'DUMBBELL BENCH PRESS',
                'muscle'    => 'Chest',
                'level'     => 'Beginner',
                'equipment' => 'Dumbbell',
                'type'      => 'Strength',
                'target'    => '3 set × 10–12 repetisi',
                'pose'      => 'bench-press',
            ],
            [
                'id'        => 'incline-dumbbell-press',
                'name'      => 'INCLINE DUMBBELL PRESS',
                'muscle'    => 'Chest',
                'level'     => 'Beginner',
                'equipment' => 'Dumbbell',
                'type'      => 'Strength',
                'target'    => '3 set × 10–12 repetisi',
                'pose'      => 'incline-press',
            ],
            [
                'id'        => 'dumbbell-fly',
                'name'      => 'DUMBBELL FLY',
                'muscle'    => 'Chest',
                'level'     => 'Beginner',
                'equipment' => 'Dumbbell',
                'type'      => 'Strength',
                'target'    => '3 set × 10–12 repetisi',
                'pose'      => 'dumbbell-fly',
            ],

            // Variasi data contoh lokal tambahan untuk filter dropdown lain
            [
                'id'        => 'barbell-bench-press',
                'name'      => 'BARBELL BENCH PRESS',
                'muscle'    => 'Chest',
                'level'     => 'Intermediate',
                'equipment' => 'Barbell',
                'type'      => 'Strength',
                'target'    => '4 set × 8–10 repetisi',
                'pose'      => 'bench-press',
            ],
            [
                'id'        => 'push-up',
                'name'      => 'STANDARD PUSH UP',
                'muscle'    => 'Chest',
                'level'     => 'Beginner',
                'equipment' => 'Bodyweight',
                'type'      => 'Strength',
                'target'    => '3 set × 12–15 repetisi',
                'pose'      => 'bench-press',
            ],
            [
                'id'        => 'one-arm-dumbbell-row',
                'name'      => 'ONE-ARM DUMBBELL ROW',
                'muscle'    => 'Back',
                'level'     => 'Beginner',
                'equipment' => 'Dumbbell',
                'type'      => 'Strength',
                'target'    => '3 set × 10–12 repetisi',
                'pose'      => 'incline-press',
            ],
            [
                'id'        => 'lat-pulldown',
                'name'      => 'LAT PULLDOWN',
                'muscle'    => 'Back',
                'level'     => 'Beginner',
                'equipment' => 'Machine',
                'type'      => 'Hypertrophy',
                'target'    => '3 set × 10–12 repetisi',
                'pose'      => 'incline-press',
            ],
            [
                'id'        => 'dumbbell-goblet-squat',
                'name'      => 'DUMBBELL GOBLET SQUAT',
                'muscle'    => 'Legs',
                'level'     => 'Beginner',
                'equipment' => 'Dumbbell',
                'type'      => 'Strength',
                'target'    => '3 set × 10–12 repetisi',
                'pose'      => 'bench-press',
            ],
            [
                'id'        => 'dumbbell-shoulder-press',
                'name'      => 'DUMBBELL SHOULDER PRESS',
                'muscle'    => 'Shoulders',
                'level'     => 'Beginner',
                'equipment' => 'Dumbbell',
                'type'      => 'Strength',
                'target'    => '3 set × 10–12 repetisi',
                'pose'      => 'incline-press',
            ],
            [
                'id'        => 'dumbbell-lateral-raise',
                'name'      => 'DUMBBELL LATERAL RAISE',
                'muscle'    => 'Shoulders',
                'level'     => 'Beginner',
                'equipment' => 'Dumbbell',
                'type'      => 'Hypertrophy',
                'target'    => '3 set × 12–15 repetisi',
                'pose'      => 'dumbbell-fly',
            ],
            [
                'id'        => 'dumbbell-bicep-curl',
                'name'      => 'DUMBBELL BICEP CURL',
                'muscle'    => 'Arms',
                'level'     => 'Beginner',
                'equipment' => 'Dumbbell',
                'type'      => 'Hypertrophy',
                'target'    => '3 set × 10–12 repetisi',
                'pose'      => 'incline-press',
            ],
        ];

        $workouts = array_values(array_filter($allWorkouts, function ($item) use ($muscle, $level, $equipment, $type) {
            return $item['muscle'] === $muscle
                && $item['level'] === $level
                && $item['equipment'] === $equipment
                && $item['type'] === $type;
        }));

        if (empty($workouts)) {
            $workouts = array_values(array_filter($allWorkouts, fn($item) => $item['muscle'] === $muscle));
        }
        if (empty($workouts)) {
            $workouts = array_slice($allWorkouts, 0, 3);
        }

        return view('member.dashboard', compact(
            'member',
            'workouts',
            'muscle',
            'level',
            'equipment',
            'type'
        ));
    }
}
