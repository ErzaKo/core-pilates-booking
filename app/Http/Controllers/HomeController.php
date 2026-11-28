<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Services\ScheduleService;
use App\Support\ClassSession;
use App\Support\MonthlyOption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The single public page: choose a package, a class and book it.
 * Only classes with free spots are shown (the studio's wish).
 */
class HomeController extends Controller
{
    /** Average weeks in a month, for the "≈ X€ per class" hint. */
    private const WEEKS_PER_MONTH = 4.33;

    public function __invoke(ScheduleService $schedule): View
    {
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();

        $packages = Package::query()
            ->where('is_active', true)
            ->orderBy('is_monthly')
            ->orderBy('price_cents')
            ->get();

        return view('home', [
            'booking' => [
                'packages' => $packages->map(fn (Package $p) => $this->packageData($p))->values(),
                'days' => $this->singleSessionDays($schedule, $now),
                'monthly' => $packages->where('is_monthly', true)->mapWithKeys(fn (Package $p) => [
                    $p->id => $this->monthlyOptionsData($schedule->monthlyOptions($p, $today)),
                ]),
                'urls' => [
                    'single' => route('bookings.store'),
                    'monthly' => route('memberships.store'),
                ],
                'old' => [
                    'package' => old('package_id') ? (int) old('package_id') : null,
                    'slot' => old('time_slot_id') ? (int) old('time_slot_id') : null,
                    'date' => old('date'),
                ],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function packageData(Package $package): array
    {
        $weekdays = $package->weekdays ?? [];
        $perClass = $package->is_monthly && $weekdays
            ? (int) round($package->price_cents / 100 / (count($weekdays) * self::WEEKS_PER_MONTH))
            : null;

        return [
            'id' => $package->id,
            'monthly' => $package->is_monthly,
            'title' => $package->is_monthly ? count($weekdays).' herë në javë' : 'Një seancë',
            'price' => (int) round($package->price_cents / 100),
            'unit' => $package->is_monthly ? 'muaj' : 'seancë',
            'days' => $package->is_monthly ? $this->weekdayList($weekdays) : 'Zgjidhni ditën dhe orën',
            'note' => $perClass ? "≈ {$perClass}€ për klasë" : 'Paguani vetëm kur vini',
        ];
    }

    /**
     * The booking window as a list of days, each with its free classes.
     *
     * @return list<array<string, mixed>>
     */
    private function singleSessionDays(ScheduleService $schedule, Carbon $now): array
    {
        $byDate = $schedule->bookableSingleSessions($now)
            ->groupBy(fn (ClassSession $s) => $s->date->toDateString());

        return collect(range(0, config('booking.days_ahead') - 1))
            ->map(function (int $offset) use ($now, $byDate) {
                $date = $now->copy()->startOfDay()->addDays($offset);

                return [
                    'date' => $date->toDateString(),
                    'short' => match ($offset) {
                        0 => 'Sot',
                        1 => 'Nesër',
                        default => ucfirst($date->translatedFormat('D')),
                    },
                    'number' => $date->format('j'),
                    'long' => ucfirst($date->translatedFormat('l, j F')),
                    'classes' => $this->sessionsData($byDate->get($date->toDateString(), collect())),
                ];
            })
            ->all();
    }

    /**
     * @param  Collection<int, ClassSession>  $sessions
     * @return list<array<string, mixed>>
     */
    private function sessionsData(Collection $sessions): array
    {
        return $sessions->map(fn (ClassSession $s) => [
            'slot' => $s->timeSlot->id,
            'time' => $s->startsAt->format('H:i'),
            'end' => $s->endsAt->format('H:i'),
            'instructor' => $s->timeSlot->instructor?->name,
            'free' => $s->freeSpots,
            'capacity' => $s->timeSlot->capacity,
        ])->values()->all();
    }

    /**
     * @param  Collection<int, MonthlyOption>  $options
     * @return array<string, mixed>
     */
    private function monthlyOptionsData(Collection $options): array
    {
        $first = $options->first();

        return [
            'period' => $first
                ? $first->startsOn->translatedFormat('j F').' – '.$first->endsOn->translatedFormat('j F Y')
                : null,
            'classes' => $options->reject(fn (MonthlyOption $o) => $o->isFull())->map(fn (MonthlyOption $o) => [
                'slot' => $o->timeSlot->id,
                'time' => $o->timeSlot->startTime(),
                'end' => Carbon::parse($o->timeSlot->starts_at)->addMinutes($o->timeSlot->duration_minutes)->format('H:i'),
                'instructor' => $o->timeSlot->instructor?->name,
                'free' => $o->freeSpots,
                'capacity' => $o->timeSlot->capacity,
            ])->values()->all(),
        ];
    }

    /**
     * [1, 3, 5] → "E hënë, e mërkurë & e premte"
     *
     * @param  list<int>  $weekdays
     */
    private function weekdayList(array $weekdays): string
    {
        $names = collect($weekdays)->map(fn (int $d) => Carbon::now()->isoWeekday($d)->translatedFormat('l'));
        $list = $names->count() > 1
            ? $names->slice(0, -1)->implode(', ').' & '.$names->last()
            : (string) $names->first();

        return ucfirst($list);
    }
}
