<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MembershipStatus;
use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminMembershipRequest;
use App\Models\Membership;
use App\Models\TimeSlot;
use App\Services\BookingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Monthly packages: see who owes, who is ending soon, mark paid, renew, cancel.
 */
class MembershipController extends Controller
{
    /** Filter key => label shown in the panel. */
    public const FILTERS = [
        'pending' => 'Në pritje të pagesës',
        'ending' => 'Mbarojnë së shpejti',
        'ended' => 'Të mbaruara (për vazhdim)',
        'active' => 'Aktive',
        'cancelled' => 'Anuluara',
    ];

    /** "Ending soon" = last day within this many days. */
    private const ENDING_SOON_DAYS = 7;

    public function index(Request $request): View
    {
        $filter = array_key_exists($request->query('filter'), self::FILTERS) ? $request->query('filter') : 'pending';

        $counts = collect(self::FILTERS)->map(
            fn ($label, $key) => $this->filtered(Membership::query(), $key, Carbon::today())->count()
        );

        $memberships = $this->filtered(Membership::query(), $filter, Carbon::today())
            ->with(['client', 'timeSlot.package', 'timeSlot.instructor', 'paidBy', 'createdBy', 'cancelledBy'])
            ->orderBy('ends_on')
            ->get();

        return view('admin.memberships.index', [
            'filter' => $filter,
            'filters' => self::FILTERS,
            'counts' => $counts,
            'memberships' => $memberships,
            'slots' => TimeSlot::query()
                ->with(['package', 'instructor'])
                ->where('is_active', true)
                ->whereHas('package', fn ($q) => $q->where('is_monthly', true)->where('is_active', true))
                ->orderBy('package_id')
                ->orderBy('starts_at')
                ->get(),
        ]);
    }

    public function store(StoreAdminMembershipRequest $request, BookingService $bookings): RedirectResponse
    {
        try {
            $membership = $bookings->reserveMonthly(
                TimeSlot::findOrFail($request->validated('time_slot_id')),
                $request->clientData(),
                Carbon::createFromFormat('!Y-m-d', $request->validated('starts_on')),
                by: $request->user(),
                paid: $request->boolean('paid'),
            );
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', "Pako mujore u shtua për {$membership->client->fullName()}.");
    }

    public function markPaid(Request $request, Membership $membership): RedirectResponse
    {
        try {
            $membership->markPaid($request->user());
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', "Pagesa e {$membership->client->fullName()} u konfirmua.");
    }

    public function renew(Request $request, Membership $membership, BookingService $bookings): RedirectResponse
    {
        try {
            $next = $bookings->renew($membership, $request->user(), paid: $request->boolean('paid'));
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', sprintf(
            'Pako e %s u vazhdua: %s – %s.',
            $membership->client->fullName(),
            $next->starts_on->translatedFormat('j M'),
            $next->ends_on->translatedFormat('j M Y'),
        ));
    }

    public function cancel(Request $request, Membership $membership): RedirectResponse
    {
        try {
            $membership->cancel(by: $request->user());
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', "Pako e {$membership->client->fullName()} u anulua.");
    }

    /**
     * Permanently remove a cancelled monthly package (to keep the lists tidy).
     */
    public function destroy(Membership $membership): RedirectResponse
    {
        if ($membership->status !== MembershipStatus::Cancelled) {
            return back()->withErrors(['booking' => 'Vetëm pakot e anuluara mund të fshihen. Anulojeni së pari.']);
        }

        $name = $membership->client->fullName();
        $membership->delete();

        return back()->with('status', "Pako e anuluar e {$name} u fshi.");
    }

    /**
     * @param  Builder<Membership>  $query
     * @return Builder<Membership>
     */
    private function filtered(Builder $query, string $filter, Carbon $today): Builder
    {
        $holding = MembershipStatus::holdingSpot();

        return match ($filter) {
            'pending' => $query->where('status', MembershipStatus::Pending)->whereDate('ends_on', '>=', $today),
            'active' => $query->where('status', MembershipStatus::Active)->whereDate('ends_on', '>=', $today),
            'ending' => $query->whereIn('status', $holding)
                ->whereDate('ends_on', '>=', $today)
                ->whereDate('ends_on', '<=', $today->copy()->addDays(self::ENDING_SOON_DAYS)),
            // Ended in the last 30 days and not yet continued.
            'ended' => $query->whereIn('status', $holding)
                ->whereDate('ends_on', '<', $today)
                ->whereDate('ends_on', '>=', $today->copy()->subDays(30))
                ->whereNotExists(fn ($q) => $q->selectRaw(1)
                    ->from('memberships as next')
                    ->whereColumn('next.client_id', 'memberships.client_id')
                    ->whereColumn('next.time_slot_id', 'memberships.time_slot_id')
                    ->whereColumn('next.starts_on', '>', 'memberships.ends_on')
                    ->whereIn('next.status', array_map(fn ($s) => $s->value, $holding))),
            'cancelled' => $query->where('status', MembershipStatus::Cancelled)->whereDate('ends_on', '>=', $today->copy()->subDays(30)),
        };
    }
}
