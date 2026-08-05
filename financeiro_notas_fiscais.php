document.addEventListener('DOMContentLoaded', function() {
    gerarBotoesMeses(document.getElementById('filtroAno').value);
    carregarNotas();
});
</script>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>
