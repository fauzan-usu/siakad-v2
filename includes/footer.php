<?php // includes/footer.php v2 ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSB() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('sb-overlay').classList.toggle('show');
}
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.alert.alert-dismissible').forEach(el => {
        setTimeout(() => { try { bootstrap.Alert.getOrCreateInstance(el).close(); } catch(e){} }, 5000);
    });
    // Auto-uppercase kode input
    document.querySelectorAll('.text-uppercase').forEach(el => {
        el.addEventListener('input', function(){ this.value = this.value.toUpperCase(); });
    });
});
</script>
<?php if (isset($extraJS)) echo $extraJS; ?>
</body>
</html>
