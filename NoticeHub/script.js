// Content Type Selection
document.querySelectorAll('.content-type-option').forEach(option => {
    option.addEventListener('click', function() {
        // Remove selected class from all options
        document.querySelectorAll('.content-type-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        
        // Add selected class to clicked option
        this.classList.add('selected');
        
        // Hide all content fields
        document.querySelectorAll('.content-field').forEach(field => {
            field.style.display = 'none';
        });
        
        // Show selected content field
        const contentType = this.dataset.type;
        document.getElementById(contentType + 'Content').style.display = 'block';
    });
});

// File Upload Handlers
function setupFileUpload(uploadId, fileInputId, infoId, previewId = null) {
    const uploadArea = document.getElementById(uploadId);
    const fileInput = document.getElementById(fileInputId);
    const fileInfo = document.getElementById(infoId);
    
    uploadArea.addEventListener('click', () => fileInput.click());
    
    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.classList.add('dragover');
    });
    
    uploadArea.addEventListener('dragleave', () => {
        uploadArea.classList.remove('dragover');
    });
    
    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            handleFileSelect(files[0], fileInfo, previewId);
        }
    });
    
    fileInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            handleFileSelect(e.target.files[0], fileInfo, previewId);
        }
    });
}

function handleFileSelect(file, fileInfo, previewId) {
    const fileName = file.name;
    fileInfo.querySelector('span').textContent = fileName;
    fileInfo.classList.add('show');
    
    // Handle image preview
    if (previewId && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
            document.getElementById(previewId).src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
}

// Initialize file uploads
setupFileUpload('imageUpload', 'imageFile', 'imageInfo', 'imagePreview');
setupFileUpload('pdfUpload', 'pdfFile', 'pdfInfo');

// Quick Actions
function quickAction(type) {
    const typeNames = {
        'news': 'News',
        'memo': 'Memo', 
        'announcement': 'Announcement'
    };
    
    document.getElementById('postType').value = type;
    document.querySelector('.content-type-option[data-type="text"]').click();
    
    // Focus on title field
    document.getElementById('postTitle').focus();
    
    // Show confirmation
    alert(`Ready to create a ${typeNames[type]} post!`);
}

// Form Submission
document.querySelector('.create-post-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = {
        title: document.getElementById('postTitle').value,
        type: document.getElementById('postType').value,
        contentType: document.querySelector('.content-type-option.selected')?.dataset.type
    };
    
    // Here you would typically send the data to your backend
    console.log('Post data:', formData);
    alert('Post published successfully!');
    this.reset();
    document.querySelectorAll('.file-info').forEach(info => {
        info.classList.remove('show');
    });
});

// Simulate admin user (remove this in production)
document.body.classList.add('user-admin');