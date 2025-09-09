const method = "POST";
const url = "router.php"; // backend

// Fetch data funkcija
function fetchData(inData) {
  let result;
  $.ajax({
    url: url,
    method: method,
    data: inData,
    success: function (data) {
      try {
        result = typeof data === "string" ? JSON.parse(data) : data;
      } catch (e) {
        console.log("Greška parsiranja JSON:", e, data);
        result = { status: "error", message: "Neispravan JSON" };
      }
    },
    error: function (jqXHR, textStatus, errorThrown) {
      console.log("Greška AJAX-a:", textStatus, errorThrown);
      result = { status: "error", message: "Greška pri pozivu backend-a" };
    },
    async: false,
  });
  return result;
}

// Dohvat svih vozila
function getCars() {
  const inData = { projekt: "p_jculo", procedura: "p_zupanije" };
  return fetchData(inData);
}

// Render vozila u container
function showCars(vozila) {
  const container = document.getElementById("vehicleContainer");
  if (!container) return;
  container.innerHTML = "";

  vozila.forEach((vehicle) => {
    const card = document.createElement("div");
    card.classList.add("cardCars");
    card.innerHTML = `
      <img src="${vehicle.slika || "placeholder.jpg"}" alt="${vehicle.model}">
      <h3>${vehicle.proizvodac} ${vehicle.model}</h3>
      <p>Godina: ${vehicle.godProizvodnje}</p>
      <p>Cijena: ${vehicle.cijena} €</p>
    `;
    container.appendChild(card);
  });
}

// Filtriranje po tipu motora
function TyCars(tipMotora) {
  const data = getCars();
  const vozila = data?.data || [];
  const filtrirani = vozila.filter((v) => v.tipMotora === tipMotora);
  showCars(filtrirani);
}

// Update navbar linkove i prikaz “Manage” ako je admin
function updateNavbarLinks() {
  const userType = sessionStorage.getItem("userType");
  const homeLink = document.getElementById("homeLink");
  const faqLink = document.getElementById("faqLink");
  const manageLink = document.getElementById("manageLink");

  if (homeLink && faqLink) {
    if (userType === "admin") {
      homeLink.setAttribute("href", "pocetnaAdmin.html");
      faqLink.setAttribute("href", "pocetnaAdmin.html#FAQ");
      if (manageLink) manageLink.style.display = "inline";
    } else {
      homeLink.setAttribute("href", "pocetnaKorisnik.html");
      faqLink.setAttribute("href", "pocetnaKorisnik.html#FAQ");
      if (manageLink) manageLink.style.display = "none";
    }
  }
}

// Event listener za filter gumbe
document.addEventListener("DOMContentLoaded", () => {
  LoadCars();
  updateNavbarLinks();

  document.querySelectorAll(".car-category .button").forEach((btn) => {
    btn.addEventListener("click", (e) => {
      e.preventDefault();
      const tip = btn.getAttribute("data-tip");
      TyCars(tip);
    });
  });
});

// Pokreni učitavanje svih vozila
function LoadCars() {
  const data = getCars();
  showCars(data?.data || []);
}
