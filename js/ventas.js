var productos_vender = [],
    ayudante_posicion = 0,
    puede_salir = true,
    total = 0,
    total10 = 0,
    intervalo_ayudante_nprogress,
    TECLA_F1 = 112,
    TECLA_F2 = 113,
    TECLA_F3 = 114,
    TECLA_ENTER = 13,
    TECLA_MENOS = 109,
    EL_CLIENTE_USA_TICKET = true;

// Obtener moneda local desde las variables PHP (definidas en inc/ventas.php)
var monedaLocal = typeof monedaLocal !== 'undefined' ? monedaLocal : 'USD';
var simboloMoneda = typeof simboloMoneda !== 'undefined' ? simboloMoneda : '$';

window.onbeforeunload = function () {
    if (puede_salir == false || productos_vender.length > 0) return "Todavía no has completado la venta.";
};

$(document)
    .ready(function () {
        principal();
    })
    .ajaxStart(function () {
        NProgress.start();
        intervalo_ayudante_nprogress = setInterval(function () {
            NProgress.inc();
        }, 1000);
    })
    .ajaxStop(function () {
        clearInterval(intervalo_ayudante_nprogress);
        NProgress.done();
    });


function Producto(rowid, codigo, nombre, cantidad, precio, posicion, familia, precio_compra) {
    this.rowid = rowid;
    this.codigo = codigo;
    this.nombre = nombre;
    this.cantidad = parseInt(cantidad) || 0;
    this.precio_venta = parseFloat(precio);
    this.posicion = posicion;
    this.total = this.cantidad * this.precio_venta;
    this.familia = familia;
    this.precio_compra = parseFloat(precio_compra);
    this.utilidad = (this.precio_venta - this.precio_compra >= 0 ? this.precio_venta - this.precio_compra : 0);
};


Producto.prototype.aumentaCantidad = function () {
    this.cantidad += 1;
    this.refrescaTotal();
};


Producto.prototype.setCantidad = function (cantidad) {
    this.cantidad = parseInt(cantidad) || 0;
    this.refrescaTotal();
};

Producto.prototype.refrescaTotal = function () {
    this.total = this.cantidad * this.precio_venta;
};


function isInt(n) {
    return n % 1 === 0;
}


function principal() {
    autocompletado_input();
    escuchar_elementos();
    $("#codigo_producto").focus();
    dibujar_productos();
    $("li#elem_ventas").addClass("active");
}


function dame_posicion_producto(posicion) {
    for (var x = 0; x < productos_vender.length; x++) {
        if (productos_vender[x].posicion === posicion) return x;
    }
    return -1;
}


function quita_producto_local(posicion) {
    var indice = dame_posicion_producto(posicion);
    if (indice !== -1) {
        productos_vender.splice(indice, 1);
        dibujar_productos();
        $("#codigo_producto").focus();
    }
}
function dame_total_productos_locales() {
    var numero_total = 0;
    for (var i = productos_vender.length - 1; i >= 0; i--) {
        numero_total += productos_vender[i].cantidad;
    }
    return numero_total;
}

function agrega_producto_local(producto) {
    var ya_esta_en_la_lista = producto_ya_esta_en_lista(producto.codigo);
    if (ya_esta_en_la_lista !== true) {
        var _producto = new
            Producto(
                producto.rowid,
                producto.codigo,
                producto.nombre,
                1,
                producto.precio_venta,
                ayudante_posicion,
                producto.familia,
                producto.precio_compra
            );
        productos_vender.push(_producto);
        ayudante_posicion++;
    }
    dibujar_productos();
}


function producto_ya_esta_en_lista(codigo) {
    for (var x = 0; x < productos_vender.length; x++) {
        if (productos_vender[x].codigo === codigo) {
            productos_vender[x].aumentaCantidad();
            return true;
        }
    }
    return false;
}


function quitar_ultimo_producto() {
    $("#codigo_producto").val("");
    if (productos_vender.length > 0) {
        productos_vender.splice(-1, 1);
        dibujar_productos();
    }
    $("#codigo_producto").focus();
    --ayudante_posicion;
}

