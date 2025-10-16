</main> </div> </div> 

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('sidebar-toggle-btn');
    const sidebar = document.getElementById('sidebar-nav');
    const appContainer = document.getElementById('app-container');

    // إنشاء وإضافة الخلفية المعتمة
    const backdrop = document.createElement('div');
    backdrop.className = 'backdrop';
    appContainer.appendChild(backdrop);

    function toggleSidebar() {
        document.body.classList.toggle('sidebar-open');
        sidebar.classList.toggle('open');
    }

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', toggleSidebar);
        backdrop.addEventListener('click', toggleSidebar);
    }
});
</script>


</body>
</html>