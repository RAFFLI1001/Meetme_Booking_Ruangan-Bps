
function previewImage(event) {
  const preview = document.getElementById('preview');
  if (event.target.files.length > 0) {
    preview.src = URL.createObjectURL(event.target.files[0]);
    preview.style.display = 'block';
  } else {
    preview.style.display = 'none';
  }
}

// Toggle sidebar on mobile
document.getElementById('sidebarToggle').addEventListener('click', function() {
  document.querySelector('.sidebar').classList.toggle('active');
});

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(event) {
  const sidebar = document.querySelector('.sidebar');
  const toggleBtn = document.getElementById('sidebarToggle');
  
  if (window.innerWidth < 992 && 
      sidebar.classList.contains('active') && 
      !sidebar.contains(event.target) && 
      event.target !== toggleBtn && 
      !toggleBtn.contains(event.target)) {
    sidebar.classList.remove('active');
  }
});

document.addEventListener("DOMContentLoaded", function() {
  var calendarEl = document.getElementById("calendar");
  var bookingModal = new bootstrap.Modal(document.getElementById('bookingModal'));
  var form = document.getElementById('bookingForm');

  var calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: "dayGridMonth",
    height: 600,
    locale: "id",
    selectable: true,
    editable: false,
    events: "get_events.php", // ambil data event dari server
    select: function(info) {
      form.reset();
      form.start.value = info.startStr + "T08:00";
      form.end.value = info.endStr + "T17:00";
      bookingModal.show();
    }
  });

  form.addEventListener("submit", function(e) {
    e.preventDefault();
    var formData = new FormData(form);
    fetch("save_event.php", { method: "POST", body: formData })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          bookingModal.hide();
          calendar.refetchEvents();
          alert("Booking berhasil disimpan!");
        } else {
          alert("Gagal menyimpan booking.");
        }
      });
  });

  calendar.render();
});


function previewImage(event){
  var reader = new FileReader();
  reader.onload = function(){
    document.getElementById('preview').src = reader.result;
    document.getElementById('preview').style.maxWidth = "200px";
    document.getElementById('preview').style.marginTop = "10px";
  }
  reader.readAsDataURL(event.target.files[0]);
}

// FullCalendar
document.addEventListener('DOMContentLoaded', function() {
  var calendarEl = document.getElementById('calendar');
  var filter = document.getElementById('filterRuangan');

  var calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    selectable: true,
    editable: false,
    headerToolbar: {
      left: 'prev,next today',
      center: 'title',
      right: 'dayGridMonth,timeGridWeek,timeGridDay'
    },
    events: {
      url: 'get_events.php',
      method: 'GET',
      extraParams: function() {
        return { ruangan_id: filter ? filter.value : "" };
      }
    },
    dateClick: function(info) {
      var modal = new bootstrap.Modal(document.getElementById('bookingModal'));
      modal.show();
      document.querySelector('#bookingForm [name=start]').value = info.dateStr + "T09:00";
      document.querySelector('#bookingForm [name=end]').value = info.dateStr + "T10:00";
    }
  });

  calendar.render();

  if(filter){
    filter.addEventListener('change', function() {
      calendar.refetchEvents();
    });
  }

  // Submit booking form
  document.getElementById('bookingForm').addEventListener('submit', function(e){
    e.preventDefault();
    var formData = new FormData(this);
    fetch('save_booking.php', {
      method: 'POST',
      body: formData
    }).then(res => res.json()).then(data => {
      if(data.success){
        alert("Booking berhasil ditambahkan!");
        calendar.refetchEvents();
        bootstrap.Modal.getInstance(document.getElementById('bookingModal')).hide();
        document.getElementById('bookingForm').reset();
      } else {
        alert("Gagal menambahkan booking: " + data.message);
      }
    }).catch(err => {
      console.error(err);
      alert("Terjadi kesalahan saat menyimpan booking.");
    });
  });
});

