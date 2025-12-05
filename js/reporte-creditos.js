var un_dia_en_milisegundos = (24 * 60 * 60 * 1000),
    ayudante_total = 0,
    ayudante_utilidad = 0.0;

function Producto(numero, nombre) {
    this.numero = numero;
    this.nombre = nombre;
}

function Venta(numero_credito, fecha, nombre_producto, numero_productos, totalR, metodo_pago, usuario, familia, utilidad) {
    this.numero_credito = numero_credito;
    this.fecha = fecha;
    this.lista_productos = [];
    this.numero_productos = parseFloat(numero_productos);
    this.totalR = totalR;
    this.lista_productos.push(new Producto(numero_productos, nombre_producto));
    this.metodo_pago = metodo_pago;
    this.usuario = usuario;
    this.familia = familia;
    this.utilidad = utilidad;
}

Venta.prototype.agrega_producto_lista = function (numero_productos, nombre_producto) {
    this.numero_productos += parseFloat(numero_productos);
    this.lista_productos.push(new Producto(numero_productos, nombre_producto));
};

Venta.prototype.productos_como_html = function () {
    var foo = "";
    for (var i = this.lista_productos.length - 1; i >= 0; i--) {
        foo +=
            this.lista_productos[i].nombre.toString()
            + ": <strong>"
            + this.lista_productos[i].numero.toString()
            + "</strong>"
            + "<br>";
    }
    return foo;
};

$(document).ready(function () {
    escuchar_elementos();
    poner_fechas();
    consulta_familias(function () {
        consulta_ventas_fecha($("#fecha_inicio").val(), $("#fecha_fin").val(), $("#familia").val());
    });
    $("li#elem_reportes").addClass("active");
});

function consulta_familias(callback) {
    $.get("./modulos/familias/consultar_familias.php", function (familias) {
        try {
            var f = JSON.parse(familias);
            llena_select_familias(f);
            if (typeof callback === 'function') {
                callback();
            }
        } catch (error) {
            console.error("Error al procesar familias:", error);
            mostrarError("Error al cargar las familias. Recargue la página.");
            // Llenar con opción por defecto
            $("#familia").empty().append(
                $("<option>", {
                    val: "*",
                    text: "--Todas--"
                })
            );
        }
    }).fail(function (jqXHR, textStatus, errorThrown) {
        console.error("Error AJAX en consulta_familias:", textStatus, errorThrown);
        mostrarError("Error de conexión al cargar familias.");
        $("#familia").empty().append(
            $("<option>", {
                val: "*",
                text: "--Error de conexión--"
            })
        );
    });
}

function fecha_justo_ahora() {
    var d = new Date($.now());
    var año = d.getFullYear();
    var mes_temporal = d.getMonth() + 1;
    var mes = (mes_temporal < 10) ? "0" + mes_temporal : mes_temporal;
    var dia = (d.getDate() < 10) ? "0" + d.getDate() : d.getDate();
    var hora = (d.getHours() < 10) ? "0" + d.getHours() : d.getHours();
    var minutos = (d.getMinutes() < 10) ? "0" + d.getMinutes() : d.getMinutes();
    return año + "-" + mes + "-" + dia + "T" + hora + ":" + minutos;
}

function fecha_justamente_mañana() {
    var d = new Date($.now() + un_dia_en_milisegundos);
    var año = d.getFullYear();
    var mes_temporal = d.getMonth() + 1;
    var mes = (mes_temporal < 10) ? "0" + mes_temporal : mes_temporal;
    var dia = (d.getDate() < 10) ? "0" + d.getDate() : d.getDate();
    var hora = (d.getHours() < 10) ? "0" + d.getHours() : d.getHours();
    var minutos = (d.getMinutes() < 10) ? "0" + d.getMinutes() : d.getMinutes();
    return año + "-" + mes + "-" + dia + "T" + hora + ":" + minutos;
}

function fecha_de_hoy() {
    var d = new Date($.now());
    var año = d.getFullYear();
    var mes_temporal = d.getMonth() + 1;
    var mes = (mes_temporal < 10) ? "0" + mes_temporal : mes_temporal;
    var dia = (d.getDate() < 10) ? "0" + d.getDate() : d.getDate();
    var hora = (d.getHours() < 10) ? "0" + d.getHours() : d.getHours();
    var minutos = (d.getMinutes() < 10) ? "0" + d.getMinutes() : d.getMinutes();
    return año + "-" + mes + "-" + dia + "T00:00";
}