function dibujar_productos() {
    if (productos_vender.length <= 0) {
        $("#contenedor_tabla")
            .empty()
            .html(
                $("<h2>")
                    .addClass('text-center')
                    .html('Agrega productos al carrito<br><i class = "fa fa-4x fa-cart-plus"></i>')
            );
        $("#contenedor_total").parent().hide();
        return;
    }

    $("#contenedor_tabla")
        .empty()
        .append(
            $("<table>")
                .addClass('table table-striped table-hover table-condensed')
                .append(
                    $("<thead>")
                        .append(
                            $("<tr>")
                                .append(
                                    $("<th>")
                                        .html('Código'),

                                    $("<th>")
                                        .html('Producto'),

                                    $("<th>")
                                        .html('Precio ' + monedaLocal),

                                    $("<th>")
                                        .html('Cantidad'),

                                    $("<th>")
                                        .html('Total ' + monedaLocal),

                                    $("<th>")
                                        .html('Quitar')
                                )
                        )
                )
                .append(
                    $("<tbody>")
                )
        );
    var ayudante_total = 0;
    for (var i = productos_vender.length - 1; i >= 0; i--) {
        ayudante_total += productos_vender[i].total;
        $("#contenedor_tabla tbody")
            .append(
                $("<tr>")
                    .append(
                        $("<td>")
                            .html(productos_vender[i].codigo),

                        $("<td>")
                            .html(productos_vender[i].nombre),

                        $("<td>")
                            .html(simboloMoneda + " " + productos_vender[i].precio_venta.toFixed(2)),

                        $("<td>")
                            .html(
                                $("<div>")
                                    .addClass('form-group')
                                    .html(
                                        $("<input>")
                                            .attr("placeholder", "Cantidad")
                                            .attr("type", "number")
                                            .attr("data-pos", productos_vender[i].posicion)
                                            .addClass('form-control modificar-cantidad')
                                            .val(productos_vender[i].cantidad)
                                    )
                            ),

                        $("<td>")
                            .html(simboloMoneda + " " + (productos_vender[i].total).toFixed(2)),

                        $("<td>")
                            .html(
                                $("<button>")
                                    .addClass('btn btn-danger quitar-producto')
                                    .attr("data-pos", productos_vender[i].posicion)
                                    .html(
                                        $("<i>")
                                            .addClass('fa fa-trash')
                                    )
                            )
                    )
            );
    }
    ayudante_total = Math.round(ayudante_total * 100) / 100;

    // Mostrar solo el total en moneda local
    $("#contenedor_total").text(simboloMoneda + " " + ayudante_total.toFixed(2)).parent().show();

    total = ayudante_total;
    total10 = total + (total * 0.10);
}



function preparar_para_realizar_venta() {
    if (productos_vender.length > 0) {
        $("#modal_procesar_venta").modal("show");
        $("#contenedor_total_modal").text(simboloMoneda + " " + total.toFixed(2)).parent().show();
        $("#contenedor_total_modal_10").parent().hide();
    }
}
function deshabilita_para_venta() {
    $("input, button").prop("disabled", true);
    puede_salir = false;
}
function habilita_para_venta() {
    $("input, button").prop("disabled", false);
    puede_salir = true;
}



/* funcion que realiza la venta, captura los datos del usuario y lo guarda en la base de datos */

function realizar_venta(productos, total, metodo_pago, cambio, ticket) {
    cambio = parseFloat(cambio);
    if (cambio < 0) cambio = 0;

    // Debug: mostrar datos que se enviarán
    console.log("=== DATOS PARA VENTA ===");
    console.log("Productos:", productos);
    console.log("Total:", total);
    console.log("Método Pago:", metodo_pago);
    console.log("Cambio:", cambio);
    console.log("Ticket:", ticket);

    deshabilita_para_venta();
    $("#realizar_venta")
        .html(
            $("<i>")
                .addClass('fa fa-spin fa-spinner')
        )
        .append(" Cargando...")
        .removeClass('btn-warning btn-info')
        .addClass('btn-warning');

    productos = JSON.stringify(productos);
    ticket = JSON.stringify(ticket);
    var numero_productos = dame_total_productos_locales();
    if (!EL_CLIENTE_USA_TICKET) ticket = false;

    console.log("Enviando datos al servidor...");

    // SOLO enviar los parámetros que la función PHP espera
    $.post('./modulos/ventas/realizar_venta.php', {
        "productos": productos,
        "total": total,
        "metodo_pago": metodo_pago,
        "ticket": ticket,
        "cambio": cambio
    }, function (respuesta) {
        console.log("Respuesta del servidor:", respuesta);

        habilita_para_venta();
        ayudante_posicion = 0;

        try {
            respuesta = JSON.parse(respuesta);

            if (respuesta === true) {
                $("#realizar_venta")
                    .html(
                        $("<i>")
                            .addClass('fa fa-check-square')
                    )
                    .append(" ¡Venta correcta!")
                    .removeClass('btn-warning btn-info')
                    .addClass('btn-success');

                cancelar_venta();
                $("#realizar_factura").parent().show();
                $("#pago_usuario").val("");
                $(".contenedor_cambio").parent().hide();

                console.log("Venta procesada exitosamente");
            } else {
                console.log("Error en la venta, respuesta:", respuesta);
                $("#realizar_venta")
                    .html("Realizar venta")
                    .removeClass('btn-warning btn-info')
                    .addClass('btn-info');

                alert("Error al procesar la venta. Verifica la consola para más detalles.");
            }
        } catch (e) {
            console.error("Error parseando respuesta JSON:", e);
            console.error("Respuesta cruda:", respuesta);

            $("#realizar_venta")
                .html("Error JSON")
                .removeClass('btn-warning btn-info')
                .addClass('btn-danger');

            alert("Error de servidor: " + respuesta);
        }
    }).fail(function (xhr, status, error) {
        console.error("Error AJAX:", status, error);
        console.error("Respuesta:", xhr.responseText);

        habilita_para_venta();
        $("#realizar_venta")
            .html("Error conexión")
            .removeClass('btn-warning btn-info')
            .addClass('btn-danger');

        alert("Error de conexión: " + error + "\nVerifica la consola para más detalles.");
    });
}

