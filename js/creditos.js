var un_dia_en_milisegundos = (24 * 60 * 60 * 1000),
    ayudante_total = 0,
    ayudante_utilidad = 0.0,
    OFFSET = 0,
    LIMITE = 1000,
    deuda = 0,
    id_temporal_ayudante = null;

// Usar moneda local desde PHP
var monedaLocal = typeof monedaLocal !== 'undefined' ? monedaLocal : 'USD';
var simboloMoneda = typeof simboloMoneda !== 'undefined' ? simboloMoneda : '$';

function Producto(numero, nombre) {
    this.numero = numero;
    this.nombre = nombre;
}

function Venta(delet, numero_credito, fecha, nombre_cliente, numero_cliente, nombre_producto, numero_productos, total, totalR, metodo_pago, usuario, familia, utilidad) {
    this.delet = delet;
    this.numero_credito = numero_credito;
    this.fecha = fecha;
    this.nombre_cliente = nombre_cliente;
    this.numero_cliente = numero_cliente;
    this.lista_productos = [];
    this.numero_productos = parseInt(numero_productos) || 0;
    this.total = total;
    this.totalR = totalR;
    this.lista_productos.push(new Producto(numero_productos, nombre_producto));
    this.metodo_pago = metodo_pago;
    this.usuario = usuario,
        this.familia = familia,
        this.utilidad = utilidad;
}

// Mapear código de método de pago a texto
function obtenerMetodoPagoTextoCredito(codigo) {
    if (codigo === null || codigo === undefined) return 'Desconocido';
    var s = String(codigo).trim();
    if (s === '') return 'Desconocido';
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
    var lc = s.toLowerCase();
    if (lc === 'credito' || lc === 'crédito') return 'Crédito';
    if (lc === 'efectivo') return 'Efectivo';
    if (lc === 'tarjeta' || lc === 'card') return 'Tarjeta';
    if (lc === 'transferencia') return 'Transferencia';
    if (lc.indexOf('pago') >= 0 && lc.indexOf('mov') >= 0) return 'Pago Móvil';
    return s.charAt(0).toUpperCase() + s.slice(1);
}

Venta.prototype.agrega_producto_lista = function (numero_productos, nombre_producto) {
    this.numero_productos += parseInt(numero_productos) || 0;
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
    consultar_todos_los_creditos();
});

function consultar_todos_los_creditos() {
    $.post('./modulos/creditos/consultar_todos_los_creditos.php', {
        limite: LIMITE,
        offset: OFFSET
    }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        if (respuesta !== false) {
            dibuja_tabla_creditos(respuesta);
        } else {
            //Manejar error o respuesta
        }
    });
}

function dame_posicion_venta(creditos, numero_credito) {
    for (var i = creditos.length - 1; i >= 0; i--) {
        if (creditos[i].numero_credito === numero_credito) return i;
    }
    return -1;
}

function dibuja_tabla_creditos(creditos) {
    $("#contenedor_tabla").empty();
    if (creditos.length <= 0) {
        var html_contenedor = "<div class='text-center' style='padding: 40px;'>"
            + "<i class='fa fa-4x fa-credit-card text-muted' style='margin-bottom: 20px;'></i>"
            + "<h3 style='color: #6c757d;'>No hay créditos registrados</h3>"
            + "<p class='text-muted'>Los créditos aparecerán aquí cuando sean creados</p>"
            + "</div>";

        $("#contenedor_tabla").append(html_contenedor);
        return;
    }

    ayudante_total = 0;
    $("#contenedor_tabla")
        .append(
            $("<table>")
                .addClass('table table-bordered table-striped table-hover')
                .append(
                    $("<thead>")
                        .append(
                            $("<tr>")
                                .append(
                                    $("<th class='text-center'>")
                                        .html('Fecha'),

                                    $("<th>")
                                        .html('Cliente'),

                                    $("<th>")
                                        .html('Teléfono'),

                                    $("<th>")
                                        .html('Productos'),

                                    $("<th class='text-center'>")
                                        .html('Cantidad'),

                                    $("<th class='text-center'>")
                                        .html('Total ' + monedaLocal),

                                    $("<th class='text-center'>")
                                        .html('Método Pago'),

                                    $("<th class='text-center'>")
                                        .html('Usuario'),

                                    $("<th class='text-center' style='width: 120px;'>")
                                        .html('Acciones')
                                )
                        )
                )
                .append(
                    $("<tbody>")
                )
        );

    var ayudante_numero_credito = undefined;
    var creditos_totales = [];
    var subtotal = 0;
    var subtotalR = 0;
    var subtotal_utilidad = 0;

    for (var i = creditos.length - 1; i >= 0; i--) {
        subtotal = creditos[i].total;
        subtotalR = creditos[i].totalR;
        subtotal_utilidad = creditos[i].utilidad;

        if (ayudante_numero_credito === creditos[i].numero_credito) {
            var posicion = dame_posicion_venta(creditos_totales, creditos[i].numero_credito);
            creditos_totales[posicion].agrega_producto_lista(creditos[i].numero_productos, creditos[i].nombre_producto);
            creditos_totales[posicion].total = parseFloat(creditos_totales[posicion].total);
            creditos_totales[posicion].totalR = parseFloat(creditos_totales[posicion].totalR);
            creditos_totales[posicion].utilidad = parseFloat(creditos_totales[posicion].utilidad) + parseFloat(subtotal_utilidad);

        } else {
            creditos_totales.push(
                new Venta(
                    creditos[i].delet,
                    creditos[i].numero_credito,
                    creditos[i].fecha,
                    creditos[i].nombre_cliente,
                    creditos[i].numero_cliente,
                    creditos[i].nombre_producto,
                    parseFloat(creditos[i].numero_productos),
                    subtotal,
                    subtotalR,
                    creditos[i].metodo_pago,
                    creditos[i].usuario,
                    creditos[i].familia,
                    subtotal_utilidad
                )
            );
            ayudante_numero_credito = creditos[i].numero_credito;
        }
    }

    for (var i = creditos_totales.length - 1; i >= 0; i--) {
        $("#contenedor_tabla tbody")
            .append(
                $("<tr>")
                    .append(
                        $("<td class='text-center'>")
                            .html('<small>' + creditos_totales[i].fecha + '</small>'),

                        $("<td>")
                            .html('<strong>' + creditos_totales[i].nombre_cliente + '</strong>'),

                        $("<td>")
                            .html(creditos_totales[i].numero_cliente || '<em class="text-muted">No especificado</em>'),

                        $("<td>")
                            .html(creditos_totales[i].productos_como_html()),

                        $("<td class='text-center'>")
                            .html('<span class="badge bg-blue">' + creditos_totales[i].numero_productos + '</span>'),

                        $("<td class='text-center'>")
                            .html('<strong style="color: #e74c3c;">' + simboloMoneda + ' ' + parseFloat(creditos_totales[i].total).toFixed(2) + '</strong>'),

                        $("<td class='text-center'>")
                            .html('<small>' + obtenerMetodoPagoTextoCredito(creditos_totales[i].metodo_pago) + '</small>'),

                        $("<td class='text-center'>")
                            .html('<span class="label label-primary">' + creditos_totales[i].usuario + '</span>'),

                        $('<td class="text-center">')
                            .append(
                                $("<div class='btn-group'>")
                                    .append(
                                        $("<button>")
                                            .attr('data-id', creditos_totales[i].numero_credito)
                                            .addClass('btn btn-success btn-sm btn-action')
                                            .attr('title', 'Abonar al crédito')
                                            .html('<i class="fa fa-money"></i>')
                                            .click(function () {
                                                var numeroCredito = $(this).data('id');
                                                abrirModalAbono(numeroCredito);
                                            })
                                    )
                            )
                    )
            );
    }
}

