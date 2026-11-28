@if (config('app.env') === 'production')
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-5403N4RJ33"></script>
    <script>
        window.dataLayer = window.dataLayer || [];

        function gtag() {
            dataLayer.push(arguments);
        }

        gtag('js', new Date());

        gtag('config', 'G-5403N4RJ33', {
            send_page_view: false,
            allow_google_signals: false,
            allow_ad_personalization_signals: false
        });

        gtag('event', 'page_view', {
            page_title: 'ClinicOS - Halaman Publik',
            page_location: window.location.origin + window.location.pathname,
            page_path: window.location.pathname
        });
    </script>
@endif
