// Simple file upload feedback
    document.querySelector('.file-upload-input').addEventListener('change', function(e) {
      const fileName = e.target.files[0]?.name || 'Ganti Foto Profil';
      document.querySelector('.file-upload-label').innerHTML = 
        `<i class="fas fa-camera me-2"></i> ${fileName}`;
    });
    
    // Show password strength (optional enhancement)
    document.querySelector('input[name="password"]').addEventListener('input', function(e) {
      // You could add password strength indicator here
    });