function abrirModalAbono(numeroCredito) {
    id_temporal_ayudante = numeroCredito;
    $("#modal_abonar").modal("show");
    $("#abono_monto").val("");
    consultar_credito(numeroCredito);
}

function consultar_credito(numeroCredito) {
    $.post('./modulos/creditos/consultar_credito.php', { numero_credito: numeroCredito }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        $("#modal_nombre_cliente").text(respuesta.nombre_cliente || 'Cliente no especificado');
        $("#modal_saldo_pendiente").text(simboloMoneda + ' ' + parseFloat(respuesta.total).toFixed(2));
        deuda = parseFloat(respuesta.total);
    });
}

$("#abonar").click(function () {
    var montoAbono = parseFloat($("#abono_monto").val());

    if (!montoAbono || montoAbono <= 0) {
        mostrarResultadoAbono("error", "Ingrese un monto válido");
        return;
    }

    if (montoAbono > deuda) {
        mostrarResultadoAbono("error", "El abono no puede ser mayor al saldo pendiente");
        return;
    }

    $("#mostrar_resultados_abonar")
        .html('<i class="fa fa-spin fa-spinner"></i> Procesando abono...')
        .parent()
        .removeClass('alert-success alert-danger')
        .addClass('alert-warning')
        .show("slow");

    $("#abonar").prop("disabled", true);

    var nuevoSaldo = deuda - montoAbono;

    if (nuevoSaldo <= 0) {
        // Si el abono cubre toda la deuda, eliminar el crédito
        eliminar_credito(id_temporal_ayudante);
    } else {
        // Si queda saldo, actualizar el crédito
        abonar_credito(id_temporal_ayudante, nuevoSaldo);
    }
});

function abonar_credito(numeroCredito, nuevoSaldo) {
    $.post('./modulos/creditos/abonar_credito.php', {
        numero_credito: numeroCredito,
        total: nuevoSaldo
    }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        if (respuesta === true) {
            mostrarResultadoAbono("success", "Abono registrado correctamente");
            consultar_todos_los_creditos();
        } else {
            mostrarResultadoAbono("error", "Error al registrar el abono: " + respuesta.toString());
        }
    }).fail(function () {
        mostrarResultadoAbono("error", "Error de conexión al registrar el abono");
    });
}

function mostrarResultadoAbono(tipo, mensaje) {
    var alertClass = tipo === "success" ? "alert-success" : "alert-danger";
    var icon = tipo === "success" ? "fa-check" : "fa-exclamation-triangle";

    $("#mostrar_resultados_abonar")
        .html('<i class="fa ' + icon + '"></i> ' + mensaje)
        .parent()
        .removeClass('alert-warning alert-success alert-danger')
        .addClass(alertClass)
        .show("slow");

    if (tipo === "success") {
        setTimeout(function () {
            $("#modal_abonar").modal("hide");
            $("#abonar").prop("disabled", false);
        }, 1500);
    } else {
        $("#abonar").prop("disabled", false);
    }
}

function eliminar_credito(numeroCredito) {
    $.post('./modulos/creditos/eliminar_credito.php', { numero_credito: numeroCredito }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        if (respuesta === true) {
            mostrarResultadoAbono("success", "Crédito liquidado y eliminado correctamente");
            consultar_todos_los_creditos();
        } else {
            mostrarResultadoAbono("error", "Error al eliminar el crédito: " + respuesta.toString());
        }
    }).fail(function () {
        mostrarResultadoAbono("error", "Error de conexión al eliminar el crédito");
    });
}

// Eliminar funciones no utilizadas
function deshabilitar_para_abonar() { }
function habilitar_para_abonar() { }