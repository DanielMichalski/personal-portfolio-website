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

// YouTube draws a large play button whenever its player is not playing, and it cannot be styled from outside.
// The video is therefore shown only while it really plays; otherwise the still image behind it stays visible.
(function () {
    const home = document.getElementById('home');
    const video = document.getElementById('video');
    let playingSince = 0;

    setInterval(function () {
        const player = video.player;
        const state = player && player.getPlayerState ? player.getPlayerState() : -1;
        // canTrigger: the plugin has finished its own play/pause start sequence. State 3 is buffering.
        if (video.canTrigger && state === 1) {
            playingSince = playingSince || Date.now();
        } else if (state !== 3) {
            playingSince = 0;
        }
        // The short wait lets the button disappear before the video is revealed.
        home.classList.toggle('video-playing', playingSince > 0 && Date.now() - playingSince >= 600);
    }, 100);
}());
