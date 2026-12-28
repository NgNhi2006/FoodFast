(() => {
    const video = document.getElementById('sunrise-video');
    const toggle = document.querySelector('.sunrise-toggle');
    if (!video || !toggle) return;

    let wantsPlayback = true;
    let inView = true;
    let starting = false;

    function updateButton() {
        toggle.classList.toggle('is-playing', !video.paused);
        toggle.setAttribute('aria-label', video.paused ? 'Phát video' : 'Tạm dừng video');
    }

    function showPoster() {
        if (!video.isConnected) return;
        const poster = new Image();
        poster.src = video.poster;
        poster.alt = 'Mặt trời cookie trên đồi bánh Bếp Sớm';
        video.replaceWith(poster);
        toggle.hidden = true;
    }

    function syncPlayback() {
        if (!video.isConnected) return;
        if (!wantsPlayback || !inView || document.hidden) {
            video.pause();
        } else if (video.paused && !starting) {
            starting = true;
            video.play().catch(error => {
                // Low Power Mode may require an explicit tap to start playback.
                if (error.name === 'NotSupportedError') showPoster();
                else updateButton();
            }).finally(() => {
                starting = false;
            });
        }
    }

    // Native autoplay may finish trying both files before this deferred script runs.
    if (video.error || video.networkState === video.NETWORK_NO_SOURCE) {
        showPoster();
        return;
    }
    video.muted = true;
    video.addEventListener('play', updateButton);
    video.addEventListener('pause', updateButton);
    video.addEventListener('canplay', syncPlayback);
    // WebKit can pause as it seeks back to the first frame of a native loop.
    video.addEventListener('seeked', () => {
        if (video.currentTime < 0.25) syncPlayback();
    });
    video.addEventListener('error', showPoster);
    // When all <source> candidates fail, the video itself may never emit error.
    video.querySelector('source:last-of-type').addEventListener('error', showPoster);
    toggle.addEventListener('click', () => {
        wantsPlayback = video.paused && !starting;
        syncPlayback();
    });
    updateButton();
    toggle.hidden = false;

    // Only the visitor can undo a manual pause, including after scrolling back.
    document.addEventListener('visibilitychange', syncPlayback);
    window.addEventListener('pageshow', syncPlayback);
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            inView = entry.isIntersecting;
            syncPlayback();
        }).observe(video);
    }
    syncPlayback();
})();
