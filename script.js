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
        console.error("Greška parsiranja JSON:", e, data);
        result = { status: "error", message: "Neispravan JSON" };
      }
    },
    error: function (jqXHR, textStatus, errorThrown) {
      console.error("Greška AJAX-a:", textStatus, errorThrown);
      console.error("Odgovor servera:", jqXHR.responseText);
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

  const userType = sessionStorage.getItem("userType");

  vozila.forEach((vehicle) => {
    console.log("Vehicle object:", vehicle);
    const card = document.createElement("div");
    card.classList.add("cardCars");
    card.innerHTML = `
      <img src="${vehicle.slika || "placeholder.jpg"}" alt="${vehicle.model}">
      <h3>${vehicle.proizvodac} ${vehicle.model}</h3>
      <p>Godina: ${vehicle.godProizvodnje}</p>
      <p>Cijena: ${vehicle.cijena} €</p>
    `;

    if (userType === "korisnik") {
      const reserveBtn = document.createElement("button");
      reserveBtn.textContent = "Rezerviraj";

      if (vehicle.stanje_rezervacije === "rezervirano") {
        reserveBtn.classList.add("red");
        reserveBtn.disabled = true;
      } else {
        reserveBtn.classList.add("green");
        reserveBtn.addEventListener("click", () => {
          reserveCar(vehicle.ID);
        });
      }

      card.appendChild(reserveBtn);
    }

    container.appendChild(card);
  });
}

// Funkcija za rezervaciju
function reserveCar(vehicleId) {
  const inData = {
    projekt: "p_jculo",
    procedura: "reserveCar",
    vehicleId: vehicleId,
  };

  const response = fetchData(inData);

  if (response.status === "success") {
    console.log("Rezervacija uspjela:", response.message);
    LoadCars(); // refresh da se boje gumba ažuriraju
  } else {
    console.error("Greška pri rezervaciji:", response.message);
  }
}

// Filtriranje po tipu motora
function TyCars(tipMotora) {
  const data = getCars();
  const vozila = data?.data || [];
  const filtrirani = vozila.filter((v) => v.tipMotora === tipMotora);
  showCars(filtrirani);
}

// Dodaj i ažuriraj linkove u navbaru
function updateNavbarLinks() {
  const userType = sessionStorage.getItem("userType");
  const homeLink = document.getElementById("homeLink");
  const faqLink = document.getElementById("faqLink");

  const nav =
    document.getElementById("main-nav") || document.getElementById("topnav");
  if (!nav) return;

  if (homeLink && faqLink) {
    if (userType === "admin") {
      homeLink.setAttribute("href", "pocetnaAdmin.html");
      faqLink.setAttribute("href", "pocetnaAdmin.html#FAQ");
    } else if (userType === "korisnik") {
      homeLink.setAttribute("href", "pocetnaKorisnik.html");
      faqLink.setAttribute("href", "pocetnaKorisnik.html#FAQ");
    }
  }

  const existingManage = document.getElementById("manageLink");
  if (existingManage) existingManage.remove();

  if (userType === "admin") {
    const manageLink = document.createElement("a");
    manageLink.id = "manageLink";
    manageLink.href = "manage.html";
    manageLink.textContent = "Manage";
    const logout = document.getElementById("logoutBtn");
    if (logout) {
      nav.insertBefore(manageLink, logout);
    } else {
      nav.appendChild(manageLink);
    }
  }

  if (userType && !document.getElementById("logoutBtn")) {
    const logoutLink = document.createElement("a");
    logoutLink.id = "logoutBtn";
    logoutLink.href = "#";
    logoutLink.textContent = "Logout";
    logoutLink.classList.add("split");

    logoutLink.addEventListener("click", (e) => {
      e.preventDefault();
      logoutUser();
    });

    nav.appendChild(logoutLink);
  } else if (!userType && document.getElementById("logoutBtn")) {
    document.getElementById("logoutBtn").remove();
  }
}

// Funkcija za logout
function logoutUser() {
  sessionStorage.clear();
  window.location.href = "login.html";
}

// Učitaj sva vozila
function LoadCars() {
  const data = getCars();
  showCars(data?.data || []);
}

// Event listeneri
document.addEventListener("DOMContentLoaded", () => {
  updateNavbarLinks();

  document.querySelectorAll(".car-category .button").forEach((btn) => {
    btn.addEventListener("click", (e) => {
      e.preventDefault();
      const tip = btn.getAttribute("data-tip");
      if (tip) TyCars(tip);
    });
  });

  document.querySelectorAll(".faq-question").forEach((button) => {
    button.addEventListener("click", () => {
      const answer = button.nextElementSibling;
      if (answer) {
        answer.style.display =
          answer.style.display === "block" ? "none" : "block";
      }
    });
  });

  if (document.getElementById("vehicleContainer")) {
    LoadCars();
  }
});
