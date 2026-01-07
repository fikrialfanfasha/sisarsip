            </div>

            <!-- Footer -->
            <footer class="footer">
                <p>&copy; <?= date('Y') ?> <?= SCHOOL_NAME ?>. Sistem Pengarsipan Surat Digital.</p>
            </footer>
            </div>
            </div>

            <script src="<?= BASE_URL ?>assets/js/main.js"></script>
            <script>
                // Real-time clock
                function updateTime() {
                    const now = new Date();
                    const timeString = now.toLocaleTimeString('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit'
                    });
                    document.getElementById('currentTime').textContent = timeString;
                }
                updateTime();
                setInterval(updateTime, 1000);
            </script>
            </body>

            </html>