/* funcion que realiza la venta, captura los datos del usuario y lo guarda en la base de datos */

function realizar_credito(nombre_cliente, numero_cliente, productos, total, metodo_pago, cambio, ticket) {
    cambio = parseFloat(cambio);
    if (cambio < 0) cambio = 0;

    // Debug: mostrar datos que se enviarán
    console.log("=== DATOS PARA CRÉDITO ===");
    console.log("Nombre Cliente:", nombre_cliente);
    console.log("Número Cliente:", numero_cliente);
    console.log("Productos:", productos);
    console.log("Total:", total);
    console.log("Método Pago:", metodo_pago);
    console.log("Cambio:", cambio);
    console.log("Ticket:", ticket);

    deshabilita_para_venta();
    $("#realizar_venta")
        .html(
            $("<i>")
                .addClass('fa fa-spin fa-spinner')
        )
        .append(" Cargando...")
        .removeClass('btn-warning btn-info')
        .addClass('btn-warning');

    productos = JSON.stringify(productos);
    ticket = JSON.stringify(ticket);
    var numero_productos = dame_total_productos_locales();
    if (!EL_CLIENTE_USA_TICKET) ticket = false;

    console.log("Enviando datos al servidor para crédito...");

    $.post('./modulos/creditos/realizar_credito.php', {
        "nombre_cliente": nombre_cliente,
        "numero_cliente": numero_cliente,
        "productos": productos,
        "total": total,
        "metodo_pago": metodo_pago,
        "ticket": ticket,
        "cambio": cambio
    }, function (respuesta) {
        console.log("Respuesta del servidor (crédito):", respuesta);

        habilita_para_venta();
        ayudante_posicion = 0;

        try {
            respuesta = JSON.parse(respuesta);

            if (respuesta === true) {
                // Mismo efecto visual que venta normal
                $("#realizar_venta")
                    .html(
                        $("<i>")
                            .addClass('fa fa-check-square')
                    )
                    .append(" ¡Crédito correcto!")
                    .removeClass('btn-warning btn-info btn-danger')
                    .addClass('btn-success')
                    
                // Agregar animación si tienes animateCss en tu sistema
                if (typeof $.fn.animateCss !== 'undefined') {
                    $("#realizar_venta").animateCss("bounce");
                }

                // Mostrar el mensaje por 1 segundo antes de cerrar
                setTimeout(function () {
                    $("#modal_procesar_venta").modal("hide");
                    cancelar_venta();
                    $("#codigo_producto").focus();
                    $("#pago_usuario").val("");
                    $(".contenedor_cambio").parent().hide();

                    // Restaurar el botón después de 2 segundos (igual que venta normal)
                    setTimeout(function () {
                        $("#realizar_venta")
                            .html("Realizar venta")
                            .removeClass('btn-success btn-info btn-danger')
                            .addClass('btn-info');
                    }, 2000);

                }, 1000);

                console.log("Crédito procesado exitosamente");
            } else {
                console.log("Error en el crédito, respuesta:", respuesta);
                $("#realizar_venta")
                    .html("Realizar crédito")
                    .removeClass('btn-warning btn-info')
                    .addClass('btn-info');

                alert("Error al procesar el crédito. Verifica la consola para más detalles.");
            }
        } catch (e) {
            console.error("Error parseando respuesta JSON (crédito):", e);
            console.error("Respuesta cruda:", respuesta);

            $("#realizar_venta")
                .html("Error JSON")
                .removeClass('btn-warning btn-info')
                .addClass('btn-danger');

            alert("Error de servidor: " + respuesta);
        }
    }).fail(function (xhr, status, error) {
        console.error("Error AJAX (crédito):", status, error);
        console.error("Respuesta:", xhr.responseText);

        habilita_para_venta();
        $("#realizar_venta")
            .html("Error conexión")
            .removeClass('btn-warning btn-info')
            .addClass('btn-danger');

        alert("Error de conexión: " + error + "\nVerifica la consola para más detalles.");
    });
}



