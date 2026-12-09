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
                    document.getElementById('idGuztira').innerHTML += "<li> <strong># " + response.data[i].id + "</strong> | Eguna: " + response.data[i].eguna + " | Dirua: " + response.data[i].dirua + "€<button class='btnEdit' type='button' onclick='editEntry(" + response.data[i].id + ")'> Editar </button> <button class='btnDelete' type='button' onclick='deleteEntry(" + response.data[i].id + ")'> Quitar </button></li>";
                }
            }
        })
        .catch(err => alert("Error de red: " + err));
}

// 2. AÑADIR NUEVO DATO
function addEntry() {
    const eguna = document.getElementById("inEguna").value.trim();
    const dirua = document.getElementById("inDirua").value.trim();

    if (!eguna || !dirua) {
        alert("Rellena todos los campos");
        return;
    }

    var paramData = {
        'eguna': eguna,
        'dirua': dirua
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
    if (!confirm("¿Eliminar el registro #" + id + "?")) return;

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
    const newEguna = prompt("Introduce el nuevo valor para 'eguna':");
    if (newEguna === null) return;
    const newDirua = prompt("Introduce el nuevo valor para 'dirua':");
    if (newDirua === null) return;

    if (newEguna.trim() === "" && newDirua.trim() === "") {
        alert("No has introducido ningún dato para modificar.");
        return;
    }

    var paramData = {
        'id': id,
        'eguna': newEguna,
        'dirua': newDirua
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