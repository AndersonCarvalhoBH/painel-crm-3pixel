        </main>
    </div>

    <!-- Script Global de Ajuda (Formatadores) - Matches admin.php -->
    <script>
        function formatMoney(value) {
            return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
        }
        
        function formatShortDate(dateStr) {
            if (!dateStr) return '';
            const d = new Date(dateStr);
            return d.getDate().toString().padStart(2, '0') + '/' + (d.getMonth() + 1).toString().padStart(2, '0');
        }

        function escapeHtml(text) {
            if (!text) return text;
            return text
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        // Poor man's cron: process email and background queues automatically
        setTimeout(() => {
            fetch('cron_email_queue.php').catch(() => {});
        }, 5000); // 5s after load
        
        setInterval(() => {
            fetch('cron_email_queue.php').catch(() => {});
        }, 60000); // Every minute while panel is open
    </script>
</body>
</html>
