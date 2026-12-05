    </div><!-- /.content-wrapper -->
</div><!-- /.main-content or .user-main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
<!-- User top-nav mobile toggle -->
<script>
(function(){
    var toggler = document.getElementById('userNavToggler');
    var links   = document.getElementById('userNavLinks');
    if (toggler && links) {
        toggler.addEventListener('click', function(){
            links.classList.toggle('open');
        });
    }
})();
</script>
</body>
</html>