function fecha_de_mañana() {
    var d = new Date($.now());
    var año = d.getFullYear();
    var mes_temporal = d.getMonth() + 1;
    var mes = (mes_temporal < 10) ? "0" + mes_temporal : mes_temporal;
    var dia = (d.getDate() < 10) ? "0" + d.getDate() : d.getDate();
    var hora = (d.getHours() < 10) ? "0" + d.getHours() : d.getHours();
    var minutos = (d.getMinutes() < 10) ? "0" + d.getMinutes() : d.getMinutes();
    return año + "-" + mes + "-" + dia + "T23:59";
}

function poner_fechas() {
    $("#fecha_inicio").val(fecha_de_hoy());
    $("#fecha_fin").val(fecha_de_mañana());
}

function escuchar_elementos() {
    $("#fecha_inicio, #fecha_fin, #familia").on("change", function () {
        consulta_ventas_fecha($("#fecha_inicio").val(), $("#fecha_fin").val(), $("#familia").val());
    });

    $("#generar_reporte").click(function () {
        $("#quitar").removeClass("content-wrapper");
        window.print();
    });
}

function llena_select_familias(familias) {
    try {
        var $contenedorFamilia = $("#familia");
        $contenedorFamilia
            .empty()
            .append(
                $("<option>", {
                    val: "*",
                    text: "--Todas--"
                })
            );
        
        if (Array.isArray(familias)) {
            familias.forEach(function (familia) {
                $contenedorFamilia.append(
                    $("<option>", {
                        val: familia.familia,
                        text: familia.familia
                    })
                );
            });
        } else {
            console.warn("Familias no es un array:", familias);
        }
    } catch (error) {
        console.error("Error en llena_select_familias:", error);
        mostrarError("Error al mostrar las familias.");
    }
}

function consulta_ventas_fecha(fecha_inicio, fecha_fin, familia) {
    // Mostrar indicador de carga
    mostrarCarga();
    
    $.post('./modulos/creditos/consultar_todos_los_creditos_rep.php', {
        fecha_inicio: fecha_inicio,
        fecha_fin: fecha_fin,
        familia: familia
    }, function (respuesta) {
        try {
            var datos = JSON.parse(respuesta);
            if (datos !== false && datos !== null) {
                consulta_ventas_por_familia(fecha_inicio, fecha_fin);
                dibuja_tabla_ventas(datos);
            } else {
                // No hay datos, mostrar mensaje
                limpiarResultados();
                mostrarMensajeInfo("No se encontraron créditos en el rango de fechas seleccionado.");
            }
        } catch (error) {
            console.error("Error al procesar respuesta de créditos:", error, respuesta);
            mostrarError("Error en el formato de datos recibido.");
            limpiarResultados();
        }
    }).fail(function (jqXHR, textStatus, errorThrown) {
        console.error("Error AJAX en consulta_ventas_fecha:", textStatus, errorThrown);
        mostrarError("Error de conexión al consultar créditos.");
        limpiarResultados();
    });
}

function dibuja_tabla_ventas_por_familia(ventas) {
    try {
        var $contenedorReportePorFamilia = $("#contenedor_tabla_por_familia"),
            total_por_familia = 0.0,
            utilidad_por_familia = 0.0;
        
        $contenedorReportePorFamilia.empty();
        
        if (!Array.isArray(ventas) || ventas.length === 0) {
            $contenedorReportePorFamilia.append(
                '<tr>' +
                '<td colspan="3" class="text-center text-muted">' +
                '<i class="fa fa-info-circle"></i> No hay datos por familia' +
                '</td>' +
                '</tr>'
            );
            return;
        }
        
        ventas.forEach(function (a) {
            try {
                total_por_familia += parseFloat(a.total) || 0;
                utilidad_por_familia += parseFloat(a.utilidad) || 0;
                $contenedorReportePorFamilia
                    .append(
                        '<tr>' +
                        '<td>' +
                        (a.familia === "" ? "--Sin familia--" : a.familia) +
                        '</td>' +
                        '<td>$ ' +
                        (parseFloat(a.total) || 0).toFixed(2) +
                        '</td>' +
                        '<td>' +
                        '<strong>$ ' +
                        (parseFloat(a.utilidad) || 0).toFixed(2) +
                        '</strong>' +
                        '</td>' +
                        '</tr>'
                    );
            } catch (error) {
                console.error("Error procesando familia:", a, error);
            }
        });
        
        $contenedorReportePorFamilia
            .append(
                '<tr class="success">' +
                '<td>' +
                'Totales' +
                '</td>' +
                '<td>$ ' +
                total_por_familia.toFixed(2) +
                '</td>' +
                '<td>' +
                '<strong>$ ' +
                utilidad_por_familia.toFixed(2) +
                '</strong>' +
                '</td>' +
                '</tr>'
            );
    } catch (error) {
        console.error("Error en dibuja_tabla_ventas_por_familia:", error);
        mostrarError("Error al mostrar distribución por familia.");
    }
}

