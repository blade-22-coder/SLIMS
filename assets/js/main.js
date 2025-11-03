// SLIMS - Main JavaScript File
// Busitema University - Science Laboratory Inventory Management System

$(document).ready(function() {
    // Initialize DataTables
    if ($('.data-table').length) {
        $('.data-table').DataTable({
            "pageLength": 10,
            "ordering": true,
            "searching": true,
            "responsive": true,
            "language": {
                "search": "Search:",
                "lengthMenu": "Show _MENU_ entries",
                "info": "Showing _START_ to _END_ of _TOTAL_ entries",
                "paginate": {
                    "first": "First",
                    "last": "Last",
                    "next": "Next",
                    "previous": "Previous"
                }
            }
        });
    }
    
    // Confirm delete actions
    $('.delete-btn').on('click', function(e) {
        if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
            e.preventDefault();
        }
    });
    
    // Confirm approve/reject actions
    $('.approve-btn').on('click', function(e) {
        if (!confirm('Are you sure you want to approve this request?')) {
            e.preventDefault();
        }
    });
    
    $('.reject-btn').on('click', function(e) {
        if (!confirm('Are you sure you want to reject this request?')) {
            e.preventDefault();
        }
    });
    
    // Auto-hide alerts after 5 seconds
    $('.alert').not('.alert-permanent').delay(5000).fadeOut('slow');
    
    // Form validation
    $('form[data-validate="true"]').on('submit', function(e) {
        var isValid = true;
        
        $(this).find('input[required], select[required], textarea[required]').each(function() {
            if ($(this).val() === '') {
                isValid = false;
                $(this).addClass('is-invalid');
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields.');
        }
    });
    
    // Remove validation error on input
    $('input, select, textarea').on('input change', function() {
        $(this).removeClass('is-invalid');
    });
    
    // Image preview
    $('#item_image, #profile_image').on('change', function() {
        var file = this.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#image_preview').html('<img src="' + e.target.result + '" class="img-thumbnail mt-2" style="max-width: 200px;">');
            }
            reader.readAsDataURL(file);
        }
    });
    
    // Quantity calculator for requests
    $('#calculate_total').on('click', function() {
        var total = 0;
        $('.quantity-input').each(function() {
            var qty = parseInt($(this).val()) || 0;
            total += qty;
        });
        $('#total_quantity').text(total);
    });
    
    // Dynamic form rows (for request items)
    var itemRowIndex = 1;
    $('#add_item_row').on('click', function() {
        itemRowIndex++;
        var newRow = `
            <tr class="item-row">
                <td>
                    <select name="item_id[]" class="form-select form-select-sm" required>
                        <option value="">Select Item</option>
                        ${$('#item_template option').clone().html()}
                    </select>
                </td>
                <td>
                    <input type="number" name="quantity[]" class="form-control form-control-sm quantity-input" 
                           min="1" required>
                </td>
                <td>
                    <input type="text" name="remarks[]" class="form-control form-control-sm">
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger remove-row">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        $('#items_table tbody').append(newRow);
    });
    
    // Remove dynamic row
    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
    });
    
    // Print functionality
    $('.print-btn').on('click', function() {
        window.print();
    });
    
    // Export to CSV
    $('.export-csv-btn').on('click', function() {
        var table = $(this).data('table');
        exportTableToCSV(table, 'export.csv');
    });
    
    // Mark notification as read
    $('.notification-item').on('click', function() {
        var notifId = $(this).data('id');
        $.post('notifications/mark_read.php', { id: notifId });
    });
    
    // Real-time search
    $('#quick_search').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $('.searchable-table tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });
    
    // Tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    // Check stock level and show warning
    $('.stock-quantity').each(function() {
        var quantity = parseInt($(this).text());
        var minQuantity = parseInt($(this).data('min'));
        
        if (quantity <= minQuantity) {
            $(this).addClass('text-danger fw-bold');
            $(this).append(' <i class="fas fa-exclamation-triangle"></i>');
        } else if (quantity <= minQuantity * 1.5) {
            $(this).addClass('text-warning fw-bold');
        }
    });
    
    // Session timeout warning
    var sessionTimeout = 3600000; // 1 hour in milliseconds
    var warningTime = sessionTimeout - 300000; // 5 minutes before timeout
    
    setTimeout(function() {
        if (confirm('Your session will expire in 5 minutes. Do you want to continue?')) {
            // Refresh session
            $.get('refresh_session.php');
        }
    }, warningTime);
});

// Export table to CSV function
function exportTableToCSV(tableId, filename) {
    var csv = [];
    var rows = document.querySelectorAll('#' + tableId + ' tr');
    
    for (var i = 0; i < rows.length; i++) {
        var row = [], cols = rows[i].querySelectorAll('td, th');
        
        for (var j = 0; j < cols.length; j++) {
            row.push(cols[j].innerText);
        }
        
        csv.push(row.join(','));
    }
    
    downloadCSV(csv.join('\n'), filename);
}

function downloadCSV(csv, filename) {
    var csvFile;
    var downloadLink;
    
    csvFile = new Blob([csv], {type: 'text/csv'});
    downloadLink = document.createElement('a');
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
}

// Format number with commas
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

// Show loading spinner
function showLoading() {
    $('body').append('<div class="spinner-overlay"><div class="spinner-border text-light" role="status"><span class="visually-hidden">Loading...</span></div></div>');
}

function hideLoading() {
    $('.spinner-overlay').remove();
}

// AJAX form submission
function submitFormAjax(formId, successCallback) {
    $('#' + formId).on('submit', function(e) {
        e.preventDefault();
        showLoading();
        
        $.ajax({
            url: $(this).attr('action'),
            type: $(this).attr('method'),
            data: new FormData(this),
            processData: false,
            contentType: false,
            success: function(response) {
                hideLoading();
                if (successCallback) {
                    successCallback(response);
                }
            },
            error: function() {
                hideLoading();
                alert('An error occurred. Please try again.');
            }
        });
    });
}
