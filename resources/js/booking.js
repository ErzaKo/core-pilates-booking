/**
 * Public booking flow: 1) package → 2) class → 3) details.
 * Data comes from HomeController as JSON (see resources/views/home.blade.php).
 */
export default (data) => ({
    packages: data.packages,
    days: data.days,
    monthly: data.monthly,
    urls: data.urls,

    packageId: null,
    date: null,
    slot: null,

    init() {
        // Restore the choice after a failed submit (validation error, class full...).
        const old = data.old;

        if (old.package && this.packages.some((p) => p.id === old.package)) {
            this.packageId = old.package;
            this.date = old.date && this.days.some((d) => d.date === old.date) ? old.date : this.firstOpenDay();
            this.slot = this.classes.some((c) => c.slot === old.slot) ? old.slot : null;
        }
    },

    get pkg() {
        return this.packages.find((p) => p.id === this.packageId) ?? null;
    },

    get isMonthly() {
        return this.pkg?.monthly ?? false;
    },

    get day() {
        return this.days.find((d) => d.date === this.date) ?? null;
    },

    /** Classes for the current step-2 view (a day, or the monthly group). */
    get classes() {
        if (!this.pkg) return [];
        if (this.isMonthly) return this.monthly[this.packageId]?.classes ?? [];
        return this.day?.classes ?? [];
    },

    get chosen() {
        return this.classes.find((c) => c.slot === this.slot) ?? null;
    },

    get action() {
        return this.isMonthly ? this.urls.monthly : this.urls.single;
    },

    firstOpenDay() {
        return (this.days.find((d) => d.classes.length > 0) ?? this.days[0])?.date ?? null;
    },

    choosePackage(id) {
        if (this.packageId === id) return;
        this.packageId = id;
        this.slot = null;
        this.date = this.firstOpenDay();
        this.scrollTo('step-time');
    },

    chooseDay(date) {
        this.date = date;
        this.slot = null;
    },

    chooseClass(slot) {
        this.slot = slot;
        this.scrollTo('step-details');
    },

    spotsLabel(free) {
        if (free === 1) return 'Vetëm 1 vend i lirë';
        if (free <= 2) return `Vetëm ${free} vende të lira`;
        return `${free} vende të lira`;
    },

    initials(name) {
        return (name ?? '')
            .split(' ')
            .map((part) => part[0])
            .join('')
            .slice(0, 2);
    },

    scrollTo(id) {
        this.$nextTick(() => {
            document.getElementById(id)?.scrollIntoView({ block: 'start' });
        });
    },
});
