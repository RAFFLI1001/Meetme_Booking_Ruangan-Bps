// serve.js
const express = require("express");
const cors    = require("cors");

const bookingRoutes = require("./booking"); // router dari booking.js

const app = express();

app.use(cors());
app.use(express.json());

// Route test
app.get("/", (req, res) => {
  res.send("API Meetme | Badan Pusat Statistik berjalan 🚀");
});

// Semua route booking diawali /api
app.use("/api", bookingRoutes);

const PORT = 5000;
app.listen(PORT, () => {
  console.log(`Server berjalan di http://localhost:${PORT}`);
});