function consulta_ventas_por_familia(fecha_inicio, fecha_fin) {
    $.post('./modulos/creditos/consultar_todos_los_creditos_por_familia.php', {
        fecha_inicio: fecha_inicio,
        fecha_fin: fecha_fin
    }, function (respuesta) {
        try {
            var datos = JSON.parse(respuesta);
            if (datos !== false && datos !== null) {
                dibuja_tabla_ventas_por_familia(datos);
            } else {
                // Mostrar mensaje de no hay datos
                $("#contenedor_tabla_por_familia").empty().append(
                    '<tr>' +
                    '<td colspan="3" class="text-center text-muted">' +
                    '<i class="fa fa-info-circle"></i> No hay distribución por familia' +
                    '</td>' +
                    '</tr>'
                );
            }
        } catch (error) {
            console.error("Error al procesar respuesta por familia:", error, respuesta);
            mostrarError("Error en datos de distribución por familia.");
        }
    }).fail(function (jqXHR, textStatus, errorThrown) {
        console.error("Error AJAX en consulta_ventas_por_familia:", textStatus, errorThrown);
        mostrarError("Error de conexión al consultar distribución por familia.");
    });
}

function dame_posicion_venta(ventas, numero_credito) {
    try {
        for (var i = ventas.length - 1; i >= 0; i--) {
            if (ventas[i].numero_credito === numero_credito) return i;
        }
        return -1;
    } catch (error) {
        console.error("Error en dame_posicion_venta:", error);
        return -1;
    }
}

function dibuja_tabla_ventas(ventas) {
    try {
        // Inicializar siempre
        ayudante_total = 0;
        ayudante_utilidad = 0;

        // Mostrar 0.00 inmediatamente
        $("#mostrar_total").text("0.00");
        $("#mostrar_utilidad").text("0.00");

        // Limpiar la tabla existente
        $("#contenedor_tabla").empty();

        if (!Array.isArray(ventas) || ventas.length <= 0) {
            // Mostrar mensaje de no hay datos
            $("#contenedor_tabla").html(
                '<div class="alert alert-warning text-center">' +
                '<i class="fa fa-info-circle"></i> No hay créditos en el rango de fechas seleccionado' +
                '</div>'
            );
            return;
        }

        // Agrupar ventas por número de crédito
        var ayudante_numero_credito = undefined;
        var creditos_totales = [];
        var subtotal = 0,
            subtotal_utilidad = 0;

        for (var i = ventas.length - 1; i >= 0; i--) {
            try {
                subtotal = parseFloat(ventas[i].totalR) || 0;
                subtotal_utilidad = parseFloat(ventas[i].utilidad) || 0;

                if (ayudante_numero_credito === ventas[i].numero_credito) {
                    var posicion = dame_posicion_venta(creditos_totales, ventas[i].numero_credito);
                    if (posicion !== -1) {
                        creditos_totales[posicion].agrega_producto_lista(ventas[i].numero_productos, ventas[i].nombre_producto);
                        creditos_totales[posicion].totalR = parseFloat(creditos_totales[posicion].totalR) + subtotal;
                        creditos_totales[posicion].utilidad = parseFloat(creditos_totales[posicion].utilidad) + subtotal_utilidad;
                    }
                } else {
                    creditos_totales.push(
                        new Venta(
                            ventas[i].numero_credito,
                            ventas[i].fecha,
                            ventas[i].nombre_producto,
                            parseFloat(ventas[i].numero_productos) || 0,
                            subtotal,
                            ventas[i].metodo_pago || "No especificado",
                            ventas[i].usuario || "Desconocido",
                            ventas[i].familia || "",
                            subtotal_utilidad
                        )
                    );
                    ayudante_numero_credito = ventas[i].numero_credito;
                }
            } catch (error) {
                console.error("Error procesando venta:", ventas[i], error);
            }
        }

        // Crear tabla
        var tablaHTML = '<table class="table table-striped table-hover">' +
                        '<thead>' +
                        '<tr class="bg-gray">' +
                        '<th>Cliente</th>' +
                        '<th class="text-center">Productos</th>' +
                        '<th class="text-center">Total</th>' +
                        '<th class="text-center">Fecha</th>' +
                        '</tr>' +
                        '</thead>' +
                        '<tbody>';
        
        // Dibujar las filas en la tabla
        for (var i = creditos_totales.length - 1; i >= 0; i--) {
            try {
                ayudante_total += parseFloat(creditos_totales[i].totalR) || 0;
                ayudante_utilidad += parseFloat(creditos_totales[i].utilidad) || 0;

                var clienteNombre = creditos_totales[i].usuario || "Cliente " + creditos_totales[i].numero_credito;

                tablaHTML += '<tr>' +
                            '<td>' + clienteNombre + '</td>' +
                            '<td class="text-center">' + (creditos_totales[i].numero_productos || 0) + ' productos</td>' +
                            '<td class="text-center">$ ' + (parseFloat(creditos_totales[i].totalR) || 0).toFixed(2) + '</td>' +
                            '<td class="text-center">' + (creditos_totales[i].fecha || "Sin fecha") + '</td>' +
                            '</tr>';
            } catch (error) {
                console.error("Error dibujando crédito:", creditos_totales[i], error);
            }
        }
        
        tablaHTML += '</tbody></table>';
        $("#contenedor_tabla").html(tablaHTML);

        // Actualizar los totales
        $("#mostrar_total").text(ayudante_total.toFixed(2));
        $("#mostrar_utilidad").text(ayudante_utilidad.toFixed(2));

        // Mostrar botón de impresión
        $("#generar_reporte").show();

    } catch (error) {
        console.error("Error crítico en dibuja_tabla_ventas:", error);
        mostrarError("Error crítico al mostrar los créditos.");
        $("#contenedor_tabla").html(
            '<div class="alert alert-danger text-center">' +
            '<i class="fa fa-exclamation-triangle"></i> Error al cargar los datos. Intente nuevamente.' +
            '</div>'
        );
    }
}

