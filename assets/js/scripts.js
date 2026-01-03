// Custom JavaScript for Digital Library

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Book search functionality
    const searchForm = document.getElementById('searchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const searchInput = document.getElementById('searchInput');
            if (searchInput.value.trim() === '') {
                e.preventDefault();
                alert('Please enter a search term');
            }
        });
    }

    // Form validation for contact form
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            if (!contactForm.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            contactForm.classList.add('was-validated');
        });
    }

    // Form validation for user registration
    const registrationForm = document.getElementById('registrationForm');
    if (registrationForm) {
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirmPassword');
        
        registrationForm.addEventListener('submit', function(e) {
            if (password.value !== confirmPassword.value) {
                e.preventDefault();
                alert('Passwords do not match!');
                confirmPassword.setCustomValidity('Passwords do not match!');
            } else {
                confirmPassword.setCustomValidity('');
            }
            
            if (!registrationForm.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            registrationForm.classList.add('was-validated');
        });

        // Clear custom validity when user types in confirm password field
        confirmPassword.addEventListener('input', function() {
            if (password.value === confirmPassword.value) {
                confirmPassword.setCustomValidity('');
            } else {
                confirmPassword.setCustomValidity('Passwords do not match!');
            }
        });
    }

    // Add date picker for admin forms if jQuery is available
    if (typeof jQuery !== 'undefined' && typeof $.fn.datepicker !== 'undefined') {
        $('.datepicker').datepicker({
            format: 'yyyy-mm-dd',
            autoclose: true
        });
    }

    // Dynamic due date calculation when borrowing books
    const borrowDurationSelect = document.getElementById('borrowDuration');
    const dueDateDisplay = document.getElementById('dueDateDisplay');
    if (borrowDurationSelect && dueDateDisplay) {
        borrowDurationSelect.addEventListener('change', function() {
            const days = parseInt(this.value);
            const dueDate = new Date();
            dueDate.setDate(dueDate.getDate() + days);
            
            const formattedDate = dueDate.toISOString().split('T')[0];
            dueDateDisplay.textContent = formattedDate;
            document.getElementById('dueDate').value = formattedDate;
        });
        
        // Trigger change event to set initial value
        borrowDurationSelect.dispatchEvent(new Event('change'));
    }

    // Check if we're on the login page
    const loginTabs = document.getElementById('loginTabs');
    if (loginTabs) {
        // Get URL parameters to determine which tab to show
        const urlParams = new URLSearchParams(window.location.search);
        const activeTab = urlParams.get('tab');
        
        if (activeTab === 'admin') {
            // Activate the admin tab
            const adminTab = document.getElementById('admin-login-tab');
            const adminTabTrigger = new bootstrap.Tab(adminTab);
            adminTabTrigger.show();
        }
        
        // Add event listener for tab changes to update URL parameter
        const tabs = document.querySelectorAll('button[data-bs-toggle="tab"]');
        tabs.forEach(tab => {
            tab.addEventListener('shown.bs.tab', function(event) {
                const id = event.target.id;
                if (id === 'admin-login-tab') {
                    history.pushState(null, null, '?tab=admin');
                } else {
                    history.pushState(null, null, '?tab=user');
                }
            });
        });
    }
});
