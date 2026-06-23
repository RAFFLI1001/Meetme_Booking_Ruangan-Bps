 document.querySelector('.file-upload-input').addEventListener('change', function(e) {
      const fileName = e.target.files[0]?.name || 'Pilih File Gambar';
      document.querySelector('.file-upload-label').innerHTML = 
        `<i class="fas fa-cloud-upload-alt me-2"></i> ${fileName}`;
    });