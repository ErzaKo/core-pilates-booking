/**
 * Studio photos: opens a photo full screen, with arrows, keyboard and swipe.
 */
export default (photos) => ({
    photos,
    open: null,
    lastButton: null,
    touchX: null,

    show(index) {
        this.lastButton = document.activeElement;
        this.open = index;
        document.documentElement.classList.add('overflow-hidden');
        this.$nextTick(() => this.$refs.close?.focus());
    },

    close() {
        if (this.open === null) return;
        this.open = null;
        document.documentElement.classList.remove('overflow-hidden');
        this.lastButton?.focus();
    },

    next() {
        this.open = (this.open + 1) % this.photos.length;
    },

    prev() {
        this.open = (this.open - 1 + this.photos.length) % this.photos.length;
    },

    touchStart(event) {
        this.touchX = event.changedTouches[0].clientX;
    },

    touchEnd(event) {
        const distance = event.changedTouches[0].clientX - this.touchX;
        if (Math.abs(distance) > 40) {
            distance < 0 ? this.next() : this.prev();
        }
    },
});
