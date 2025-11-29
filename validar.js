document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("formCrearUsuario");
    const rolSelect = document.getElementById("rol");

  
    function clearErrors() {
        document.querySelectorAll(".error").forEach(e => e.textContent = '');
    }

   
    form.addEventListener("submit", function (e) {
        clearErrors();
        let errores = [];

        const usuario = form.usuario.value.trim();
        const password = form.password.value.trim();
        const rol = rolSelect.value;

        const nombre = form.nombre?.value.trim();
        const apellido = form.apellido?.value.trim();
        const matricula = form.matricula?.value.trim();
        const correo = form.correo?.value.trim();
        const telefono = form.telefono?.value.trim();

        const soloLetras = /^[A-Za-zÁÉÍÓÚáéíóúÑñ ]+$/;
        const tel10 = /^[0-9]{10}$/;

       
        if (!usuario) {
            document.getElementById("errorUsuario").textContent = "El usuario es obligatorio.";
            errores.push("usuario");
        } else if (!soloLetras.test(usuario)) {
            document.getElementById("errorUsuario").textContent = "El usuario solo puede contener letras y espacios.";
            errores.push("usuario");
        }

        if (!password) {
            document.getElementById("errorPassword").textContent = "La contraseña es obligatoria.";
            errores.push("password");
        } else if (password.length < 8) {
            document.getElementById("errorPassword").textContent = "La contraseña debe tener mínimo 8 caracteres.";
            errores.push("password");
        }

        if (!rol) {
            document.getElementById("errorRol").textContent = "Debes seleccionar un rol.";
            errores.push("rol");
        }

        if (rol === "alumno") {
            if (!nombre) {
                document.getElementById("errorNombre").textContent = "El nombre es obligatorio.";
                errores.push("nombre");
            } else if (!soloLetras.test(nombre)) {
                document.getElementById("errorNombre").textContent = "El nombre solo puede contener letras.";
                errores.push("nombre");
            }

            if (!apellido) {
                document.getElementById("errorApellido").textContent = "El apellido es obligatorio.";
                errores.push("apellido");
            } else if (!soloLetras.test(apellido)) {
                document.getElementById("errorApellido").textContent = "El apellido solo puede contener letras.";
                errores.push("apellido");
            }

            if (!telefono) {
                document.getElementById("errorTelefono").textContent = "El teléfono es obligatorio.";
                errores.push("telefono");
            } else if (!tel10.test(telefono)) {
                document.getElementById("errorTelefono").textContent = "El teléfono debe contener 10 dígitos.";
                errores.push("telefono");
            }

            if (!correo) {
                document.getElementById("errorCorreo").textContent = "El correo es obligatorio.";
                errores.push("correo");
            } else if (!correo.includes("@")) {
                document.getElementById("errorCorreo").textContent = "Correo electrónico inválido.";
                errores.push("correo");
            }

            if (!matricula) {
                document.getElementById("errorMatricula").textContent = "La matrícula es obligatoria.";
                errores.push("matricula");
            }
        }

        if (errores.length > 0) {
            e.preventDefault();
            return false;
        }

        
        const datos = new FormData(form);
        fetch("add_user.php", { method: "POST", body: datos })
            .then(r => r.json())
            .then(d => {
                alert(d.message);
                if (d.success) location.reload();
            });

        e.preventDefault();
    });

  
    document.querySelectorAll('form[name="asignar_materia_form"]').forEach(f => {
        f.addEventListener("submit", function (e) {
            const estado = f.querySelector('select[name="estado"]')?.value;
            const califInput = f.querySelector('input[name="calificacion"]');

            if ((estado === "Finalizada" || estado === "Reprobada") && califInput) {
                const calif = parseFloat(califInput.value);
                if (isNaN(calif)) {
                    alert("Debes ingresar una calificación numérica para materias finalizadas o reprobadas.");
                    e.preventDefault();
                    return false;
                }
                if (calif < 0 || calif > 100) {
                    alert("La calificación debe estar entre 0 y 100.");
                    e.preventDefault();
                    return false;
                }
            }
        });
    });

   
    document.getElementById("logout").onclick = function(e){
        e.preventDefault();
        fetch("Cerrarsesion.php").then(()=>location.href="index.html");
    };


    window.eliminarUsuario = function(id){
        if(confirm("¿Eliminar usuario?")){
            fetch("delete_user.php?id=" + id)
            .then(r=>r.json())
            .then(d=>{
                alert(d.message);
                if(d.success) location.reload();
            });
        }
    };

   
    window.toggleAlumnoFields = function(){
        document.getElementById("alumnoFields").style.display =
            (rolSelect.value === "alumno") ? "block" : "none";
    };

 
    window.toggleCalificacion = function(sel){
        let cal = sel.parentNode.querySelector('input[name="calificacion"]');
        if(sel.value === "Finalizada" || sel.value === "Reprobada"){
            cal.style.display = "inline-block";
            cal.required = true;
        } else {
            cal.style.display = "none";
            cal.required = false;
            cal.value = "";
        }
    };
});
