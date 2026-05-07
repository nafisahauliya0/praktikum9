    </div> <!-- End container -->

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> CRUD with AJAX - Built with CodeIgniter 3</p>
        </div>
    </footer>

    <!-- Create/Edit Modal -->
    <div id="formModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Create New Record</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div id="loading" class="alert alert-info" style="display:none;">
                    Processing...
                </div>
                <form id="crudForm" enctype="multipart/form-data">
                    <input type="hidden" id="recordId" name="recordId">
                    
                    <div class="form-group">
                        <label for="title">Title <span style="color: red;">*</span></label>
                        <input type="text" name="title" id="title" placeholder="Enter title" required>
                    </div>

                    <div class="form-group">
                        <label for="author">Author <span style="color: red;">*</span></label>
                        <input type="text" name="author" id="author" placeholder="Enter author name" required>
                    </div>

                    <div class="form-group">
                        <label for="article">Article <span style="color: red;">*</span></label>
                        <textarea name="article" id="article" placeholder="Write your content here..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="image">Image</label>
                        <div id="currentImageContainer" style="display: none; margin-bottom: 10px;">
                            <p style="font-size: 12px; margin-bottom: 5px;">Current Image:</p>
                            <img id="currentImage" src="" alt="Current image" style="max-width: 200px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                        </div>
                        <input type="file" name="image" id="image" accept="image/jpeg,image/jpg,image/png">
                        <small>Allowed formats: JPG, JPEG, PNG. Max size: 2MB</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="button" class="btn btn-success" onclick="submitForm()">Save</button>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    <div id="detailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="detailTitle">Record Details</h2>
                <span class="close" onclick="closeDetailModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div id="detailLoading" style="text-align: center; padding: 20px;">
                    <p>Loading...</p>
                </div>
                <div id="detailContent" style="display: none;">
                    <div id="detailData"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-warning" onclick="editFromDetail()">Edit</button>
                <button type="button" class="btn btn-danger" onclick="deleteFromDetail()">Delete</button>
                <button type="button" class="btn btn-secondary" onclick="closeDetailModal()">Close</button>
            </div>
        </div>
    </div>

    <script>
        const baseUrl = '<?php echo base_url(); ?>';
        let isEditing = false;
        let currentRecordId = null;

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadRecords();
        });

        // Load all records
        function loadRecords() {
            const url = baseUrl + 'crudjs/get_all';
            
            fetch(url, {
                method: 'GET',
                headers: { 'Content-Type': 'application/json' }
            })
            .then(response => {
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    renderTable(data.data);
                } else {
                    showError(data.message || 'Failed to load records');
                }
            })
            .catch(error => {
                showError('Failed to load records: ' + error.message);
            });
        }

        // Render table
        function renderTable(records) {
            const tbody = document.getElementById('postsTableBody');
            if (!tbody) return;
            tbody.innerHTML = '';

            if (records.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 40px;">No records found.</td></tr>';
                return;
            }

            records.forEach(record => {
                const row = document.createElement('tr');
                const imageHtml = record.image_url ? `<img src="${record.image_url}" alt="${record.title}" class="post-image">` : '<span style="color: #999;">No image</span>';
                const articlePreview = record.article.substring(0, 50) + (record.article.length > 50 ? '...' : '');

                row.innerHTML = `
                    <td>${record.id}</td>
                    <td>${imageHtml}</td>
                    <td><strong>${escapeHtml(record.title)}</strong></td>
                    <td>${escapeHtml(record.author)}</td>
                    <td><div class="article-preview">${escapeHtml(articlePreview)}</div></td>
                    <td>
                        <div class="actions">
                            <button type="button" class="btn btn-primary" style="padding: 5px 10px;" onclick="viewRecord(${record.id})">View</button>
                            <button type="button" class="btn btn-warning" style="padding: 5px 10px;" onclick="editRecord(${record.id})">Edit</button>
                            <button type="button" class="btn btn-danger" style="padding: 5px 10px;" onclick="deleteRecord(${record.id})">Delete</button>
                        </div>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        // Open create modal
        function openCreateModal() {
            isEditing = false;
            currentRecordId = null;
            document.getElementById('modalTitle').textContent = 'Create New Record';
            document.getElementById('crudForm').reset();
            document.getElementById('recordId').value = '';
            document.getElementById('currentImageContainer').style.display = 'none';
            document.getElementById('formModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('formModal').style.display = 'none';
        }

        // Edit record
        function editRecord(id) {
            isEditing = true;
            currentRecordId = id;
            document.getElementById('modalTitle').textContent = 'Edit Record';
            document.getElementById('recordId').value = id;

            fetch(baseUrl + 'crudjs/get_record/' + id)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    const record = data.data;
                    document.getElementById('title').value = record.title;
                    document.getElementById('author').value = record.author;
                    document.getElementById('article').value = record.article;
                    
                    if (record.image_url) {
                        document.getElementById('currentImage').src = record.image_url;
                        document.getElementById('currentImageContainer').style.display = 'block';
                    } else {
                        document.getElementById('currentImageContainer').style.display = 'none';
                    }
                    document.getElementById('formModal').style.display = 'block';
                }
            });
        }

        // Submit form
        function submitForm() {
            const form = document.getElementById('crudForm');
            const formData = new FormData(form);
            const url = isEditing ? baseUrl + 'crudjs/update/' + currentRecordId : baseUrl + 'crudjs/store';

            document.getElementById('loading').style.display = 'block';

            fetch(url, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('loading').style.display = 'none';
                if (data.status === 'success') {
                    showSuccess(data.message);
                    closeModal();
                    loadRecords();
                } else {
                    showError(data.message || 'Operation failed');
                }
            })
            .catch(error => {
                document.getElementById('loading').style.display = 'none';
                showError('An error occurred: ' + error.message);
            });
        }

        // View record detail
        function viewRecord(id) {
            currentRecordId = id;
            document.getElementById('detailModal').style.display = 'block';
            document.getElementById('detailLoading').style.display = 'block';
            document.getElementById('detailContent').style.display = 'none';

            fetch(baseUrl + 'crudjs/get_record/' + id)
            .then(response => response.json())
            .then(data => {
                document.getElementById('detailLoading').style.display = 'none';
                if (data.status === 'success') {
                    const record = data.data;
                    let html = `
                        <h3>${escapeHtml(record.title)}</h3>
                        <p><strong>Author:</strong> ${escapeHtml(record.author)}</p>
                        <p><strong>Date:</strong> ${record.created_at}</p>
                        <hr style="margin: 10px 0;">
                        ${record.image_url ? `<img src="${record.image_url}" style="max-width: 100%; border-radius: 8px; margin-bottom: 15px;">` : ''}
                        <div style="white-space: pre-wrap;">${escapeHtml(record.article)}</div>
                    `;
                    document.getElementById('detailData').innerHTML = html;
                    document.getElementById('detailContent').style.display = 'block';
                }
            });
        }

        function closeDetailModal() {
            document.getElementById('detailModal').style.display = 'none';
        }

        function editFromDetail() {
            closeDetailModal();
            editRecord(currentRecordId);
        }

        function deleteRecord(id) {
            if (confirm('Are you sure you want to delete this record?')) {
                fetch(baseUrl + 'crudjs/delete/' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        showSuccess(data.message);
                        loadRecords();
                    } else {
                        showError(data.message || 'Delete failed');
                    }
                });
            }
        }

        function deleteFromDetail() {
            if (currentRecordId) {
                deleteRecord(currentRecordId);
                closeDetailModal();
            }
        }

        // Helpers
        function showSuccess(msg) {
            const el = document.getElementById('successAlert');
            el.textContent = '✓ ' + msg;
            el.classList.add('show');
            setTimeout(() => el.classList.remove('show'), 3000);
        }

        function showError(msg) {
            const el = document.getElementById('errorAlert');
            el.textContent = '✗ ' + msg;
            el.classList.add('show');
            setTimeout(() => el.classList.remove('show'), 5000);
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Close modals on click outside
        window.onclick = function(event) {
            if (event.target == document.getElementById('formModal')) closeModal();
            if (event.target == document.getElementById('detailModal')) closeDetailModal();
        }
    </script>
</body>
</html>
