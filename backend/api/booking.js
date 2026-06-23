const express = require("express");
const mysql   = require("mysql2");

const router = express.Router();

// Koneksi ke database
const db = mysql.createConnection({
  host: "localhost",
  user: "root",
  password: "",
  database: "mywebsite"
});

db.connect((err) => {
  if (err) {
    console.error("❌ Koneksi database gagal:", err);
  } else {
    console.log("✅ Koneksi database berhasil (booking.js)!");
  }
});

// GET /api/booking -> ambil semua booking
router.get("/booking", (req, res) => {
  db.query("SELECT * FROM booking", (err, results) => {
    if (err) {
      console.error(err);
      return res.status(500).json({ message: "Gagal mengambil data booking" });
    }
    res.json(results);
  });
});

// POST /api/booking -> simpan booking baru
router.post("/booking", (req, res) => {
  const { user_id, ruangan_id, title, start, end } = req.body;

  if (!user_id || !ruangan_id || !start || !end) {
    return res.status(400).json({ message: "Data booking belum lengkap" });
  }

  // 1) Cek status ruangan dulu
  const sqlStatus = "SELECT status FROM produk WHERE id = ?";
  db.query(sqlStatus, [ruangan_id], (err, results) => {
    if (err) {
      console.error(err);
      return res.status(500).json({ message: "Gagal mengecek status ruangan" });
    }

    if (results.length > 0 && results[0].status === "Tidak Tersedia") {
      return res.status(403).json({
        message: "Ruangan sedang tidak tersedia!"
      });
    }

    // 2) Kalau status OK, cek bentrok jadwal (overlap)
    const sqlCheck = `
      SELECT * FROM booking
      WHERE ruangan_id = ?
        AND NOT (? >= end OR ? <= start)
    `;
    db.query(sqlCheck, [ruangan_id, start, end], (err, rows) => {
      if (err) {
        console.error(err);
        return res.status(500).json({ message: "Gagal mengecek jadwal ruangan" });
      }

      if (rows.length > 0) {
        return res
          .status(409)
          .json({ message: "Ruangan sudah dibooking pada jam tersebut" });
      }

      // 3) Jika aman, insert booking
      const sqlInsert = `
        INSERT INTO booking (user_id, ruangan_id, title, start, end)
        VALUES (?, ?, ?, ?, ?)
      `;
      const bookingTitle = title && title.trim() !== "" 
        ? title 
        : `Booking Ruangan ID ${ruangan_id}`;

      db.query(
        sqlInsert,
        [user_id, ruangan_id, bookingTitle, start, end],
        (err, result) => {
          if (err) {
            console.error(err);
            return res.status(500).json({ message: "Gagal menyimpan booking" });
          }

          // 4) Update status ruangan -> Tidak Tersedia
          db.query(
            "UPDATE produk SET status = 'Tidak Tersedia' WHERE id = ?",
            [ruangan_id],
            (err2) => {
              if (err2) {
                console.error("Gagal update status ruangan:", err2);
                // booking tetap sukses walaupun update status gagal
              }

              return res.json({
                message: "Ruangan berhasil dibooking",
                booking_id: result.insertId
              });
            }
          );
        }
      );
    });
  });
});

module.exports = router;
