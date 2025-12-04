// js/script.js
function openPopup() {
  document.getElementById("joinPopup").style.display = "block";
}

function closePopup() {
  document.getElementById("joinPopup").style.display = "none";
}

function openPopup() {
  document.getElementById("joinPopup").classList.add("show");
}

function closePopup() {
  document.getElementById("joinPopup").classList.remove("show");
}

window.onclick = function(e) {
  let popup = document.getElementById("joinPopup");
  if (e.target === popup) {
    closePopup();
  }
};

function clearFormInputs() {
  const inputs = document.querySelectorAll("#joinPopup input");
  inputs.forEach(input => input.value = '');
}

function closePopup() {
  document.getElementById("joinPopup").style.display = "none";
  clearFormInputs(); // ← Add this here!
}