// Funciones auxiliares para manejo de errores y mensajes
function mostrarError(mensaje) {
    // Crear o usar un contenedor para errores
    var $errorContainer = $("#error-container");
    if ($errorContainer.length === 0) {
        $errorContainer = $('<div id="error-container" class="col-md-12"></div>');
        $(".content").prepend($errorContainer);
    }
    
    $errorContainer.html(
        '<div class="alert alert-danger alert-dismissible">' +
        '<button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>' +
        '<h4><i class="icon fa fa-ban"></i> Error</h4>' +
        mensaje +
        '</div>'
    );
    
    // Auto-ocultar después de 10 segundos
    setTimeout(function() {
        $errorContainer.find('.alert').fadeOut('slow');
    }, 10000);
}

function mostrarMensajeInfo(mensaje) {
    var $infoContainer = $("#info-container");
    if ($infoContainer.length === 0) {
        $infoContainer = $('<div id="info-container" class="col-md-12"></div>');
        $(".content").prepend($infoContainer);
    }
    
    $infoContainer.html(
        '<div class="alert alert-info alert-dismissible">' +
        '<button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>' +
        '<h4><i class="icon fa fa-info"></i> Información</h4>' +
        mensaje +
        '</div>'
    );
    
    // Auto-ocultar después de 5 segundos
    setTimeout(function() {
        $infoContainer.find('.alert').fadeOut('slow');
    }, 5000);
}

function mostrarCarga() {
    // Opcional: Mostrar un indicador de carga
    $("#contenedor_tabla").html(
        '<div class="text-center" style="padding: 40px;">' +
        '<i class="fa fa-spinner fa-spin fa-3x fa-fw text-muted"></i>' +
        '<p class="text-muted">Cargando datos...</p>' +
        '</div>'
    );
    
    $("#contenedor_tabla_por_familia").html(
        '<tr>' +
        '<td colspan="3" class="text-center text-muted">' +
        '<i class="fa fa-spinner fa-spin"></i> Cargando...' +
        '</td>' +
        '</tr>'
    );
    
    $("#mostrar_total").text("0.00");
    $("#mostrar_utilidad").text("0.00");
}

function limpiarResultados() {
    $("#contenedor_tabla").html(
        '<div class="alert alert-warning text-center">' +
        '<i class="fa fa-exclamation-circle"></i> No se pudieron cargar los datos' +
        '</div>'
    );
    
    $("#contenedor_tabla_por_familia").empty().append(
        '<tr>' +
        '<td colspan="3" class="text-center text-muted">' +
        '<i class="fa fa-exclamation-circle"></i> Datos no disponibles' +
        '</td>' +
        '</tr>'
    );
    
    $("#mostrar_total").text("0.00");
    $("#mostrar_utilidad").text("0.00");
    $("#generar_reporte").hide();
}