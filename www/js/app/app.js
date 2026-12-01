/************************/
/*       INDEX          */
/*=======================
 *  01.  Menu           *
 *  02.  Scrollspy      *
 *  03.  Magnific Popup *
 *  04.  Owl Carousel   *
 *  05.  Loader         *
 *  06.  Back to top    *
 =======================*/

! function($) {
    "use strict";
    // Menu
    $(window).scroll(function() {
        var scroll = $(window).scrollTop();

        if (scroll >= 50) {
            $(".sticky").addClass("nav-sticky");
        } else {
            $(".sticky").removeClass("nav-sticky");
        }
    });

    $('.navbar-nav a, .mouse-down').on('click', function(event) {
        var $anchor = $(this);
        $('html, body').stop().animate({
            scrollTop: $($anchor.attr('href')).offset().top - 0
        }, 1500, 'easeInOutExpo');
        event.preventDefault();
    });
    
    // Close the mobile menu once a section has been chosen
    $('#navbarCollapse a[href^="#"]').on('click', function () {
        $('#navbarCollapse').collapse('hide');
    });

    // Earlier positions are folded away until asked for. Without JavaScript they stay visible.
    // This must run before the scrollspy, which measures section positions only once.
    var $earlier = $('#earlier-positions').prop('hidden', true);

    // Scrollspy
    function startScrollspy() {
        $(window).off('scroll.scrollspy');
        $(".navbar-nav").scrollspy({ offset: 70 });
    }
    startScrollspy();

    $('#earlier-toggle').prop('hidden', false).on('click', function () {
        var show = $earlier.prop('hidden');
        $earlier.prop('hidden', !show);
        $(this).attr('aria-expanded', String(show)).text(show ? 'Hide earlier positions' : 'Show earlier positions');
        // the page height has changed: measure the sections and the animated elements again
        startScrollspy();
        AOS.refresh();
    });
    
    // Magnific Popup
    $('.mfp-image').magnificPopup({
        type: 'image',
        closeOnContentClick: true,
        mainClass: 'mfp-fade',
        gallery: {
            enabled: true,
            navigateByImgClick: true,
            preload: [0, 1]
        }
    });

    // BACK TO TOP
    $(window).scroll(function(){
        if ($(this).scrollTop() > 100) {
            $('.back-to-top').fadeIn();
        } else {
            $('.back-to-top').fadeOut();
        }
    }); 

    $(".back-to-top").on("click", function() {
        $("html, body").animate({ scrollTop: 0 }, 2500);
        return false;
    });
    
    //Feather icon
    feather.replace()
}(jQuery)
