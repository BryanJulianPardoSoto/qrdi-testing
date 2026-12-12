package institucion.aprendices.controllers;

import institucion.aprendices.models.AprendizModel;
import institucion.aprendices.models.CorreoModel;

import java.util.ArrayList;

import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.bind.annotation.RestController;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;
import org.springframework.ui.Model;

@Controller
public class AprendizController {

    @GetMapping("/")
    public String inicio() {

        return "index";

    }

    @PostMapping("/registrar")
    public String registrarAprendiz(

            @RequestParam("tipoDoc") String tipoDocumentoAprendiz,
            @RequestParam("numDoc") String documentoAprendiz,
            @RequestParam("nombres") String nombreAprendiz,
            @RequestParam("apellidos") String apellidoAprendiz,
            @RequestParam("fechaNac") String aprendizFechaNac,
            @RequestParam("correo") String correoAprendiz,
            @RequestParam("telefono") String telefonoAprendiz,
            @RequestParam("ciudad") String ciudadAprendiz,
            @RequestParam("direccion") String direccionAprendiz,
            @RequestParam("formacion") String formacionAprendiz,

            Model envio

    ) {

        System.err.println(nombreAprendiz);

        AprendizModel registroAprendiz = new AprendizModel();
        registroAprendiz.inicializarAprendiz(

                tipoDocumentoAprendiz,
                documentoAprendiz,
                nombreAprendiz,
                apellidoAprendiz,
                aprendizFechaNac,
                correoAprendiz,
                telefonoAprendiz,
                ciudadAprendiz,
                direccionAprendiz,
                formacionAprendiz
                

        );

        

        String resultado = registroAprendiz.registrarAprendiz();
        System.out.println(resultado);

        envio.addAttribute("respuesta", resultado);

        CorreoModel correo = new CorreoModel();

        String correoEnvio = correo.EnviarCorreo(correoAprendiz,nombreAprendiz,apellidoAprendiz,formacionAprendiz);

        envio.addAttribute("respuestaCorreo",correo);

        return "index";
        
    }

    @GetMapping("/consultarTodos")
    public String consultarTodos(Model envio) {

        AprendizModel objeto = new AprendizModel();

        ArrayList<Object> listado = objeto.consultarAprendiz();
        envio.addAttribute("listadoTodos", listado);

        return "consulta";

    }

    @GetMapping("/detalles")
    public String consultaEspecifica(@RequestParam("id") String identificadorFila, Model envio) {

        AprendizModel aprendiz = new AprendizModel();
        ArrayList<Object> registro = aprendiz.consultarAprendizEspecifica(identificadorFila);

        envio.addAttribute("datosAprendiz", registro);
        return "modificar";

    }

    @GetMapping("/eliminar")
    public String eliminarUsuario(
            @RequestParam("id") String identificadorFila,
            RedirectAttributes envio) {

        AprendizModel eliminar = new AprendizModel();

        String registro = eliminar.eliminarAprendiz(identificadorFila);

        envio.addFlashAttribute("respuestaModificacion", registro);

        return "redirect:/consultarTodos";
    }

    @PostMapping("/actualizar")
    public String actualizarUsuario(

            @RequestParam("ID") String id,
            @RequestParam("tipoDoc") String tipoDocumentoAprendiz,
            @RequestParam("numDoc") String documentoAprendiz,
            @RequestParam("nombres") String nombreAprendiz,
            @RequestParam("apellidos") String apellidoAprendiz,
            @RequestParam("fechaNac") String aprendizFechaNac,
            @RequestParam("correo") String correoAprendiz,
            @RequestParam("telefono") String telefonoAprendiz,
            @RequestParam("ciudad") String ciudadAprendiz,
            @RequestParam("direccion") String direccionAprendiz,
            @RequestParam("formacion") String formacionAprendiz,

            RedirectAttributes envio

    ) {

        AprendizModel aprendiz = new AprendizModel();

        aprendiz.inicializarAprendiz(tipoDocumentoAprendiz, documentoAprendiz, nombreAprendiz, apellidoAprendiz,
                aprendizFechaNac, correoAprendiz, telefonoAprendiz, ciudadAprendiz, direccionAprendiz,
                formacionAprendiz);

        String modificacion = aprendiz.modificarAprendiz(id);

        envio.addFlashAttribute("respuestaModificacion", modificacion);

        return "redirect:/consultarTodos";

    }
}
