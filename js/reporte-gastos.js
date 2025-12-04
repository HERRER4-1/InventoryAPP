$(document).ready(function() {
    escuchar_elementos();
    poner_fechas();
    consulta_gastos($("#fecha_inicio").val(), $("#fecha_fin").val());
    $("li#elem_reportes").addClass("active");
});

function escuchar_elementos(){
    $("#fecha_inicio, #fecha_fin").on("change", function(){
        consulta_gastos($("#fecha_inicio").val(), $("#fecha_fin").val());
    });
    
    $("#generar_reporte").click(function(){
        consulta_gastos($("#fecha_inicio").val(), $("#fecha_fin").val());
    });
}

function dibuja_tabla_caja(datos){
    $("#total_gastos").text("0.00");
    $("#total_registros").text("0");
    $("#contenedor_tabla").empty();
    
    if (!datos || datos.length <= 0) {
        $("#contenedor_tabla").html(
            '<div class="text-center text-muted" style="padding: 40px;">' +
            '<i class="fa fa-receipt fa-3x"></i><br>' +
            '<p>No hay gastos registrados en el período seleccionado</p>' +
            '</div>'
        );
        return;
    }
    
    var total_general = 0;
    var $tabla = $(
        '<table class="table table-bordered table-striped table-hover">' +
        '<thead>' +
        '<tr class="bg-gray">' +
        '<th class="text-center" width="15%">Importe</th>' +
        '<th width="30%">Concepto</th>' +
        '<th width="35%">Descripción</th>' +
        '<th width="10%" class="text-center">Fecha</th>' +
        '<th width="10%" class="text-center">Usuario</th>' +
        '</tr>' +
        '</thead>' +
        '<tbody></tbody>' +
        '</table>'
    );

    for (var i = 0; i < datos.length; i++) {
        var importe = parseFloat(datos[i].importe);
        total_general += importe;
        
        $tabla.find('tbody').append(
            '<tr>' +
            '<td class="text-center"><strong>' + simboloMoneda + ' ' + importe.toFixed(2) + '</strong></td>' +
            '<td>' + datos[i].concepto + '</td>' +
            '<td>' + (datos[i].descripcion || '-') + '</td>' +
            '<td class="text-center">' + datos[i].fecha + '</td>' +
            '<td class="text-center">' + datos[i].usuario + '</td>' +
            '</tr>'
        );
    }
    
    // Agregar fila de total
    $tabla.find('tbody').append(
        '<tr class="success">' +
        '<td class="text-center"><strong>' + simboloMoneda + ' ' + total_general.toFixed(2) + '</strong></td>' +
        '<td colspan="3"><strong>TOTAL DE GASTOS</strong></td>' +
        '<td class="text-center"><strong>' + datos.length + ' registros</strong></td>' +
        '</tr>'
    );
    
    $("#contenedor_tabla").html($tabla);
    $("#total_gastos").text(total_general.toFixed(2));
    $("#total_registros").text(datos.length);
    
    $("#contenedor_tabla").hide().fadeIn(500);
}

function consulta_gastos(fecha_inicio, fecha_fin){
    $.post('./modulos/gastos/consultar_todos_los_gastos.php', {
        fecha_inicio: fecha_inicio, 
        fecha_fin: fecha_fin
    }, function(respuesta) {
        try {
            respuesta = JSON.parse(respuesta);
            if (respuesta !== false && respuesta !== null) {
                dibuja_tabla_caja(respuesta);
            } else {
                $("#contenedor_tabla").html(
                    '<div class="alert alert-warning text-center">' +
                    '<i class="fa fa-exclamation-triangle"></i> No se encontraron gastos en el período seleccionado' +
                    '</div>'
                );
            }
        } catch (e) {
            $("#contenedor_tabla").html(
                '<div class="alert alert-danger text-center">' +
                '<i class="fa fa-exclamation-circle"></i> Error al procesar los datos' +
                '</div>'
            );
            console.error('Error parsing JSON:', e);
        }
    });
}

function fecha_de_hoy(){
    var d = new Date($.now());
    var año = d.getFullYear();
    var mes_temporal = d.getMonth() + 1;
    var mes = (mes_temporal < 10) ? "0" + mes_temporal : mes_temporal;
    var dia = (d.getDate() < 10) ? "0" + d.getDate() : d.getDate();
    return año + "-" + mes + "-" + dia + "T00:00";
}

function fecha_de_mañana(){
    var d = new Date($.now());
    var año = d.getFullYear();
    var mes_temporal = d.getMonth() + 1;
    var mes = (mes_temporal < 10) ? "0" + mes_temporal : mes_temporal;
    var dia = (d.getDate() < 10) ? "0" + d.getDate() : d.getDate();
    return año + "-" + mes + "-" + dia + "T23:59";
}

function poner_fechas(){
    $("#fecha_inicio").val(fecha_de_hoy());
    $("#fecha_fin").val(fecha_de_mañana());
}