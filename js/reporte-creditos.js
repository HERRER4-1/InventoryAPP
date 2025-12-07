var un_dia_en_milisegundos = (24 * 60 * 60 * 1000),
    ayudante_total = 0,
    ayudante_utilidad = 0.0;

$(document).ready(function () {
    console.log("Documento listo - Iniciando reporte de créditos");
    escuchar_elementos();
    poner_fechas();
    consulta_familias(function () {
        console.log("Familias cargadas, consultando ventas...");
        consulta_ventas_fecha($("#fecha_inicio").val(), $("#fecha_fin").val(), $("#familia").val());
    });
    $("li#elem_reportes").addClass("active");
});

function consulta_familias(callback) {
    console.log("Consultando familias...");
    $.get("./modulos/familias/consultar_familias.php", function (familias) {
        console.log("Familias recibidas:", familias);
        try {
            var f = JSON.parse(familias);
            console.log("Familias parseadas:", f);

            // Llenar select
            $("#familia").empty().append('<option value="">Todas las familias</option>');
            if (Array.isArray(f)) {
                f.forEach(function (familia) {
                    $("#familia").append(
                        $("<option>", {
                            val: familia.familia,
                            text: familia.familia
                        })
                    );
                });
            }

            if (typeof callback === 'function') {
                callback();
            }
        } catch (error) {
            console.error("Error al procesar familias:", error);
            $("#familia").html('<option value="">Error cargando familias</option>');
        }
    }).fail(function (jqXHR, textStatus, errorThrown) {
        console.error("Error AJAX en consulta_familias:", textStatus, errorThrown);
    });
}

function fecha_de_hoy() {
    var d = new Date();
    var año = d.getFullYear();
    var mes = (d.getMonth() + 1).toString().padStart(2, '0');
    var dia = d.getDate().toString().padStart(2, '0');
    return año + "-" + mes + "-" + dia + "T00:00";
}

function fecha_de_mañana() {
    var d = new Date();
    var año = d.getFullYear();
    var mes = (d.getMonth() + 1).toString().padStart(2, '0');
    var dia = d.getDate().toString().padStart(2, '0');
    return año + "-" + mes + "-" + dia + "T23:59";
}

function poner_fechas() {
    // Por defecto mostrar los últimos 7 días (incluye el día de hoy)
    var d = new Date();
    var end = fecha_de_mañana(); // hoy a las 23:59
    var inicioDate = new Date(d.getTime() - (6 * 24 * 60 * 60 * 1000)); // 6 días atrás + hoy = 7 días
    var año = inicioDate.getFullYear();
    var mes = (inicioDate.getMonth() + 1).toString().padStart(2, '0');
    var dia = inicioDate.getDate().toString().padStart(2, '0');
    var inicio = año + "-" + mes + "-" + dia + "T00:00";
    $("#fecha_inicio").val(inicio);
    $("#fecha_fin").val(end);
    console.log("Fechas establecidas:", $("#fecha_inicio").val(), "a", $("#fecha_fin").val());
}

// Convertir código de método de pago a texto legible
function obtenerMetodoPagoTexto(codigo) {
    if (codigo === null || codigo === undefined) return 'Desconocido';
    var s = String(codigo).trim();
    if (s === '') return 'Desconocido';
    // Si es un código numérico
    if (/^\d+$/.test(s)) {
        var metodos = {
            '0': 'Efectivo',
            '1': 'Tarjeta',
            '2': 'Transferencia',
            '3': 'Pago Móvil',
            '4': 'Crédito'
        };
        return metodos[s] || 'Desconocido';
    }
    // Si ya viene como texto, normalizar algunas variantes comunes
    var lc = s.toLowerCase();
    if (lc === 'credito' || lc === 'crédito') return 'Crédito';
    if (lc === 'efectivo') return 'Efectivo';
    if (lc === 'tarjeta' || lc === 'card') return 'Tarjeta';
    if (lc === 'transferencia') return 'Transferencia';
    if (lc.indexOf('pago') >= 0 && lc.indexOf('mov') >= 0) return 'Pago Móvil';
    // Fallback: capitalizar la primera letra
    return s.charAt(0).toUpperCase() + s.slice(1);
}

