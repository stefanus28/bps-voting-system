feather.replace();
function previewImage(input) {
const preview = document.getElementById('preview');
const previewDiv = document.getElementById('imagePreview');

if (input.files && input.files[0]) {
    const reader = new FileReader();
    
    reader.onload = function(e) {
        preview.src = e.target.result;
        previewDiv.style.display = 'block';
    }
    
    reader.readAsDataURL(input.files[0]);
} else {
    preview.src = '#';
    previewDiv.style.display = 'none';
}
}                          
function openEditModal(userId, username) {
    document.getElementById('edit_user_id').value = userId;
    document.getElementById('new_username').value = username;
    document.getElementById('new_password').value = ''; // Clear password field
    $('#editModal').modal('show');
}
function confirmApproveAll() {
$('#approveAllModal').modal('show');
}
function confirmDisapproveAll() {
$('#disapproveAllModal').modal('show');
}

function disapproveAll() {
$('#disapproveAllModal').modal('hide');
submitForm('disapprove_all', '');
}
function approveAll() {
$('#approveAllModal').modal('hide');
submitForm('approve_all', '');
}
function confirmDelete(userId) {
// Create and show a Bootstrap modal for confirmation
const modalHtml = `
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" role="dialog" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteConfirmModalLabel">Konfirmasi Penghapusan</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Apakah anda yakin menghapus user ini?</p>
                    <p class="text-danger">Hal ini akan menghapus voting yang dilakukan user terkait</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" onclick="proceedWithDelete(${userId})">Hapus</button>
                </div>
            </div>
        </div>
    </div>
`;

// Remove existing modal if any
const existingModal = document.getElementById('deleteConfirmModal');
if (existingModal) {
    existingModal.remove();
}

// Add the modal to the document
document.body.insertAdjacentHTML('beforeend', modalHtml);

// Show the modal
$('#deleteConfirmModal').modal('show');
}

function proceedWithDelete(userId) {
$('#deleteConfirmModal').modal('hide');
submitForm('delete', userId);
}

function toggleApproval(userId, currentStatus, button) {
var action = currentStatus === 'active' ? 'disapprove' : 'approve';
if (confirm('Are you sure you want to ' + action + ' this user?')) {
    submitForm(action, userId);
    
    // Update button text and class
    if (action === 'approve') {
        button.textContent = 'Disapprove';
        button.classList.remove('btn-success');
        button.classList.add('btn-warning');
    } else {
        button.textContent = 'Approve';
        button.classList.remove('btn-warning');
        button.classList.add('btn-success');
    }
}
}

function submitForm(action, userId) {
    var form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = '<input name="action" value="' + action + '"><input name="user_id" value="' + userId + '">';
    document.body.append(form);
    form.submit();
}

// Modify the edit form submission
document.getElementById('editForm').onsubmit = function(e) {
    e.preventDefault();
    var userId = document.getElementById('edit_user_id').value;
    var newUsername = document.getElementById('new_username').value;
    var newPassword = document.getElementById('new_password').value;
    var newJabatan = document.getElementById('new_jabatan').value;
    var newQuote = document.getElementById('new_quote').value;
    
    var form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = '<input name="action" value="edit">' +
                    '<input name="user_id" value="' + userId + '">' +
                    '<input name="new_username" value="' + newUsername + '">' +
                    '<input name="new_password" value="' + newPassword + '">' +
                    '<input name="new_jabatan" value="' + newJabatan + '">' +
                    '<input name="new_quote" value="' + newQuote + '">';
    document.body.append(form);
    form.submit();
};


// Search Function
function searchTable() {
    var input, filter, table, tr, td, i, txtValue;
    input = document.getElementById("searchInput");
    filter = input.value.toUpperCase();
    table = document.getElementById("userTable");
    tr = table.getElementsByTagName("tr");

    for (i = 1; i < tr.length; i++) {
        td = tr[i].getElementsByTagName("td")[1];
        if (td) {
            txtValue = td.textContent || td.innerText;
            tr[i].style.display = txtValue.toUpperCase().indexOf(filter) > -1 ? "" : "none";
        }
    }
}