// reCAPTCHA is loaded only when the visitor starts using the form.
(function ($) {
    'use strict';

    const $form = $('#contact-form');
    const $message = $('#message');
    const $submit = $('#submit');
    const siteKey = $form.data('recaptcha-key');
    let recaptcha = null;

    function loadRecaptcha() {
        if (!recaptcha) {
            recaptcha = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://www.google.com/recaptcha/api.js?render=' + siteKey;
                script.onload = () => window.grecaptcha.ready(resolve);
                script.onerror = () => {
                    script.remove();
                    recaptcha = null; // allow another attempt
                    reject(new Error('Could not load reCAPTCHA'));
                };
                document.head.appendChild(script);
            });
        }
        return recaptcha;
    }

    // Server text is inserted with .text(), never as HTML.
    function showResult(ok, text) {
        $message.hide().empty();
        if (ok) {
            $('<div id="success_page">')
                .append($('<h3>').text('Email Sent Successfully.'), $('<p>').text(text))
                .appendTo($message);
        } else {
            $('<div class="error_message">').text(text).appendTo($message);
        }
        $message.slideDown('slow');
    }

    $form.on('focusin', () => loadRecaptcha().catch(() => {}));

    $form.on('submit', async (event) => {
        event.preventDefault();
        $submit.prop('disabled', true);
        $message.slideUp(750);

        try {
            await loadRecaptcha();
            const token = await window.grecaptcha.execute(siteKey, {action: 'contact'});
            const response = await fetch($form.attr('action'), {
                method: 'POST',
                body: new URLSearchParams({
                    name: $('#name').val(),
                    email: $('#email').val(),
                    subject: $('#mail-subject').val(),
                    message: $('#comments').val(),
                    hp_field: $('#hp_field').val(),
                    token: token,
                }),
            });
            const result = await response.json();
            showResult(result.ok, result.message);
            if (result.ok) {
                $form[0].reset();
                $form.slideUp('slow');
            }
        } catch (error) {
            showResult(false, 'Your message could not be sent. Please use email instead.');
        } finally {
            $submit.prop('disabled', false);
        }
    });
}(jQuery));
