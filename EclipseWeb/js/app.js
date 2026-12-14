document.addEventListener("DOMContentLoaded", function () {
    getAll();
    document.getElementById("btnAdd").addEventListener("click", addEntry);
});

// 1. OBTENER Y PINTAR TODOS LOS DATOS
function getAll() {
    fetch("../php/getAll/index.php")
        .then(res => res.json())
        .then(response => {
            if (response.success == "error") {
                alert(response.msg);
            } else {
                const container = document.getElementById("idTotalGet");
                container.innerHTML = "<ul id='idGuztira'></ul>";
                const ul = document.getElementById("idGuztira");

                for (var i = 0; i < response.data.length; i++) {
                    document.getElementById('idGuztira').innerHTML += "<li> <strong># " + (i+1) + "</strong> <div><p>Izenburua: <b>" + response.data[i].izenburua + "</b></p><p>Edukia: " + response.data[i].edukia + "</p><p>Egilea: " + response.data[i].erabiltzailea + "</p></div><button class='btnEdit' type='button' onclick='editEntry(" + response.data[i].id + ")'> Editatu </button> <button class='btnDelete' type='button' onclick='deleteEntry(" + response.data[i].id + ")'> Kendu </button></li>";
                }
            }
        })
        .catch(err => alert("Sare errorea: " + err));
}

// 2. AÑADIR NUEVO DATO
function addEntry() {
    const izenburua = document.getElementById("inIzenburua").value.trim();
    const edukia = document.getElementById("inEdukia").value.trim();

    if (!izenburua || !edukia) {
        alert("Kanpoak bete.");
        return;
    }

    var paramData = {
        'izenburua': izenburua,
        'edukia': edukia
    };

    const formData = new FormData();
    formData.append("param", JSON.stringify(paramData));

    fetch("../php/addTotal/index.php", {
        method: "POST",
        body: formData
    })
        .then(res => res.json())
        .then(response => {
            (response.msg === "success")
            alert(response.msg);
            getAll();
        })
        .catch(err => alert("Error de red: " + err));
}

// 3. QUITAR DATO
function deleteEntry(id) {
    if (!confirm("¿Erregistro #" + id + " ezabatu nahi duzu?")) return;

    var paramData = {
        'id': id
    };

    const formData = new FormData();
    formData.append("param", JSON.stringify(paramData));

    fetch("../php/deleteAll/index.php", {
        method: "POST",
        body: formData
    })
        .then(res => res.json())
        .then(response => {
            alert(response.msg);
            getAll();
        })
        .catch(err => alert("Error de red: " + err));
}

// 4. EDITAR DATO
function editEntry(id) {
    const newTitulu = prompt("'izenburua'rentzat balio berdina idatzi:");
    if (newTitulu === null) return;
    const newEdukia = prompt("'edukia'rentzat balio berdina idatzi:");
    if (newEdukia === null) return;

    if (newTitulu.trim() === "" && newEdukia.trim() === "") {
        alert("Ez duzu daturik sartu aldatzeko.");
        return;
    }

    var paramData = {
        'id': id,
        'izenburua': newTitulu,
        'edukia': newEdukia
    };

    const formData = new FormData();
    formData.append("param", JSON.stringify(paramData));

    fetch("../php/editate/index.php", {
        method: "POST",
        body: formData
    })
        .then(res => res.json())
        .then(response => {
            alert(response.msg);
            getAll();
        })
        .catch(err => alert("Error de red: " + err));
}