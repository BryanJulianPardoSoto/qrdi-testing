import Swal from 'sweetalert2'
function sweetalert2() {
    Swal.fire({
        title: "¡Enviado!",
        text: "¿Quieres continuar?",
        icon: "success",
        confirmButtonText: "Aceptar",
        confirmButtonColor: "#2b7e1f"
    });
}
  