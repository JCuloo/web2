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
  const userId = sessionStorage.getItem("korisnik_id");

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
      const buttonContainer = document.createElement("div");
      buttonContainer.classList.add("button-container");

      // Provjeri je li vozilo rezervirano
      const isReserved = vehicle.stanje_rezervacije === "rezervirano";

      if (isReserved) {
        // Provjeri je li trenutni korisnik vlasnik rezervacije
        // Koristimo parseInt i provjeru za null/undefined vrijednosti
        const reservationOwnerId = vehicle.rezervirao_korisnik_id
          ? parseInt(vehicle.rezervirao_korisnik_id)
          : null;
        const currentUserId = userId ? parseInt(userId) : null;

        const isOwner = reservationOwnerId === currentUserId;

        console.log("Reservation check:", {
          vehicleId: vehicle.ID,
          isReserved,
          reservationOwnerId,
          currentUserId,
          isOwner,
        });

        if (isOwner) {
          // Korisnik je vlasnik rezervacije - prikaži gumb za otkazivanje
          const cancelBtn = document.createElement("button");
          cancelBtn.textContent = "Otkaži";
          cancelBtn.classList.add("red");
          cancelBtn.addEventListener("click", () => {
            cancelReservation(vehicle.ID);
          });
          buttonContainer.appendChild(cancelBtn);
        } else {
          // Vozilo je rezervirano, ali ne od strane ovog korisnika
          const reservedBtn = document.createElement("button");
          reservedBtn.textContent = "Rezervirano";
          reservedBtn.classList.add("disabled");
          reservedBtn.disabled = true;
          buttonContainer.appendChild(reservedBtn);
        }
      } else {
        // Vozilo je slobodno - prikaži gumb za rezervaciju
        const reserveBtn = document.createElement("button");
        reserveBtn.textContent = "Rezerviraj";
        reserveBtn.classList.add("green");
        reserveBtn.addEventListener("click", () => {
          reserveCar(vehicle.ID);
        });
        buttonContainer.appendChild(reserveBtn);
      }

      card.appendChild(buttonContainer);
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
    alert("Rezervacija uspješna!");
    LoadCars(); // refresh da se boje gumba ažuriraju
  } else {
    console.error("Greška pri rezervaciji:", response.message);
    alert("Greška pri rezervaciji: " + response.message);
  }
}

// Funkcija za otkazivanje rezervacije
function cancelReservation(vehicleId) {
  if (!confirm("Jeste li sigurni da želite otkazati rezervaciju?")) {
    return;
  }

  const inData = {
    projekt: "p_jculo",
    procedura: "cancelReservation",
    vehicleId: vehicleId,
  };

  const response = fetchData(inData);

  if (response.status === "success") {
    console.log("Rezervacija otkazana:", response.message);
    alert("Rezervacija otkazana!");
    LoadCars(); // refresh da se prikaz ažurira
  } else {
    console.error("Greška pri otkazivanju:", response.message);
    alert("Greška pri otkazivanju rezervacije: " + response.message);
  }
}

// Filtriranje po tipu motora
function TyCars(tipMotora) {
  const inData = {
    projekt: "p_jculo",
    procedura: "p_filterCars",
    tipMotora: tipMotora,
  };
  const data = fetchData(inData);
  const vozila = data?.data || [];
  showCars(vozila);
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
