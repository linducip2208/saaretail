<script nonce="{{ csp_nonce() }}" src="{{ asset('app-assets/js/safe-ui.js') }}?v={{ @filemtime(public_path('app-assets/js/safe-ui.js')) ?: '1' }}"></script>
