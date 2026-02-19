            </div>
        </main>
    </div>

    <script src="../assets/js/main.js"></script>
    <script>
        // Mobile sidebar toggle
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.querySelector('.admin-wrapper').classList.toggle('sidebar-open');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const wrapper = document.querySelector('.admin-wrapper');
            const sidebar = document.querySelector('.admin-sidebar');
            const toggle = document.getElementById('sidebarToggle');
            
            if (window.innerWidth <= 768 && wrapper.classList.contains('sidebar-open')) {
                if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
                    wrapper.classList.remove('sidebar-open');
                }
            }
        });
    </script>
</body>
</html>