function escuchar_elementos() {
    console.log("Configurando listeners...");

    $("#fecha_inicio, #fecha_fin, #familia").on("change", function () {
        console.log("Filtro cambiado, consultando...");
        consulta_ventas_fecha($("#fecha_inicio").val(), $("#fecha_fin").val(), $("#familia").val());
    });

    $("#generar_reporte").click(function () {
        console.log("Botón actualizar clickeado");
        consulta_ventas_fecha($("#fecha_inicio").val(), $("#fecha_fin").val(), $("#familia").val());
    });
}

function consulta_ventas_fecha(fecha_inicio, fecha_fin, familia) {
    console.log("Consultando créditos...");
    console.log("Parámetros:", { fecha_inicio, fecha_fin, familia });

    // Mostrar carga
    $("#contenedor_tabla").html(
        '<div class="text-center" style="padding: 20px;">' +
        '<i class="fa fa-spinner fa-spin fa-2x text-muted"></i>' +
        '<p>Cargando datos...</p>' +
        '</div>'
    );

    $("#contenedor_tabla_por_familia").html(
        '<tr><td colspan="3" class="text-center text-muted">' +
        '<i class="fa fa-spinner fa-spin"></i> Cargando...' +
        '</td></tr>'
    );

    $.post('./modulos/creditos/consultar_todos_los_creditos_rep.php', {
        fecha_inicio: fecha_inicio,
        fecha_fin: fecha_fin,
        familia: familia
    }, function (respuesta) {
        console.log("Respuesta recibida:", respuesta);

        try {
            var datos = JSON.parse(respuesta);
            console.log("Datos parseados:", datos);

            if (datos !== false && datos !== null && Array.isArray(datos) && datos.length > 0) {
                console.log("Datos válidos encontrados:", datos.length, "registros");
                consulta_ventas_por_familia(fecha_inicio, fecha_fin);
                dibuja_tabla_ventas(datos);
            } else {
                console.log("No hay datos o datos inválidos");
                mostrarMensaje("No se encontraron créditos en el rango de fechas seleccionado", "danger");
                limpiarTablas();
            }
        } catch (error) {
            console.error("Error al procesar respuesta:", error);
            mostrarMensaje("Error en el formato de datos recibido", "danger");
            limpiarTablas();
        }
    }).fail(function (jqXHR, textStatus, errorThrown) {
        console.error("Error AJAX:", textStatus, errorThrown);
        mostrarMensaje("Error de conexión al consultar créditos", "danger");
        limpiarTablas();
    });
}

function consulta_ventas_por_familia(fecha_inicio, fecha_fin) {
    $.post('./modulos/creditos/consultar_todos_los_creditos_por_familia.php', {
        fecha_inicio: fecha_inicio,
        fecha_fin: fecha_fin
    }, function (respuesta) {
        try {
            var datos = JSON.parse(respuesta);
            if (datos !== false && datos !== null && Array.isArray(datos) && datos.length > 0) {
                dibuja_tabla_ventas_por_familia(datos);
            } else {
                $("#contenedor_tabla_por_familia").html(
                    '<tr><td colspan="3" class="text-center text-muted">' +
                    'No hay distribución por familia' +
                    '</td></tr>'
                );
            }
        } catch (error) {
            console.error("Error en distribución por familia:", error);
        }
    });
}

function dibuja_tabla_ventas_por_familia(ventas) {
    try {
        var $contenedor = $("#contenedor_tabla_por_familia");
        var html = '';
        var totalFamilia = 0;
        var totalUtilidad = 0;

        ventas.forEach(function (item) {
            var total = parseFloat(item.total) || 0;
            var utilidad = parseFloat(item.utilidad) || 0;
            totalFamilia += total;
            totalUtilidad += utilidad;

            html += '<tr>' +
                '<td>' + (item.familia || '--Sin familia--') + '</td>' +
                '<td class="text-center">$ ' + total.toFixed(2) + '</td>' +
                '<td class="text-center">$ ' + utilidad.toFixed(2) + '</td>' +
                '</tr>';
        });

        // Agregar totales
        html += '<tr class="success">' +
            '<td><strong>Totales</strong></td>' +
            '<td class="text-center"><strong>$ ' + totalFamilia.toFixed(2) + '</strong></td>' +
            '<td class="text-center"><strong>$ ' + totalUtilidad.toFixed(2) + '</strong></td>' +
            '</tr>';

        $contenedor.html(html);
    } catch (error) {
        console.error("Error dibujando tabla por familia:", error);
    }
}

