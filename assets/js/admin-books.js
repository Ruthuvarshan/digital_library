// Admin Book Operations for Digital Library

document.addEventListener('DOMContentLoaded', function() {
    // Image preview functionality
    function previewImage(input) {
        const preview = document.getElementById('imagePreview');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    // Make previewImage function global
    window.previewImage = previewImage;    // Handle add book form submission
    const submitBookBtn = document.getElementById('submitBookBtn');
    const addBookForm = document.getElementById('addBookForm');
    
    if (submitBookBtn && addBookForm) {
        submitBookBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const alertContainer = document.getElementById('addBookAlert');
            
            // Disable submit button and show loading state
            submitBookBtn.disabled = true;
            submitBookBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Adding...';
            // Create FormData object from form
            const formData = new FormData(addBookForm);
            
            // Send AJAX request
            fetch('process_add_book.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {                if (data.success) {
                    // Show success message as a toast or alert outside the modal
                    const successAlert = document.createElement('div');
                    successAlert.className = 'alert alert-success alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-4';
                    successAlert.style.zIndex = '9999';
                    successAlert.innerHTML = `
                        ${data.message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    `;
                    document.body.appendChild(successAlert);
                    
                    // Automatically remove the alert after 5 seconds
                    setTimeout(() => {
                        successAlert.remove();
                    }, 5000);
                    
                    // Reset form
                    addBookForm.reset();
                    document.getElementById('imagePreview').src = '../assets/images/default-book-cover.svg';
                    
                    // Add the new book to the table without refreshing
                    if (data.book) {
                        addBookToTable(data.book);
                    }
                    
                    // If no books message is shown, remove it
                    const noBooksRow = document.querySelector('.book-table tbody tr td.text-center');
                    if (noBooksRow && noBooksRow.parentElement && noBooksRow.parentElement.cells.length === 1) {
                        noBooksRow.parentElement.remove();
                    }
                    
                    // Close the modal
                    const addBookModal = bootstrap.Modal.getInstance(document.getElementById('addBookModal'));
                    addBookModal.hide();
                } else {
                    // Show error message
                    alertContainer.innerHTML = `
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            ${data.message}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    `;
                }
                  // Reset button state
                submitBookBtn.disabled = false;
                submitBookBtn.innerHTML = '<i class="fas fa-save me-1"></i> Add Book';
            })
            .catch(error => {
                console.error('Error:', error);
                alertContainer.innerHTML = `
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        An error occurred. Please try again.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                `;
                submitBookBtn.disabled = false;
                submitBookBtn.innerHTML = '<i class="fas fa-save me-1"></i> Add Book';
            });
        });
    }
    
    // Function to add a new book to the table
    function addBookToTable(book) {
        const tbody = document.querySelector('.book-table tbody');
        if (!tbody) return;
        
        const newRow = document.createElement('tr');
        
        // Format the HTML for the new row
        newRow.innerHTML = `
            <td>
                <img src="${book.cover_image ? '../' + book.cover_image : '../assets/images/default-book-cover.svg'}" 
                    alt="Cover" class="book-cover-thumbnail">
            </td>
            <td>${escapeHtml(book.title)}</td>
            <td>${escapeHtml(book.author)}</td>
            <td>${escapeHtml(book.category_name)}</td>
            <td>${escapeHtml(book.isbn)}</td>
            <td>${book.available_copies} / ${book.total_copies}</td>
            <td>
                ${book.status === 'available' && book.available_copies > 0 ? 
                    '<span class="status-badge status-available">Available</span>' : 
                    '<span class="status-badge status-unavailable">Unavailable</span>'}
            </td>
            <td>${formatDate(book.added_date)}</td>
            <td class="action-buttons">
                <a href="edit_book.php?id=${book.book_id}" class="btn btn-sm btn-outline-primary" title="Edit">
                    <i class="fas fa-edit"></i>
                </a>
                <a href="view_book.php?id=${book.book_id}" class="btn btn-sm btn-outline-info" title="View Details">
                    <i class="fas fa-eye"></i>
                </a>
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal${book.book_id}" title="Delete">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        
        // Create the delete modal for the new book
        const modalHTML = `
            <div class="modal fade" id="deleteModal${book.book_id}" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p>Are you sure you want to delete this book?</p>
                            <p><strong>${escapeHtml(book.title)}</strong> by ${escapeHtml(book.author)}</p>
                            <p class="text-danger"><small>This action cannot be undone.</small></p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <a href="delete_book.php?id=${book.book_id}" class="btn btn-danger">Delete</a>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Add the new row at the top of the table
        if (tbody.firstChild) {
            tbody.insertBefore(newRow, tbody.firstChild);
        } else {
            tbody.appendChild(newRow);
        }
        
        // Add the modal to the document
        document.body.insertAdjacentHTML('beforeend', modalHTML);
    }
    
    // Helper function to escape HTML
    function escapeHtml(unsafe) {
        if (!unsafe) return '';
        return unsafe
            .toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
    
    // Helper function to format date
    function formatDate(dateString) {
        const date = new Date(dateString);
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
    }
});
