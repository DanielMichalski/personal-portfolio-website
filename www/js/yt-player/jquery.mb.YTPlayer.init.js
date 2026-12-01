// The plugin asks a YouTube API that no longer exists (gdata) for video details and, when that fails,
// waits 1.5 s before it creates the player. The details are not needed, so continue right away.
// Two further start delays are shortened directly in jquery.mb.YTPlayer.min.js.
jQuery.mbYTPlayer.getDataFromFeed = function (player) {
    // Deferred, because the plugin subscribes to YTPChanged just after this call.
    setTimeout(function () {
        if (!player.hasData) {
            player.hasData = true;
            jQuery(player).trigger('YTPChanged');
        }
    }, 0);
};

$(".player").mb_YTPlayer();

// YouTube draws a button in the middle of its player: while it is not playing, for a few seconds after playback
// starts and again after every loop. It cannot be styled or switched off from outside. Two measures hide it:
// the player is moved so that its middle lies behind the photo, and the video is shown only while it plays.
(function () {
    const VIDEO_RATIO = 16 / 9;
    const home = document.getElementById('home');
    const video = document.getElementById('video');
    const photo = home.querySelector('.title-heading img');
    let playingSince = 0;

    // Layout position inside the section. Unlike getBoundingClientRect(), it ignores animations and transforms.
    function middleOf(element) {
        let top = element.offsetHeight / 2;
        for (let node = element; node && node !== home; node = node.offsetParent) {
            top += node.offsetTop;
        }
        return top;
    }

    function placePlayerBehindPhoto() {
        const frame = home.querySelector('.mbYTP_wrapper iframe');
        if (!frame || !frame.offsetHeight || !photo.offsetHeight) {
            return;
        }
        const target = middleOf(photo);
        const shift = target - middleOf(frame);
        // The player is taller than the picture, with black bars that hold YouTube's title and logo. The picture
        // is enlarged as much as needed to still cover the whole section after the move.
        const pictureHeight = Math.min(frame.offsetHeight, frame.offsetWidth / VIDEO_RATIO);
        const pictureWidth = Math.min(frame.offsetWidth, frame.offsetHeight * VIDEO_RATIO);
        const heightNeeded = 2 * Math.max(target, home.offsetHeight - target) + 4;
        const scale = Math.max(1, heightNeeded / pictureHeight, home.offsetWidth / pictureWidth);
        const transform = 'translateY(' + shift.toFixed(1) + 'px) scale(' + scale.toFixed(3) + ')';
        if (frame.dataset.placement !== transform) {
            frame.dataset.placement = transform;
            frame.style.transform = transform;
        }
    }

    setInterval(function () {
        // Repeated, because the plugin creates the player late and resizes it with the window.
        placePlayerBehindPhoto();
        const player = video.player;
        const state = player && player.getPlayerState ? player.getPlayerState() : -1;
        // canTrigger: the plugin has finished its own play/pause start sequence. State 3 is buffering.
        if (video.canTrigger && state === 1) {
            playingSince = playingSince || Date.now();
        } else if (state !== 3) {
            playingSince = 0;
        }
        home.classList.toggle('video-playing', playingSince > 0 && Date.now() - playingSince >= 600);
    }, 100);
}());