function cancelar_venta() {
    if (productos_vender.length > 0) {
        productos_vender.length = 0;
        dibujar_productos();
        ayudante_posicion = 0;
    }
    $("#codigo_producto").focus();
    puede_salir = true;
}


function escuchar_elementos() {
    $("#metodo_pago").change(function () {
        $(".contenedor_cambio").parent().hide();
        $("#pago_usuario").val("").prop('disabled', false);
        $("#chkEfectivoExacto").prop('checked', false);
        $(".credito").show();
        $(".credito_input").addClass("hidden").val("");
        $("#contenedor_total_modal").text(simboloMoneda + " " + total.toFixed(2)).parent().show();
        $("#contenedor_total_modal_10").parent().hide();

        if ($("#metodo_pago").val().trim() == 4) {
            $("#contenedor_total_modal").text(simboloMoneda + " " + (total10).toFixed(2)).parent().show();
            $("#contenedor_total_modal_10").text(simboloMoneda + " " + total.toFixed(2)).parent().show();

            $(".credito").hide();
            $(".credito_input").removeClass("hidden");
            $("#chkEfectivoExacto").prop('checked', true);
            $("#pago_usuario").val((total).toFixed(2));
        }
    })

    $(window).resize(function (event) {
        $("#codigo_producto").css("width", $(".btn-group.btn-group-justified").width());
    });
    $("#quitar_ultimo_producto").click(function () {
        quitar_ultimo_producto();
    });
    $("#preparar_venta").click(function () {
        $(".credito").show();
        preparar_para_realizar_venta();
        $("#chkEfectivoExacto").prop('checked', false);
        $(".contenedor_cambio").parent().hide();
        $("#pago_usuario").val("").prop('disabled', false);
        $("#metodo_pago").val(0); // Cambiar a moneda local por defecto
        $(".credito_input").addClass("hidden").val("");
    });
    $("#cancelar_toda_la_venta").click(function () {
        cancelar_venta();
    });
    $("#chkEfectivoExacto").change(function () {
        if ($("#chkEfectivoExacto").is(':checked')) {
            $("#pago_usuario").prop('disabled', true);
            $("#pago_usuario").val((total).toFixed(2));
            $(".contenedor_cambio").parent().hide();
        } else {
            $("#pago_usuario").val("").prop('disabled', false);
        }
    });
    $("#nombre_cliente").keyup(function () {
        $(this).parent().removeClass('has-error');
    })
    $("#pago_usuario").keyup(function (evento) {
        $(this).parent().removeClass('has-error');
        var pago = $(this).val();
        var cambio = pago - total;

        if (cambio >= 0 && !isNaN(pago)) {
            $("#contenedor_cambio_local").text(simboloMoneda + " " + (cambio).toFixed(2)).parent().show();
        } else {
            $(".contenedor_cambio").parent().hide();
        }
        if (evento.keyCode === 13) {
            if (cambio >= 0 && !isNaN(pago)) {
                realizar_venta(productos_vender, total, $("#metodo_pago").val(), cambio, $("#imprimir_ticket").prop("checked"));
            } else {
                $(this).animateCss("shake");
                $(this).parent().addClass('has-error');
            }
        }
    });

    /* Integrar datos que se alojaran en la base datos */

    $("#realizar_venta").click(function () {

        const switch_metodo_pago = {
            0: simboloMoneda + ' Efectivo',
            1: simboloMoneda + ' Tarjeta',
            2: simboloMoneda + ' Transferencia',
            3: simboloMoneda + ' Otro',
            4: 'Crédito',
        }

        var metodo_pago = switch_metodo_pago[$("#metodo_pago").val().trim()],
            nombre_cliente = $("#nombre_cliente").val(),
            numero_cliente = $("#numero_cliente").val(),
            valor = $("#metodo_pago").val().trim();

        var pago = $("#pago_usuario").val(),
            cambio = pago - total;

        if (cambio >= 0 && !isNaN(pago) && valor != 4) {
            realizar_venta(productos_vender, total, $("#metodo_pago").val(), cambio, $("#imprimir_ticket").prop("checked"));
        } else if (cambio >= 0 && !isNaN(pago) && valor == 4 && nombre_cliente != "") {
            realizar_credito(nombre_cliente, numero_cliente, productos_vender, total10, $("#metodo_pago").val(), cambio, $("#imprimir_ticket").prop("checked"));
        } else {
            $("#nombre_cliente").animateCss("shake");
            $("#nombre_cliente").parent().addClass('has-error');
            $("#pago_usuario").animateCss("shake");
            $("#pago_usuario").parent().addClass('has-error');
        }
        $(".credito_input").addClass("hidden").val("");
    });

    /* Integrar datos que se alojaran en la base datos */



    $("#modal_procesar_venta").on("shown.bs.modal", function () {
        $("#chkEfectivoExacto").prop('checked', false);
        $("#metodo_pago").focus().val(0);
        $(".credito").show();
        $(".credito_input").addClass("hidden").val("");
    });
    $("#modal_procesar_venta").on("hidden.bs.modal", function () {
        $("#realizar_venta").html("Realizar venta");
        $("#pago_usuario").val("").parent().removeClass('has-error');
        $("#codigo_producto").focus();
    });
    $("#codigo_producto").keydown(function (evento) {
        if (evento.ctrlKey) evento.preventDefault();
        switch (evento.keyCode) {
            case TECLA_ENTER:
                comprueba_si_existe_codigo($(this).val());
                break;
            case TECLA_F1:
                preparar_para_realizar_venta();
                evento.preventDefault();
                break;
            case TECLA_F2:
                cancelar_venta();
                evento.preventDefault();
                break;
            case TECLA_MENOS:
                quitar_ultimo_producto();
                evento.preventDefault();
                break;
            default:
                // statements_def
                break;
        }
    });

    $(document).on("keyup", ".modificar-cantidad", function (evento) {
        $(this).parent().removeClass('has-error');
        if (evento.keyCode === 13) {
            var nueva_cantidad = $(this).val(),
                posicion = dame_posicion_producto($(this).data("pos"));
            if (
                nueva_cantidad.length > 0
                && nueva_cantidad > 0
                && !isNaN(nueva_cantidad)
            ) {
                productos_vender[posicion].setCantidad(nueva_cantidad);
                dibujar_productos();
                $("#codigo_producto").focus();
            } else {
                $(this).animateCss('shake');
                $(this).parent().addClass('has-error');
            }
        }

    });

    $(document).on("mouseout", ".modificar-cantidad", function () {
        $(this).parent().removeClass('has-error');
        var nueva_cantidad = $(this).val(),
            posicion = dame_posicion_producto($(this).data("pos"));
        if (
            nueva_cantidad.length > 0
            && nueva_cantidad > 0
            && !isNaN(nueva_cantidad)
        ) {
            productos_vender[posicion].setCantidad(nueva_cantidad);
            dibujar_productos();
            $(this).focus();
        } else {
            $(this).animateCss('shake');
            $(this).parent().addClass('has-error');
            $(this).focus();
        }
    });


    $(document).on("click", ".quitar-producto", function () {
        var posicion = $(this).data("pos");
        quita_producto_local(posicion);
    });
}

