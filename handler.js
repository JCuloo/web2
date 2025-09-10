// login funkcija
function login(event) {
  event.preventDefault();

  const email = document.getElementById("email").value;
  const lozinka = document.getElementById("lozinka").value;
  const loginMessage = document.getElementById("loginMessage");

  const inData = {
    projekt: "p_jculo",
    procedura: "login",
    email: email,
    lozinka: lozinka,
  };

  const outData = fetchData(inData);

  if (!outData || outData.status === "error") {
    if (loginMessage)
      loginMessage.textContent =
        outData?.message || "Greška pri pozivu backend-a";
    return;
  }

  console.log("Pronađeni korisnik:", outData.found_in_db);

  if (outData.login === "Lozinka ispravna") {
    // DODAJTE OVO - spremite korisnički ID u sessionStorage
    sessionStorage.setItem("korisnik_id", outData.found_in_db.ID);

    if (outData.found_in_db.tipKorisnika == 1) {
      sessionStorage.setItem("userType", "korisnik");
      window.location.href = "pocetnaKorisnik.html";
    } else {
      sessionStorage.setItem("userType", "admin");
      window.location.href = "pocetnaAdmin.html";
    }
  } else {
    if (loginMessage)
      loginMessage.textContent = "Email ili lozinka nisu točni!";
  }
}

// Poveži login formu
document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("loginForm");
  if (form) {
    form.addEventListener("submit", login);
  }
});
