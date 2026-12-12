function exportarExcel() {
    {
    let tabla = document.getElementById("tabla_dinamica");

    let libro = XLSX.utils.table_to_book(tabla, {
        sheet: "Reporte"
    });

    XLSX.writeFile(libro, "Reporte.xlsx");

    Swal.fire({
       title: "<strong>Archivo Exportado</strong>",
  icon: "success",
  html: `
    Ya puede <b>cerrar esta ventana</b>.
  `,
  showCloseButton: true,
  showCancelButton: false,
  focusConfirm: false,
  confirmButtonText: `
    👍 OK!
  `,
  confirmButtonAriaLabel: "Thumbs up, great!",
  
    });
}
}
function exportarPDF() {
    const { jsPDF } = window.jspdf;
    let documento = new jsPDF();

    let tabla = document.getElementById("tabla_dinamica");

    documento.autoTable({
        html: tabla,
        startY: 35,
        margin: { top: 35 },
        theme: "grid",
        headStyles: {
        fillColor: [43, 126, 31]
        
           },
       
        didDrawPage: function (data) {
            let documento = new jsPDF({ orientation: "landscape" });
            const ancho = documento.internal.pageSize.getWidth();
            const alto = documento.internal.pageSize.getHeight();
            

            // Logo del encabezado
            documento.addImage('./img/QRDI.jpg', 'JPEG', 50, 40, 30, 10);
            
 
            // Marca de agua centrada con transparencia
            documento.saveGraphicsState();
            documento.setGState(new documento.GState({ opacity: 0.1 }));
            documento.addImage('./img/QRDI.jpg', 'JPEG', (ancho - 100) / 2, (alto - 58) / 2, 120, 48);
            documento.restoreGraphicsState();
        }
    });
    
    documento.save("Reporte.pdf");
    Swal.fire({
        title: "<strong>Archivo Exportado</strong>",
  icon: "success",
  html: `
    Ya puede <b>cerrar esta ventana</b>.
  `,
  showCloseButton: true,
  showCancelButton: false,
  focusConfirm: false,
  confirmButtonText: `
    👍 OK!
  `,
  confirmButtonAriaLabel: "Thumbs up, great!",
  
    
    });
}

