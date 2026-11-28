<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Instructor;
use App\Models\Package;
use App\Models\TimeSlot;
use App\Services\ScheduleSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Schedule, instructors and prices, managed by the studio owners.
 */
class SettingsController extends Controller
{
    private const MESSAGES = [
        'starts_at.required' => 'Ju lutem zgjidhni orën.',
        'starts_at.date_format' => 'Ora duhet të jetë në formatin 10:00.',
        'starts_at.after_or_equal' => 'Klasat mund të fillojnë nga ora 06:00.',
        'starts_at.before_or_equal' => 'Klasat duhet të fillojnë më së voni në 22:00.',
        'package_id.required' => 'Ju lutem zgjidhni pakon.',
        'instructor_id.exists' => 'Zgjidhni një instruktore aktive.',
        'capacity.required' => 'Ju lutem shkruani numrin e vendeve.',
        'capacity.integer' => 'Numri i vendeve duhet të jetë numër i plotë.',
        'capacity.min' => 'Klasa duhet të ketë të paktën 1 vend.',
        'capacity.max' => 'Klasa mund të ketë më së shumti 30 vende.',
        'name.required' => 'Ju lutem shkruani emrin.',
        'name.max' => 'Emri është shumë i gjatë.',
        'name.unique' => 'Kjo instruktore ekziston tashmë.',
        'price.required' => 'Ju lutem shkruani çmimin.',
        'price.numeric' => 'Çmimi duhet të jetë numër.',
        'price.min' => 'Çmimi duhet të jetë më shumë se 0€.',
        'price.max' => 'Çmimi duket shumë i lartë.',
    ];

    public function __construct(private ScheduleSettingsService $settings) {}

    public function index(): View
    {
        $packages = Package::query()
            ->with(['timeSlots' => fn ($q) => $q->with('instructor')->orderBy('starts_at')])
            ->orderBy('is_monthly')
            ->orderBy('price_cents')
            ->get();

        return view('admin.settings.index', [
            'packages' => $packages,
            'monthlyPackages' => $packages->where('is_monthly', true),
            'instructors' => Instructor::query()->withCount(['timeSlots as active_slots_count' => fn ($q) => $q->where('is_active', true)])->orderByDesc('is_active')->orderBy('name')->get(),
            'activeInstructors' => Instructor::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    // --- Schedule ---------------------------------------------------------

    public function storeSlot(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('slot', [
            'package_id' => ['required', Rule::exists('packages', 'id')->where('is_monthly', true)],
            'starts_at' => ['required', 'date_format:H:i', 'after_or_equal:06:00', 'before_or_equal:22:00'],
            'instructor_id' => ['nullable', Rule::exists('instructors', 'id')->where('is_active', true)],
            'capacity' => ['required', 'integer', 'min:1', 'max:30'],
        ], self::MESSAGES);

        $exists = TimeSlot::where('package_id', $validated['package_id'])
            ->where('starts_at', $validated['starts_at'].':00')
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'starts_at' => 'Kjo pako ka tashmë një klasë në këtë orë.',
            ])->errorBag('slot');
        }

        $slot = TimeSlot::create([
            ...$validated,
            'starts_at' => $validated['starts_at'].':00',
            'duration_minutes' => 50,
            'is_active' => true,
        ]);

        return $this->backTo('orari')->with('status', "U shtua klasa e re në {$slot->startTime()} ({$slot->package->name}).");
    }

    public function updateSlot(Request $request, TimeSlot $timeSlot): RedirectResponse
    {
        $bag = 'slot-'.$timeSlot->id;
        $validated = $request->validateWithBag($bag, [
            'instructor_id' => ['nullable', Rule::exists('instructors', 'id')->where('is_active', true)],
            'capacity' => ['required', 'integer', 'min:1', 'max:30'],
        ], self::MESSAGES);

        $mostBooked = $this->settings->mostBookedUpcoming($timeSlot);

        if ($validated['capacity'] < $mostBooked) {
            throw ValidationException::withMessages([
                'capacity' => "Një klasë e ardhshme ka tashmë {$mostBooked} të rezervuara, prandaj vendet nuk mund të jenë më pak se {$mostBooked}.",
            ])->errorBag($bag);
        }

        $timeSlot->update($validated);

        return $this->backTo('orari')->with('status', "Klasa e {$timeSlot->startTime()} ({$timeSlot->package->name}) u përditësua.");
    }

    public function toggleSlot(TimeSlot $timeSlot): RedirectResponse
    {
        if ($timeSlot->is_active) {
            $commitments = $this->settings->upcomingCommitments($timeSlot);

            if (array_sum($commitments) > 0) {
                return $this->backTo('orari')->withErrors(['booking' => sprintf(
                    'Klasa e %s nuk mund të çaktivizohet: ka %d rezervime dhe %d pako mujore të ardhshme. Anuloni ato së pari.',
                    $timeSlot->startTime(),
                    $commitments['bookings'],
                    $commitments['memberships'],
                )]);
            }
        }

        $timeSlot->update(['is_active' => ! $timeSlot->is_active]);

        return $this->backTo('orari')->with('status', $timeSlot->is_active
            ? "Klasa e {$timeSlot->startTime()} u aktivizua dhe shfaqet për rezervim."
            : "Klasa e {$timeSlot->startTime()} u çaktivizua dhe nuk shfaqet më për rezervim.");
    }

    // --- Instructors ------------------------------------------------------

    public function storeInstructor(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('instructor', [
            'name' => ['required', 'string', 'max:100', 'unique:instructors,name'],
        ], self::MESSAGES);

        $instructor = Instructor::create(['name' => trim($validated['name']), 'is_active' => true]);

        return $this->backTo('instruktoret')->with('status', "Instruktorja {$instructor->name} u shtua.");
    }

    public function updateInstructor(Request $request, Instructor $instructor): RedirectResponse
    {
        $validated = $request->validateWithBag('instructor-'.$instructor->id, [
            'name' => ['required', 'string', 'max:100', Rule::unique('instructors', 'name')->ignore($instructor)],
        ], self::MESSAGES);

        $instructor->update(['name' => trim($validated['name'])]);

        return $this->backTo('instruktoret')->with('status', "Emri u ndryshua në {$instructor->name}.");
    }

    public function toggleInstructor(Instructor $instructor): RedirectResponse
    {
        if ($instructor->is_active) {
            $activeSlots = $instructor->timeSlots()->where('is_active', true)->count();

            if ($activeSlots > 0) {
                return $this->backTo('instruktoret')->withErrors(['booking' => "{$instructor->name} jep ende {$activeSlots} klasa aktive. Caktoni një instruktore tjetër për to së pari."]);
            }
        }

        $instructor->update(['is_active' => ! $instructor->is_active]);

        return $this->backTo('instruktoret')->with('status', $instructor->is_active
            ? "{$instructor->name} u aktivizua."
            : "{$instructor->name} u çaktivizua.");
    }

    private function backTo(string $section): RedirectResponse
    {
        return redirect()->to(route('admin.settings.index').'#'.$section);
    }

    // --- Prices -----------------------------------------------------------

    public function updatePrice(Request $request, Package $package): RedirectResponse
    {
        $validated = $request->validateWithBag('price-'.$package->id, [
            'price' => ['required', 'numeric', 'min:1', 'max:1000'],
        ], self::MESSAGES);

        $package->update(['price_cents' => (int) round($validated['price'] * 100)]);

        return $this->backTo('cmimet')->with('status', "Çmimi i \"{$package->name}\" u bë {$package->priceInEuros()}. Vlen për rezervimet e reja.");
    }
}
