<script>
if (!window.matrixCopyShareUrl) {
    window.matrixCopyShareUrl = function (button) {
        var url = button.getAttribute('data-copy-url') || '';
        var announce = function () {
            var id = button.getAttribute('aria-describedby');
            var node = id ? document.getElementById(id) : null;
            if (node) {
                node.textContent = '';
                node.textContent = 'Link copied';
            }
        };
        var fallback = function () {
            var input = document.createElement('textarea');
            input.value = url;
            input.setAttribute('readonly', '');
            input.style.position = 'fixed';
            input.style.top = '0';
            input.style.left = '-9999px';
            document.body.appendChild(input);
            input.focus();
            input.select();
            try {
                document.execCommand('copy');
            } catch (error) {}
            document.body.removeChild(input);
            announce();
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(announce).catch(fallback);
            return;
        }

        fallback();
    };
}
</script>