function dibuja_tabla_ventas(ventas) {
    try {
        console.log("Dibujando tabla con", ventas.length, "ventas");

        // Calcular totales
        ayudante_total = 0;
        ayudante_utilidad = 0;

        // Agrupar por número_credito
        var creditosAgrupados = {};

        ventas.forEach(function (venta) {
            var numeroCredito = venta.numero_credito;
            var total = parseFloat(venta.totalR) || 0;
            var utilidad = parseFloat(venta.utilidad) || 0;
            var productos = parseInt(venta.numero_productos) || 0;

            if (!creditosAgrupados[numeroCredito]) {
                creditosAgrupados[numeroCredito] = {
                    cliente: venta.nombre_cliente || "Sin nombre",
                    total: total,
                    utilidad: utilidad,
                    productos: productos,
                    fecha: venta.fecha || "Sin fecha",
                    cantidadItems: 1
                };
            } else {
                creditosAgrupados[numeroCredito].total += total;
                creditosAgrupados[numeroCredito].utilidad += utilidad;
                creditosAgrupados[numeroCredito].productos += productos;
                creditosAgrupados[numeroCredito].cantidadItems++;
            }

            ayudante_total += total;
            ayudante_utilidad += utilidad;
        });

        console.log("Créditos agrupados:", creditosAgrupados);
        console.log("Total créditos:", ayudante_total);
        console.log("Total utilidad:", ayudante_utilidad);

        // Actualizar los totales en las tarjetas
        $("#mostrar_total").text(ayudante_total.toFixed(2));
        $("#mostrar_utilidad").text(ayudante_utilidad.toFixed(2));

        // Dibujar tabla
        var html = '<table class="table table-striped table-hover">' +
            '<thead>' +
            '<tr class="bg-gray">' +
            '<th>Cliente</th>' +
            '<th class="text-center">Productos</th>' +
            '<th class="text-center">Total</th>' +
            '<th class="text-center">Fecha</th>' +
            '</tr>' +
            '</thead>' +
            '<tbody>';

        // Ordenar por fecha (más reciente primero)
        var creditosArray = Object.values(creditosAgrupados);
        creditosArray.sort(function (a, b) {
            return new Date(b.fecha) - new Date(a.fecha);
        });

        creditosArray.forEach(function (credito) {
            html += '<tr>' +
                '<td>' + credito.cliente + '</td>' +
                '<td class="text-center">' + credito.productos + ' productos</td>' +
                '<td class="text-center">$ ' + credito.total.toFixed(2) + '</td>' +
                '<td class="text-center">' + credito.fecha + '</td>' +
                '</tr>';
        });

        html += '</tbody></table>';
        $("#contenedor_tabla").html(html);

        console.log("Tabla dibujada exitosamente");

    } catch (error) {
        console.error("Error crítico en dibuja_tabla_ventas:", error);
        $("#contenedor_tabla").html(
            '<div class="alert alert-danger text-center">' +
            '<i class="fa fa-exclamation-triangle"></i> Error al cargar los datos' +
            '</div>'
        );
    }
}

function limpiarTablas() {
    $("#contenedor_tabla").html(
        '<div class="alert alert-warning text-center">' +
        '<i class="fa fa-info-circle"></i> No hay datos para mostrar' +
        '</div>'
    );

    $("#contenedor_tabla_por_familia").html(
        '<tr><td colspan="3" class="text-center text-muted">' +
        'No hay datos disponibles' +
        '</td></tr>'
    );

    $("#mostrar_total").text("0.00");
    $("#mostrar_utilidad").text("0.00");
}

function mostrarMensaje(mensaje, tipo) {
    // tipo puede ser: success, info, warning, danger
    var alertClass = "alert-" + (tipo || "info");

    // Remover mensajes anteriores
    $(".alert-mensaje").remove();

    // Crear nuevo mensaje
    var mensajeHTML = '<div class="alert alert-mensaje ' + alertClass + ' alert-dismissible" style="margin: 10px;">' +
        '<button type="button" class="close" data-dismiss="alert">&times;</button>' +
        '<i class="fa fa-info-circle"></i> ' + mensaje +
        '</div>';

    // Insertar después del primer box
    $(".box").first().after(mensajeHTML);

    // Auto-ocultar después de 5 segundos
    setTimeout(function () {
        $(".alert-mensaje").fadeOut('slow');
    }, 5000);
}