function autocompletado_input() {
    var opciones = {
        theme: "bootstrap",

        url: function (busqueda) {
            var sugerencias = "./modulos/ventas/autocompletado.php?busqueda=" + busqueda;
            return sugerencias;
        },

        getValue: function (producto) {
            return producto.nombre;
        },

        requestDelay: 200,

        list: {
            maxNumberOfElements: 20,


            onChooseEvent: function () {
                var producto_seleccionado = $("#codigo_producto").getSelectedItemData();
                comprueba_si_existe_codigo(producto_seleccionado.codigo);
            },

            showAnimation: {
                type: "fade", //normal|fade|fade
                time: 100
            },

            hideAnimation: {
                type: "fade", //normal|fade|fade
                time: 100
            }
        }
    };

    $("#codigo_producto").easyAutocomplete(opciones);
}


function comprueba_si_existe_codigo(codigo) {
    $.post('./modulos/ventas/comprueba_si_existe_codigo.php', { "codigo": codigo }, function (respuesta) {
        $("#codigo_producto")
            .val("")
            .trigger(
                jQuery.Event(
                    'keyup', {
                    keyCode: 27,
                    which: 27
                }
                )
            )
            .focus();
        respuesta = JSON.parse(respuesta);
        if (respuesta !== false) {
            agrega_producto_local(respuesta);
        }

    });
}