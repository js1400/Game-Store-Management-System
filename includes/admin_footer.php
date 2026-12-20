        </div>
    </div>
</div>
<div class="toast-wrap" id="toasts" aria-live="polite"></div>
<script>
window.GS = {
    base: <?= json_encode(BASE_URL) ?>,
    csrf: <?= json_encode(csrf_token()) ?>,
    loggedIn: true,
    maxQty: <?= (int)MAX_QTY ?>,
    placeholder: <?= json_encode(asset('images/placeholder.svg')) ?>
};
</script>
<script src="<?= e(asset('js/jquery.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
